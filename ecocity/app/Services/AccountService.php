<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array{name: string, email: string, phone: string, password: string}  $data */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create($data);
            $this->audit->log(AuditAction::UserRegistered, $user, new: Arr::except($data, 'password'), user: $user);

            return $user;
        });
    }

    /** @param  array{name: string, email: string, phone: string}  $data */
    public function updateProfile(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $before = $user->getAttributes();
            $user->update($data);
            $this->audit->logChanges(AuditAction::ProfileUpdated, $user, $before);
        });
    }

    /**
     * Меняет пароль и завершает остальные сеансы. Сеансы с прежним хешем пароля
     * закрывает middleware AuthenticateSession, новый remember_token отключает
     * «Запомнить меня» на других устройствах, а строки в sessions удаляются сразу.
     */
    public function changePassword(User $user, string $password, string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $password, $currentSessionId) {
            $user->password = $password;
            $user->must_change_password = false;
            $user->setRememberToken(Str::random(60));
            $user->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->where('id', '<>', $currentSessionId)
                    ->delete();
            }

            $this->audit->log(AuditAction::PasswordChanged, $user);
        });
    }
}
