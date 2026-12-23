<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Команды и членство в них. Любое изменение состава проходит через RosterService
 * и выполняется в одной транзакции с ним.
 */
class TeamMembershipService
{
    public function __construct(
        private readonly RosterService $roster,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    /** @param  array{name: string, description: ?string}  $data */
    public function create(User $user, array $data): Team
    {
        return DB::transaction(function () use ($user, $data) {
            $user = $this->lockUser($user->id);
            $this->ensureWithoutTeam($user);

            $team = Team::create($data);
            $team->memberships()->create(['user_id' => $user->id, 'is_captain' => true, 'joined_at' => now()]);

            $this->annulOtherRequests($user);
            $this->audit->log(AuditAction::TeamCreated, $team, new: $data);

            return $team;
        });
    }

    /** @param  array{name: string, description: ?string}  $data */
    public function update(Team $team, array $data): void
    {
        DB::transaction(function () use ($team, $data) {
            $before = $team->getAttributes();
            $team->update($data);
            $this->audit->logChanges(AuditAction::TeamUpdated, $team, $before);
        });
    }

    public function approve(TeamJoinRequest $request, User $captain): void
    {
        $this->changeRoster($request->team_id, function (Team $team) use ($request, $captain) {
            $this->ensureStillCaptain($team, $captain);

            // Сначала пользователь, затем заявка: вступление в другую команду аннулирует её.
            $user = $this->lockUser($request->user_id);
            $request = $this->lockPending($request);

            $this->decide($request, JoinRequestStatus::Approved, $captain);
            $this->join($team, $user);
            $this->notifier->send($user, 'join_request_approved', ['team' => $team->name], Notifier::teamUrl($team->id));
        });
    }

    public function reject(TeamJoinRequest $request, User $captain, ?string $comment): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $request = $this->lockPending($request);
            $request->comment = $comment;
            $this->decide($request, JoinRequestStatus::Rejected, $captain);

            $names = ['team' => $request->team->name, 'comment' => $comment];
            $this->audit->log(AuditAction::JoinRequestRejected, $request, new: ['user' => $request->user->name] + $names);
            $this->notifier->send($request->user, $comment ? 'join_request_rejected_comment' : 'join_request_rejected',
                $names, Notifier::teamUrl($request->team_id));
        });
    }

    /**
     * Вступление по приглашению.
     *
     * @param  Closure(): void  $claim  проверяет приглашение и засчитывает использование
     */
    public function joinByInvite(int $teamId, User $user, Closure $claim): void
    {
        $this->changeRoster($teamId, function (Team $team) use ($user, $claim) {
            $claim();
            $this->join($team, $this->lockUser($user->id));
        });
    }

    public function leave(User $user): void
    {
        $this->changeRoster($user->activeMembership?->team_id, function (Team $team) use ($user) {
            $membership = $this->membership($team, $user);

            if (! $membership->is_captain) {
                $this->end($team, $membership, MembershipEndReason::Left, AuditAction::MemberLeft);
            } elseif ($team->activeMemberships()->count() > 1) {
                throw BusinessRuleException::because('captain_cannot_leave');
            } else {
                $this->disband($team, $membership, MembershipEndReason::TeamDisbanded);
            }
        });
    }

    public function removeMember(Team $team, User $member, User $actor): void
    {
        $this->changeRoster($team->id, function (Team $team) use ($member, $actor) {
            if (! $actor->isAdmin()) {
                $this->ensureStillCaptain($team, $actor);
            }

            $membership = $this->membership($team, $member);

            if ($membership->is_captain) {
                throw BusinessRuleException::because('captain_cannot_be_removed');
            }

            $reason = $actor->isAdmin() ? MembershipEndReason::RemovedByAdmin : MembershipEndReason::RemovedByCaptain;
            $this->end($team, $membership, $reason, AuditAction::MemberRemoved);
            $this->notifier->send($member, 'member_removed', ['team' => $team->name], '/teams');
        });
    }

    /** Исключает блокируемого пользователя из команды и аннулирует его заявки. */
    public function removeBlocked(User $user): void
    {
        if ($teamId = $user->activeMembership?->team_id) {
            $this->changeRoster($teamId, function (Team $team) use ($user) {
                $membership = $this->membership($team, $user);

                if (! $membership->is_captain) {
                    $this->end($team, $membership, MembershipEndReason::Blocked, AuditAction::MemberRemoved);
                } elseif ($team->activeMemberships()->count() > 1) {
                    throw BusinessRuleException::because('blocked_captain', ['team' => $team->name]);
                } else {
                    $this->disband($team, $membership, MembershipEndReason::Blocked);
                }
            });
        }

        $this->annulOtherRequests($user);
    }

    public function transferCaptaincy(Team $team, User $captain, int $newCaptainId): void
    {
        $this->changeRoster($team->id, function (Team $team) use ($captain, $newCaptainId) {
            $this->ensureStillCaptain($team, $captain);
            $new = $team->activeMemberships()->with('user')->where('user_id', $newCaptainId)->where('is_captain', false)->first()
                ?? throw BusinessRuleException::because('new_captain_not_member');

            // Сначала снимаем прежнего капитана: уникальный индекс допускает только одного.
            $team->captainMembership()->first()->update(['is_captain' => false]);
            $new->update(['is_captain' => true]);

            $this->audit->log(AuditAction::CaptainTransferred, $team, ['captain' => $captain->name], ['captain' => $new->user->name]);
            $this->notifier->send($team->activeMemberships()->with('user')->get()->pluck('user'), 'captain_transferred',
                ['team' => $team->name, 'user' => $new->user->name], Notifier::teamUrl($team->id));
        });
    }

    /** @param  Closure(Team): void  $action */
    private function changeRoster(?int $teamId, Closure $action): void
    {
        if (! $teamId) {
            throw BusinessRuleException::because('not_in_team');
        }

        DB::transaction(function () use ($teamId, $action) {
            $team = $this->roster->lock($teamId);

            if ($team->isDisbanded()) {
                throw BusinessRuleException::because('team_disbanded', ['team' => $team->name]);
            }

            $action($team);
        }, RegistrationLocks::ATTEMPTS);
    }

    private function join(Team $team, User $user): void
    {
        $this->ensureWithoutTeam($user);

        if ($user->is_blocked) {
            throw BusinessRuleException::because('member_blocked');
        }

        $max = config('ecocity.max_team_size');

        if ($team->activeMemberships()->count() >= $max) {
            throw BusinessRuleException::because('team_full', ['team' => $team->name, 'max' => $max]);
        }

        $this->roster->add($team, $user);
        $team->memberships()->create(['user_id' => $user->id, 'joined_at' => now()]);

        $this->annulOtherRequests($user);
        $this->audit->log(AuditAction::MemberJoined, $team, new: ['user_id' => $user->id, 'user' => $user->name]);
    }

    private function end(Team $team, TeamMembership $membership, MembershipEndReason $reason, AuditAction $action): void
    {
        $this->roster->remove($team, $membership->user);
        $membership->update(['left_at' => now(), 'end_reason' => $reason]);
        $this->audit->log($action, $team, new: [
            'user_id' => $membership->user_id, 'user' => $membership->user->name, 'reason' => $reason->label(),
        ]);
    }

    private function disband(Team $team, TeamMembership $membership, MembershipEndReason $reason): void
    {
        $this->roster->cancelAll($team);

        $membership->update(['left_at' => now(), 'end_reason' => $reason]);
        $team->disbanded_at = now();
        $team->save();

        $team->invites()->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $this->annul($team->joinRequests()->pending()->with(['user', 'team'])->lockForUpdate()->get()->all());
        $this->audit->log(AuditAction::TeamDisbanded, $team, new: ['name' => $team->name, 'user' => $membership->user->name]);
    }

    private function annulOtherRequests(User $user): void
    {
        $this->annul($user->joinRequests()->pending()->with(['user', 'team'])->get()->all());
    }

    /** @param  list<TeamJoinRequest>  $requests */
    private function annul(array $requests): void
    {
        foreach ($requests as $request) {
            $request->status = JoinRequestStatus::Annulled;
            $request->decided_at = now();
            $request->save();
            $this->notifier->send($request->user, 'join_request_annulled', ['team' => $request->team->name], '/teams');
        }
    }

    private function decide(TeamJoinRequest $request, JoinRequestStatus $status, User $captain): void
    {
        $request->status = $status;
        $request->decided_by = $captain->id;
        $request->decided_at = now();
        $request->save();
    }

    private function lockPending(TeamJoinRequest $request): TeamJoinRequest
    {
        $locked = TeamJoinRequest::with(['user', 'team'])->lockForUpdate()->findOrFail($request->id);

        if (! $locked->isPending()) {
            throw BusinessRuleException::because('join_request_closed', ['status' => $locked->status->label()]);
        }

        return $locked;
    }

    private function lockUser(int $id): User
    {
        return User::with('activeMembership.team')->lockForUpdate()->findOrFail($id);
    }

    private function membership(Team $team, User $user): TeamMembership
    {
        return $team->activeMemberships()->with('user')->where('user_id', $user->id)->first()
            ?? throw BusinessRuleException::because('member_not_found');
    }

    private function ensureWithoutTeam(User $user): void
    {
        if ($team = $user->team()) {
            throw BusinessRuleException::because('already_in_team', ['team' => $team->name]);
        }
    }

    /** Капитанство могло перейти к другому, пока операция ждала блокировку. */
    private function ensureStillCaptain(Team $team, User $user): void
    {
        if ($team->captainMembership()->value('user_id') !== $user->id) {
            throw BusinessRuleException::because('not_captain');
        }
    }
}
