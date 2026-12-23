<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Запрет блокировать администраторов проверяет сервис, чтобы показать причину. */
    public function block(User $user, User $target): bool
    {
        return $user->isAdmin();
    }
}
