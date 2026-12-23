<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Жизненный цикл мероприятия. Схема переходов описана в EventStatus, здесь
 * проверяются дополнительные условия и выполняются последствия.
 */
class EventStatusService
{
    public function __construct(
        private readonly RegistrationLocks $locks,
        private readonly WaitlistService $waitlist,
        private readonly StatisticsService $statistics,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    /** @param  User|null  $actor  null — переход выполняет система */
    public function change(int $eventId, EventStatus $to, ?User $actor, ?string $comment = null): void
    {
        DB::transaction(function () use ($eventId, $to, $actor, $comment) {
            $event = $this->locks->acquire([$eventId])->firstOrFail();
            $this->ensureAllowed($event, $to);
            $this->apply($event, $to, $actor, $comment);
        }, RegistrationLocks::ATTEMPTS);
    }

    /** Закрывает регистрацию, период которой истёк. Возвращает количество мероприятий. */
    public function closeExpiredRegistrations(): int
    {
        $expired = Event::where('status', EventStatus::Open)->where('registration_ends_at', '<', now())->orderBy('id')->pluck('id');

        return $expired->filter(fn (int $id) => DB::transaction(function () use ($id) {
            $event = $this->locks->acquire([$id])->first();

            // Пока ждали блокировку, мероприятие могли закрыть или продлить.
            if ($event?->status !== EventStatus::Open || ! $event->registration_ends_at->isPast()) {
                return false;
            }

            $this->apply($event, EventStatus::Closed, null, __('messages.status_closed_automatically'));

            return true;
        }, RegistrationLocks::ATTEMPTS))->count();
    }

    private function ensureAllowed(Event $event, EventStatus $to): void
    {
        $from = $event->status;

        if (! $from->canTransitionTo($to)) {
            throw BusinessRuleException::because('status_transition_invalid', ['from' => $from->label(), 'to' => $to->label()]);
        }

        $problem = match (true) {
            $to === EventStatus::Open && $event->registration_ends_at->isPast() => 'status_registration_period_over',
            $to === EventStatus::Open && $event->starts_at->isPast() => 'status_event_started',
            $to === EventStatus::Draft && $event->registrations()->exists() => 'status_has_registrations',
            $to === EventStatus::Completed && ! $event->ends_at->isPast() => 'status_event_not_finished',
            default => null,
        };

        if ($problem) {
            throw BusinessRuleException::because($problem);
        }
    }

    private function apply(Event $event, EventStatus $to, ?User $actor, ?string $comment): void
    {
        $from = $event->status;

        $event->status = $to;
        $event->cancel_reason = $to === EventStatus::Cancelled ? $comment : null;
        $event->save();

        $event->statusChanges()->create([
            'user_id' => $actor?->id, 'from_status' => $from, 'to_status' => $to, 'comment' => $comment,
        ]);
        $this->audit->log(AuditAction::EventStatusChanged, $event, ['status' => $from], ['status' => $to, 'comment' => $comment]);

        match ($to) {
            EventStatus::Closed => $this->waitlist->expire($event),
            EventStatus::Cancelled => $this->cancelRegistrations($event),
            default => null,
        };

        $this->statistics->forget();
    }

    private function cancelRegistrations(Event $event): void
    {
        $registrations = $event->registrations()->active()->with('team.activeMemberships.user')->get();

        foreach ($registrations as $registration) {
            $registration->status = RegistrationStatus::EventCancelled;
            $registration->ended_at = now();
            $registration->save();
        }

        $members = $registrations->flatMap(fn ($registration) => $registration->team->activeMemberships->pluck('user'));

        $this->notifier->send($members, 'event_cancelled',
            ['event' => $event->title, 'reason' => $event->cancel_reason], Notifier::eventUrl($event));

        // Очередь database пишет задания в ту же БД, поэтому откат отменит и письма.
        foreach ($members as $member) {
            Mail::to($member->email)->queue(new EventCancelledMail($event, $member->name));
        }
    }
}
