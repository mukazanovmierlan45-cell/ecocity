<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Согласует состав команды с её регистрациями (раздел 8.4 задания). Методы
 * вызываются внутри транзакции после lock(): исключение откатывает операцию целиком.
 */
class RosterService
{
    public function __construct(
        private readonly RegistrationLocks $locks,
        private readonly WaitlistService $waitlist,
        private readonly AuditLogger $audit,
    ) {}

    /** Блокирует команду вместе с мероприятиями, на которые она зарегистрирована. */
    public function lock(int $teamId): Team
    {
        $this->locks->acquire($this->registrations($teamId)->pluck('event_id')->all(), [$teamId]);

        // Пока ждали команду, она могла зарегистрироваться ещё куда-то. Взаимную
        // блокировку в этом редком случае снимает повтор транзакции.
        $this->locks->acquire($this->registrations($teamId)->pluck('event_id')->all(), [$teamId]);

        return Team::findOrFail($teamId);
    }

    public function add(Team $team, User $user): void
    {
        $confirmed = $this->confirmed($team);
        $this->ensureOpen($confirmed);

        foreach ($confirmed as $registration) {
            if ($registration->event->freeSeats() < 1) {
                throw BusinessRuleException::because('roster_no_seats', [
                    'event' => $registration->event->title, 'available' => 0, 'required' => 1,
                ]);
            }
        }

        foreach ($confirmed as $registration) {
            $registration->participants()->create(['user_id' => $user->id]);
        }
    }

    /** Вызывается до завершения членства: размер команды ещё прежний. */
    public function remove(Team $team, User $user): void
    {
        $confirmed = $this->confirmed($team);
        $this->ensureOpen($confirmed);

        if ($confirmed->isNotEmpty() && $team->activeMemberships()->count() - 1 < config('ecocity.min_team_size')) {
            throw BusinessRuleException::because('roster_too_small', [
                'event' => $confirmed->first()->event->title, 'min' => config('ecocity.min_team_size'),
            ]);
        }

        foreach ($confirmed as $registration) {
            $registration->participants()->where('user_id', $user->id)->delete();
            $this->waitlist->process($registration->event);
        }
    }

    /** Отменяет действующие регистрации расформированной команды. */
    public function cancelAll(Team $team): void
    {
        $registrations = $this->registrations($team->id);
        $this->ensureOpen($registrations->filter->isConfirmed());

        foreach ($registrations as $registration) {
            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->ended_at = now();
            $registration->save();

            $this->audit->log(AuditAction::RegistrationCancelled, $registration,
                new: ['event' => $registration->event->title, 'team' => $team->name]);
            $this->waitlist->process($registration->event);
        }
    }

    /**
     * Действующие регистрации, на которые влияет изменение состава. Завершённые
     * и отменённые мероприятия не учитываются.
     *
     * @return Collection<int, EventRegistration>
     */
    private function registrations(int $teamId): Collection
    {
        return EventRegistration::with('event')->active()
            ->where('team_id', $teamId)
            ->whereRelation('event', fn ($query) => $query->whereIn('status', [EventStatus::Open, EventStatus::Closed]))
            ->orderBy('event_id')
            ->get();
    }

    /** @return Collection<int, EventRegistration> */
    private function confirmed(Team $team): Collection
    {
        return $this->registrations($team->id)->filter->isConfirmed()->values();
    }

    /** @param  Collection<int, EventRegistration>  $registrations */
    private function ensureOpen(Collection $registrations): void
    {
        foreach ($registrations as $registration) {
            if ($registration->event->registrationIsClosed()) {
                throw BusinessRuleException::because('roster_registration_closed', ['event' => $registration->event->title]);
            }
        }
    }
}
