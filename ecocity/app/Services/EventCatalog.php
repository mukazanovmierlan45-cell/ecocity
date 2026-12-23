<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\Text;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Выборки мероприятий для списков.
 */
class EventCatalog
{
    private const PER_PAGE = 9;

    private const HOME_CARDS = 3;

    /** @param  array<string, mixed>  $filters  проверенные значения из EventListRequest */
    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        $query = Event::query()->with('direction')->withSeats();

        if (! $user?->isAdmin()) {
            $query->published();
        }

        if ($user?->isCaptain()) {
            $query->with(['registrations' => fn ($registrations) => $registrations
                ->where('team_id', $user->activeMembership->team_id)
                ->orderBy('id')]);
        }

        $this->filter($query, $filters);
        $this->sort($query, $filters['sort'] ?? 'date');

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /** Карточки главной страницы: сначала открытая регистрация, затем закрытая. */
    public function upcoming(): Collection
    {
        return Event::query()->with('direction')->withSeats()
            ->whereIn('status', [EventStatus::Open, EventStatus::Closed])
            ->where('starts_at', '>', now())
            ->orderByRaw('status = ? DESC', [EventStatus::Open->value])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(self::HOME_CARDS)
            ->get();
    }

    /** Ближайшее мероприятие, на которое у команды есть подтверждённая регистрация. */
    public function nextForTeam(Team $team): ?Event
    {
        return Event::query()
            ->whereIn('status', [EventStatus::Open, EventStatus::Closed])
            ->where('ends_at', '>', now())
            ->whereHas('confirmedRegistrations', fn (Builder $query) => $query->where('team_id', $team->id))
            ->orderBy('starts_at')
            ->first();
    }

    private function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['direction'] ?? null, fn (Builder $q, $id) => $q->where('direction_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('events.status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->where('starts_at', '>=', LocalTime::startOfDay($date)))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->where('starts_at', '<=', LocalTime::endOfDay($date)))
            ->when($filters['q'] ?? null, fn (Builder $q, $text) => $q->where(fn (Builder $or) => $or
                ->where('title', 'like', Text::like($text))
                ->orWhere('address', 'like', Text::like($text))))
            ->when($filters['available'] ?? false, $this->withFreeSeats(...));
    }

    /**
     * Занятые места считаются одним запросом с GROUP BY. Условие HAVING по
     * occupied_count заставляло MySQL считать их для каждого мероприятия дважды.
     */
    private function withFreeSeats(Builder $query): void
    {
        $occupied = DB::table('event_registrations')
            ->join('registration_participants', 'registration_participants.event_registration_id', '=', 'event_registrations.id')
            ->where('event_registrations.status', RegistrationStatus::Confirmed->value)
            ->select('event_registrations.event_id')->selectRaw('COUNT(*) AS seats')
            ->groupBy('event_registrations.event_id');

        $query->leftJoinSub($occupied, 'occupied', 'occupied.event_id', '=', 'events.id')
            ->whereRaw('COALESCE(occupied.seats, 0) < events.capacity');
    }

    private function sort(Builder $query, string $sort): void
    {
        match ($sort) {
            'seats_desc' => $query->orderByRaw('GREATEST(0, CAST(capacity AS SIGNED) - occupied_count) DESC'),
            'seats_asc' => $query->orderByRaw('GREATEST(0, CAST(capacity AS SIGNED) - occupied_count) ASC'),
            // Ближайшие предстоящие сначала, затем прошедшие в обратном порядке.
            default => $query
                ->orderByRaw('starts_at < ?', [now()])
                ->orderByRaw('CASE WHEN starts_at >= ? THEN starts_at END', [now()])
                ->orderByDesc('starts_at'),
        };

        $query->orderBy('events.id');
    }
}
