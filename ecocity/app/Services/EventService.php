<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\StaleEventException;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

class EventService
{
    private const DATES = ['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'];

    /** Поля, которые нельзя менять после закрытия регистрации. */
    public const LOCKED_AFTER_CLOSING = ['starts_at', 'ends_at', 'capacity'];

    public function __construct(
        private readonly RegistrationLocks $locks,
        private readonly WaitlistService $waitlist,
        private readonly EventImageService $images,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function create(array $data, ?UploadedFile $image): Event
    {
        return $this->withImage($image, fn (?string $name) => DB::transaction(function () use ($data, $name) {
            $event = new Event($data);
            $event->image = $name;
            $event->save();
            $this->audit->log(AuditAction::EventCreated, $event, new: Arr::except($data, 'description'));

            return $event;
        }));
    }

    /** @param  array<string, mixed>  $data */
    public function update(int $eventId, int $version, array $data, ?UploadedFile $image, bool $removeImage): void
    {
        $this->withImage($image, fn (?string $name) => DB::transaction(function () use ($eventId, $version, $data, $name, $removeImage) {
            $event = $this->locks->acquire([$eventId])->firstOrFail();

            if ($event->version !== $version) {
                throw new StaleEventException;
            }

            $before = $event->getAttributes();
            $event->fill($this->keepUnchangedDates($event, $data));
            $this->ensureAllowed($event);

            $oldImage = $event->image;
            if ($name || $removeImage) {
                $event->image = $name;
            }

            $moved = $event->isDirty(['starts_at', 'ends_at', 'address']);
            $event->save();

            if ($oldImage !== $event->image) {
                DB::afterCommit(fn () => $this->images->delete($oldImage));
            }

            $this->audit->logChanges(AuditAction::EventUpdated, $event, $before);

            if ($moved) {
                $this->notifyParticipants($event);
            }

            $this->waitlist->process($event);
        }, RegistrationLocks::ATTEMPTS));
    }

    public function delete(int $eventId): void
    {
        DB::transaction(function () use ($eventId) {
            $event = $this->locks->acquire([$eventId])->firstOrFail();

            if (! $event->isDraft()) {
                throw BusinessRuleException::because('event_delete_only_draft');
            }

            $this->audit->log(AuditAction::EventDeleted, $event, old: ['title' => $event->title]);
            $event->delete();
            DB::afterCommit(fn () => $this->images->delete($event->image));
        });
    }

    /**
     * Условия, зависящие от текущего состояния. Форма проверяет их же, чтобы
     * показать ошибку у поля, но решает проверка под блокировкой.
     */
    private function ensureAllowed(Event $event): void
    {
        if (self::hasLockedFields($event->status) && $event->isDirty(self::LOCKED_AFTER_CLOSING)) {
            throw BusinessRuleException::because('event_fields_locked');
        }

        if ($event->status === EventStatus::Open && $event->capacity < $occupied = $event->occupiedSeats()) {
            throw BusinessRuleException::because('event_capacity_too_small', ['occupied' => $occupied]);
        }
    }

    public static function hasLockedFields(EventStatus $status): bool
    {
        return in_array($status, [EventStatus::Closed, EventStatus::Completed, EventStatus::Cancelled], true);
    }

    /**
     * В форме нет секунд. Если дата не менялась, оставляем исходное значение,
     * иначе каждое сохранение обрезало бы её до минуты.
     */
    private function keepUnchangedDates(Event $event, array $data): array
    {
        foreach (self::DATES as $field) {
            if (isset($data[$field]) && $event->$field->startOfMinute()->equalTo($data[$field])) {
                unset($data[$field]);
            }
        }

        return $data;
    }

    private function notifyParticipants(Event $event): void
    {
        $members = User::whereHas('participations.registration', fn ($query) => $query
            ->where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed))->get();

        $this->notifier->send($members, 'event_changed',
            ['event' => $event->title, 'address' => $event->address] + Notifier::eventTimes($event), Notifier::eventUrl($event));
    }

    /** Если сохранить запись не удалось, уже созданные файлы удаляются. */
    private function withImage(?UploadedFile $image, callable $save): mixed
    {
        $name = $image ? $this->images->store($image) : null;

        try {
            return $save($name);
        } catch (Throwable $e) {
            $this->images->delete($name);

            throw $e;
        }
    }
}
