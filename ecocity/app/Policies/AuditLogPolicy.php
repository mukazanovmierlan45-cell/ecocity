<?php

namespace App\Policies;

use App\Models\User;

/** Записи журнала доступны только для чтения, поэтому других действий нет. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
