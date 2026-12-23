<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;

/**
 * Данные страницы мероприятия с учётом роли зрителя.
 */
class EventPage
{
    /** @return array<string, mixed> */
    public function data(Event $event, ?User $viewer): array
    {
        $event->load([
            'direction',
            'confirmedRegistrations' => fn ($query) => $query->with('team')->withCount('participants')->orderBy('confirmed_at'),
        ])->loadCount(['occupants as occupied_count', 'waitlist']);

        $data = ['event' => $event, ...$this->forMember($event, $viewer)];

        if ($viewer?->isAdmin()) {
            $data['registrations'] = $event->registrations()
                ->with(['team' => fn ($query) => $query->withCount('activeMemberships as members_count'), 'participants.user'])
                ->orderBy('id')->get();
            $data['statusChanges'] = $event->statusChanges()->with('user')->orderBy('created_at')->orderBy('id')->get();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function forMember(Event $event, ?User $viewer): array
    {
        $team = $viewer?->team();

        if (! $team) {
            return ['team' => null];
        }

        $registration = $event->registrations()->active()->where('team_id', $team->id)->first();

        return [
            'team' => $team->loadCount('activeMemberships as members_count'),
            'teamRegistration' => $registration,
            'position' => $registration?->isWaitlisted()
                ? $event->waitlist()->pluck('id')->search($registration->id) + 1
                : null,
            'participates' => (bool) $registration?->participants()->where('user_id', $viewer->id)->exists(),
        ];
    }
}
