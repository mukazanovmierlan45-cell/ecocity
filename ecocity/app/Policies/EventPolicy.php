<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    /** Черновик для всех, кроме администратора, не существует. */
    public function view(?User $user, Event $event): Response
    {
        return ! $event->isDraft() || $user?->isAdmin()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): Response
    {
        return $this->adminOnly($user, $event);
    }

    public function delete(User $user, Event $event): Response
    {
        return $this->adminOnly($user, $event);
    }

    public function changeStatus(User $user, Event $event): Response
    {
        return $this->adminOnly($user, $event);
    }

    /** Все регистрации, исключение команд, история статусов, присутствие. */
    public function manageRegistrations(User $user, Event $event): Response
    {
        return $this->adminOnly($user, $event);
    }

    /** Регистрация команды и отмена: только капитан, состояние проверяет сервис. */
    public function register(User $user, Event $event): Response
    {
        return $event->isDraft()
            ? Response::denyAsNotFound()
            : ($user->isCaptain() ? Response::allow() : Response::deny());
    }

    private function adminOnly(User $user, Event $event): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : ($event->isDraft() ? Response::denyAsNotFound() : Response::deny());
    }
}
