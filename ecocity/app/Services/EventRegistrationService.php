<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use App\Support\LocalTime;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Регистрация команд на мероприятия. Все операции выполняются в транзакции с
 * блокировкой строки мероприятия, поэтому занятые места не превышают лимит.
 */
class EventRegistrationService
{
    public function __construct(
        private readonly RegistrationLocks $locks,
        private readonly WaitlistService $waitlist,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    /** Подтверждает регистрацию, если хватает мест. */
    public function register(int $eventId, User $captain): void
    {
        $this->asCaptain($eventId, $captain, function (Event $event, Team $team) use ($captain) {
            $members = $this->ensureCanRegister($event, $team);
            $available = $event->freeSeats();

            if ($members->count() > $available) {
                throw BusinessRuleException::because('registration_no_seats', [
                    'required' => $members->count(), 'available' => $available,
                ]);
            }

            $this->waitlist->confirm($this->newRegistration($event, $team, $captain), $event, $members, 'registration_confirmed');
        });
    }

    /** Ставит команду в лист ожидания. Если места успели освободиться, сразу подтверждает. */
    public function joinWaitlist(int $eventId, User $captain): RegistrationStatus
    {
        return $this->asCaptain($eventId, $captain, function (Event $event, Team $team) use ($captain) {
            $members = $this->ensureCanRegister($event, $team);
            $registration = $this->newRegistration($event, $team, $captain);

            if ($members->count() <= $event->freeSeats()) {
                $this->waitlist->confirm($registration, $event, $members, 'registration_confirmed');

                return RegistrationStatus::Confirmed;
            }

            $registration->status = RegistrationStatus::Waitlisted;
            $registration->waitlisted_at = now();
            $registration->save();
            $this->audit->log(AuditAction::RegistrationWaitlisted, $registration, new: ['event' => $event->title, 'team' => $team->name]);

            return RegistrationStatus::Waitlisted;
        });
    }

    /** Отмена участия или выход из листа ожидания. */
    public function cancel(int $eventId, User $captain): void
    {
        $this->asCaptain($eventId, $captain, function (Event $event, Team $team) {
            $registration = $event->registrations()->active()->where('team_id', $team->id)->first()
                ?? throw BusinessRuleException::because('registration_not_found');

            if ($event->registrationIsClosed()) {
                throw BusinessRuleException::because('registration_closed', ['event' => $event->title]);
            }

            $this->end($registration, RegistrationStatus::CancelledByTeam);
            $this->audit->log(AuditAction::RegistrationCancelled, $registration, new: ['event' => $event->title, 'team' => $team->name]);
            $this->waitlist->process($event);
        });
    }

    /** Исключение команды администратором. */
    public function exclude(EventRegistration $registration, string $reason): void
    {
        DB::transaction(function () use ($registration, $reason) {
            $event = $this->locks->acquire([$registration->event_id], [$registration->team_id])->firstOrFail();
            $registration = EventRegistration::with('team')->findOrFail($registration->id);

            if (! $registration->status->isActive() || ! in_array($event->status, [EventStatus::Open, EventStatus::Closed], true)) {
                throw BusinessRuleException::because('registration_not_active');
            }

            $registration->end_reason = $reason;
            $this->end($registration, RegistrationStatus::Excluded);

            $names = ['event' => $event->title, 'team' => $registration->team->name, 'reason' => $reason];
            $this->audit->log(AuditAction::RegistrationExcluded, $registration, new: $names);
            $this->notifier->send($this->waitlist->members($registration->team_id), 'registration_excluded', $names, Notifier::eventUrl($event));
            $this->waitlist->process($event);
        }, RegistrationLocks::ATTEMPTS);
    }

    /**
     * @template T
     *
     * @param  Closure(Event, Team): T  $action
     * @return T
     */
    private function asCaptain(int $eventId, User $captain, Closure $action): mixed
    {
        $teamId = $captain->activeMembership?->team_id;

        return DB::transaction(function () use ($eventId, $teamId, $captain, $action) {
            $event = $this->locks->acquire([$eventId], [$teamId])->firstOrFail();
            $team = Team::with('captainMembership')->findOrFail($teamId);

            // Права капитана могли перейти к другому, пока запрос ждал блокировку.
            if ($team->captainMembership?->user_id !== $captain->id) {
                throw BusinessRuleException::because('not_captain');
            }

            return $action($event, $team);
        }, RegistrationLocks::ATTEMPTS);
    }

    /** @return Collection<int, User> состав команды */
    private function ensureCanRegister(Event $event, Team $team): Collection
    {
        if ($event->registrationNotStarted()) {
            throw BusinessRuleException::because('registration_not_started', [
                'event' => $event->title, 'datetime' => LocalTime::dateTime($event->registration_starts_at),
            ]);
        }

        if (! $event->registrationIsOpen()) {
            throw BusinessRuleException::because('registration_closed', ['event' => $event->title]);
        }

        if ($event->registrations()->active()->where('team_id', $team->id)->exists()) {
            throw BusinessRuleException::because('registration_exists', ['team' => $team->name]);
        }

        $members = $this->waitlist->members($team->id);

        if ($members->count() < config('ecocity.min_team_size')) {
            throw BusinessRuleException::because('registration_too_small', ['min' => config('ecocity.min_team_size')]);
        }

        if ($conflict = $this->waitlist->conflicting($team->id, $event, RegistrationStatus::active())) {
            throw BusinessRuleException::because('registration_overlap', ['team' => $team->name, 'event' => $conflict->title]);
        }

        return $members;
    }

    private function newRegistration(Event $event, Team $team, User $captain): EventRegistration
    {
        $registration = new EventRegistration(['event_id' => $event->id, 'team_id' => $team->id, 'registered_by' => $captain->id]);

        return $registration->setRelation('team', $team);
    }

    private function end(EventRegistration $registration, RegistrationStatus $status): void
    {
        $registration->status = $status;
        $registration->ended_at = now();
        $registration->save();
    }
}
