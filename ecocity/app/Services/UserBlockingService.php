<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserBlockingService
{
    public function __construct(private readonly TeamMembershipService $memberships, private readonly AuditLogger $audit) {}

    /** Блокирует пользователя и исключает его из команды; если состав менять нельзя, ничего не меняется. */
    public function block(int $userId, string $reason): void
    {
        DB::transaction(function () use ($userId, $reason) {
            $user = User::findOrFail($userId);

            if ($user->isAdmin()) {
                throw BusinessRuleException::because('admin_not_blockable');
            }

            // Порядок блокировок везде один: мероприятия, команды, пользователи.
            $this->memberships->removeBlocked($user);
            $user = User::lockForUpdate()->findOrFail($userId);

            if ($user->is_blocked) {
                throw BusinessRuleException::because('already_blocked');
            }

            // Пользователя могли принять в команду, пока запрос ждал блокировку.
            if ($user->activeMembership()->exists()) {
                throw BusinessRuleException::because('user_changed');
            }

            $user->is_blocked = true;
            $user->blocked_at = now();
            $user->block_reason = $reason;
            $user->save();

            $this->audit->log(AuditAction::UserBlocked, $user, ['is_blocked' => false], ['is_blocked' => true, 'block_reason' => $reason]);
        }, RegistrationLocks::ATTEMPTS);
    }

    public function unblock(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            $user = User::lockForUpdate()->findOrFail($userId);

            if (! $user->is_blocked) {
                throw BusinessRuleException::because('not_blocked');
            }

            $old = ['is_blocked' => true, 'block_reason' => $user->block_reason];
            $user->is_blocked = false;
            $user->blocked_at = null;
            $user->block_reason = null;
            $user->save();

            $this->audit->log(AuditAction::UserUnblocked, $user, $old, ['is_blocked' => false]);
        });
    }
}
