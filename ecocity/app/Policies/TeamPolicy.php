<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Расформированные команды видит только администратор. */
    public function view(User $user, Team $team): Response
    {
        return ! $team->isDisbanded() || $user->isAdmin() ? Response::allow() : Response::denyAsNotFound();
    }

    /** Администратор не состоит в командах, поэтому и создать команду не может. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /** Редактирование, заявки, приглашения и передача капитанства. */
    public function manage(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function removeMember(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && ($user->isAdmin() || $user->isCaptainOf($team));
    }

    public function join(User $user, Team $team): bool
    {
        return ! $user->isAdmin();
    }

    public function leave(User $user, Team $team): bool
    {
        return $user->isMemberOf($team);
    }

    /** История членства и все регистрации команды. */
    public function viewHistory(User $user, Team $team): bool
    {
        return $user->isAdmin();
    }
}
