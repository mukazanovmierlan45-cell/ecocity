<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Лист ожидания. Методы вызываются внутри транзакции, в которой мероприятие и
 * команды уже заблокированы через RegistrationLocks.
 */
class WaitlistService
{
    public function __construct(private readonly AuditLogger $audit, private readonly Notifier $notifier) {}

    /**
     * Подтверждает подходящие команды в порядке очереди. Команда, которая не
     * помещается, сохраняет место в очереди и не задерживает следующих.
     */
    public function process(Event $event): void
    {
        if (! $event->registrationIsOpen()) {
            return;
        }

        $free = max(0, $event->capacity - $event->occupants()->count());

        foreach ($event->waitlist()->with('team.activeMemberships.user')->get() as $registration) {
            $members = $registration->team->activeMemberships->pluck('user');

            if ($members->count() > $free
                || $members->count() < config('ecocity.min_team_size')
                || $this->conflicting($registration->team_id, $event, [RegistrationStatus::Confirmed])) {
                continue;
            }

            $this->confirm($registration, $event, $members, 'waitlist_promoted');
            $free -= $members->count();
        }
    }

    /**
     * Переводит регистрацию в «Подтверждена», записывает состав и уведомляет команду.
     *
     * @param  iterable<User>  $members
     */
    public function confirm(EventRegistration $registration, Event $event, iterable $members, string $notification): void
    {
        $registration->status = RegistrationStatus::Confirmed;
        $registration->confirmed_at = now();
        $registration->save();

        $registration->participants()->createMany(collect($members)->map(fn (User $user) => ['user_id' => $user->id]));

        $this->audit->log(AuditAction::RegistrationConfirmed, $registration, new: [
            'event' => $event->title, 'team' => $registration->team->name, 'participants' => count($members),
        ]);
        $this->notifier->send($members, $notification,
            ['team' => $registration->team->name, 'event' => $event->title], Notifier::eventUrl($event));
    }

    /** При закрытии регистрации очередь прекращает действие. */
    public function expire(Event $event): void
    {
        foreach ($event->waitlist()->with('team.captainMembership.user')->get() as $registration) {
            $registration->status = RegistrationStatus::Expired;
            $registration->ended_at = now();
            $registration->save();

            $names = ['team' => $registration->team->name, 'event' => $event->title];
            $this->audit->log(AuditAction::RegistrationExpired, $registration, new: $names);
            $this->notifier->send($registration->team->captain(), 'waitlist_expired', $names, Notifier::eventUrl($event));
        }
    }

    /**
     * Мероприятие, на которое команда уже зарегистрирована и время которого пересекается с данным.
     *
     * @param  list<RegistrationStatus>  $statuses
     */
    public function conflicting(int $teamId, Event $event, array $statuses): ?Event
    {
        return Event::whereKeyNot($event->id)
            ->where('starts_at', '<', $event->ends_at)
            ->where('ends_at', '>', $event->starts_at)
            ->whereHas('registrations', fn ($query) => $query->where('team_id', $teamId)->whereIn('status', $statuses))
            ->orderBy('starts_at')
            ->first();
    }

    /** @return Collection<int, User> */
    public function members(int $teamId): Collection
    {
        return User::whereHas('activeMembership', fn ($query) => $query->where('team_id', $teamId))->orderBy('id')->get();
    }
}
