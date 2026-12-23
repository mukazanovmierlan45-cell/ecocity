<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $fillable = [
        'direction_id', 'title', 'description', 'address', 'capacity',
        'starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at',
    ];

    protected $attributes = [
        'status' => EventStatus::Draft->value,
        'version' => 1,
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Любое сохранение, включая смену статуса системой, меняет версию записи.
        static::updating(function (self $event) {
            $event->version = $event->getOriginal('version') + 1;
        });
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(EventStatusChange::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Confirmed);
    }

    /** Очередь ожидания в порядке постановки. */
    public function waitlist(): HasMany
    {
        return $this->registrations()
            ->where('status', RegistrationStatus::Waitlisted)
            ->orderBy('waitlisted_at')
            ->orderBy('id');
    }

    /** Люди, занимающие места: состав подтверждённых регистраций. */
    public function occupants(): HasManyThrough
    {
        return $this->hasManyThrough(RegistrationParticipant::class, EventRegistration::class)
            ->where('event_registrations.status', RegistrationStatus::Confirmed);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('events.status', '<>', EventStatus::Draft);
    }

    /** Добавляет occupied_count, чтобы списки не считали места отдельными запросами. */
    public function scopeWithSeats(Builder $query): void
    {
        $query->withCount('occupants as occupied_count');
    }

    public function occupiedSeats(): int
    {
        return $this->attributes['occupied_count'] ?? $this->occupants()->count();
    }

    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->occupiedSeats());
    }

    public function isDraft(): bool
    {
        return $this->status === EventStatus::Draft;
    }

    public function registrationNotStarted(): bool
    {
        return $this->status === EventStatus::Open && $this->registration_starts_at->isFuture();
    }

    /** Регистрация принимается только в пределах периода, даже если планировщик не запущен. */
    public function registrationIsOpen(): bool
    {
        return $this->status === EventStatus::Open
            && now()->betweenIncluded($this->registration_starts_at, $this->registration_ends_at);
    }

    /** Статус ещё «Открыта», но период истёк: состав команд уже менять нельзя. */
    public function registrationIsClosed(): bool
    {
        return $this->status === EventStatus::Closed
            || ($this->status === EventStatus::Open && $this->registration_ends_at->isPast());
    }

    public function attendanceEditable(): bool
    {
        return $this->status === EventStatus::Completed
            && now()->lessThanOrEqualTo($this->ends_at->addDays(config('ecocity.attendance_edit_days')));
    }

    public function imageUrl(string $size = 'thumb'): string
    {
        return $this->image
            ? asset("storage/events/{$this->image}-{$size}.webp")
            : asset('images/'.$this->direction->placeholder);
    }
}
