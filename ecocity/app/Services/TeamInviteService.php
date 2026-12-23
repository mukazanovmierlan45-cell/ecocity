<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Exceptions\InviteUnavailableException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamInviteService
{
    private const TOKEN_LENGTH = 48;

    public function __construct(
        private readonly TeamMembershipService $memberships,
        private readonly AuditLogger $audit,
    ) {}

    /** Возвращает открытый токен. В базе остаётся только хеш, повторно показать ссылку нельзя. */
    public function create(Team $team, User $captain): string
    {
        return DB::transaction(function () use ($team, $captain) {
            $token = Str::random(self::TOKEN_LENGTH);

            $invite = $team->invites()->create([
                'created_by' => $captain->id,
                'token_hash' => TeamInvite::hashToken($token),
                'expires_at' => now()->addHours(config('ecocity.invite_ttl_hours')),
                'max_uses' => config('ecocity.invite_max_uses'),
            ]);
            $this->audit->log(AuditAction::InviteCreated, $invite, new: ['team' => $team->name, 'max_uses' => $invite->max_uses]);

            return $token;
        });
    }

    public function revoke(TeamInvite $invite): void
    {
        DB::transaction(function () use ($invite) {
            $locked = TeamInvite::lockForUpdate()->findOrFail($invite->id);

            if ($locked->revoked_at === null) {
                $locked->update(['revoked_at' => now()]);
                $this->audit->log(AuditAction::InviteRevoked, $locked);
            }
        });
    }

    /** @throws InviteUnavailableException */
    public function find(string $token): TeamInvite
    {
        return TeamInvite::usable()
            ->where('token_hash', TeamInvite::hashToken($token))
            ->whereRelation('team', 'disbanded_at', null)
            ->first() ?? throw new InviteUnavailableException;
    }

    public function accept(string $token, User $user): Team
    {
        $invite = $this->find($token);

        // Строка приглашения блокируется после команды: проверка и увеличение
        // счётчика неделимы, и параллельные переходы не превысят лимит.
        $this->memberships->joinByInvite($invite->team_id, $user, function () use ($invite) {
            $locked = TeamInvite::usable()->lockForUpdate()->find($invite->id) ?? throw new InviteUnavailableException;
            $locked->increment('uses_count');
        });

        return $invite->team;
    }
}
