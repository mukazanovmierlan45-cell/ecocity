<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;

/**
 * Заявки на вступление в команду.
 */
class TeamJoinRequestService
{
    public function __construct(private readonly Notifier $notifier) {}

    public function submit(User $user, Team $team): TeamJoinRequest
    {
        return DB::transaction(function () use ($user, $team) {
            $team = Team::lockForUpdate()->findOrFail($team->id);
            $user = User::with('activeMembership.team')->lockForUpdate()->findOrFail($user->id);

            $this->ensureCanSubmit($user, $team);

            $request = TeamJoinRequest::create(['team_id' => $team->id, 'user_id' => $user->id]);

            $this->notifier->send($team->captain(), 'join_request_created',
                ['user' => $user->name, 'team' => $team->name], Notifier::teamUrl($team->id));

            return $request;
        });
    }

    public function withdraw(TeamJoinRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $request = TeamJoinRequest::lockForUpdate()->findOrFail($request->id);

            if (! $request->isPending()) {
                throw BusinessRuleException::because('join_request_closed', ['status' => $request->status->label()]);
            }

            $request->status = JoinRequestStatus::Withdrawn;
            $request->decided_at = now();
            $request->save();
        });
    }

    private function ensureCanSubmit(User $user, Team $team): void
    {
        if ($team->isDisbanded()) {
            throw BusinessRuleException::because('team_disbanded', ['team' => $team->name]);
        }

        if ($current = $user->team()) {
            throw BusinessRuleException::because('already_in_team', ['team' => $current->name]);
        }

        if ($team->joinRequests()->pending()->where('user_id', $user->id)->exists()) {
            throw BusinessRuleException::because('join_request_pending', ['team' => $team->name]);
        }

        $rejectedAt = $team->joinRequests()
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Rejected)
            ->latest('decided_at')
            ->first()?->decided_at;
        $availableAt = $rejectedAt?->addHours(config('ecocity.reapply_cooldown_hours'));

        if ($availableAt?->isFuture()) {
            throw BusinessRuleException::because('reapply_later', [
                'team' => $team->name,
                'datetime' => LocalTime::dateTime($availableAt),
            ]);
        }

        if ($team->activeMemberships()->count() >= config('ecocity.max_team_size')) {
            throw BusinessRuleException::because('team_full', ['team' => $team->name, 'max' => config('ecocity.max_team_size')]);
        }
    }
}
