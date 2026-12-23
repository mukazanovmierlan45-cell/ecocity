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
}
