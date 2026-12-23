<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\RegistrationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Личное участие пользователя: только мероприятия, где он сам входит в состав
 * подтверждённой регистрации.
 */
class ParticipationHistory
{
    /** @return array{upcoming: Collection<int, RegistrationParticipant>, completed: Collection<int, RegistrationParticipant>} */
    public function of(User $user): array
    {
        $participations = $user->participations()
            ->with('registration.event')
            ->whereHas('registration', fn ($query) => $query
                ->where('status', RegistrationStatus::Confirmed)
                ->whereRelation('event', 'status', '<>', EventStatus::Cancelled))
            ->get();

        return [
            'upcoming' => $participations
                ->filter(fn ($item) => $item->registration->event->status !== EventStatus::Completed && $item->registration->event->ends_at->isFuture())
                ->sortBy('registration.event.starts_at'),
            'completed' => $participations
                ->filter(fn ($item) => $item->registration->event->status === EventStatus::Completed)
                ->sortByDesc('registration.event.starts_at'),
        ];
    }
}
