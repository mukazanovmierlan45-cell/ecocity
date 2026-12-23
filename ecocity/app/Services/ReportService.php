<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Support\LocalTime;
use App\Support\Phone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Отчёты администратора. Сводные показатели считает MySQL (GROUP BY).
 */
class ReportService
{
    public const EVENT_HEADINGS = ['Команда', 'Участник', 'Телефон', 'Email', 'Присутствие'];

    private const PER_PAGE = 15;

    private const TOP_SIZE = 10;

    /**
     * Сводка по направлениям. Направления без мероприятий тоже показываются.
     *
     * @param  array<string, mixed>  $period  проверенные from и to
     */
    public function directions(array $period): Collection
    {
        $statuses = $this->inPeriod(DB::table('events'), $period)
            ->select('direction_id', 'status')->selectRaw('COUNT(*) AS total')
            ->groupBy('direction_id', 'status')->get()->groupBy('direction_id');

        $people = $this->participants($period)
            ->select('events.direction_id')
            ->selectRaw('COUNT(DISTINCT event_registrations.team_id) AS teams')
            ->selectRaw('COUNT(DISTINCT registration_participants.user_id) AS participants')
            ->selectRaw('100 * SUM(events.status = ? AND registration_participants.attended = 1)
                / NULLIF(SUM(events.status = ? AND registration_participants.attended IS NOT NULL), 0) AS attendance',
                [EventStatus::Completed->value, EventStatus::Completed->value])
            ->groupBy('events.direction_id')->get()->keyBy('direction_id');

        $occupied = $this->participants($period)->select('events.id')->selectRaw('COUNT(*) AS seats')->groupBy('events.id');
        $occupancy = $this->inPeriod(DB::table('events'), $period)
            ->leftJoinSub($occupied, 'occupied', 'occupied.id', '=', 'events.id')
            ->whereNotIn('events.status', [EventStatus::Draft->value, EventStatus::Cancelled->value])
            ->select('events.direction_id')->selectRaw('AVG(100 * COALESCE(occupied.seats, 0) / events.capacity) AS average')
            ->groupBy('events.direction_id')->pluck('average', 'direction_id');

        return Direction::orderBy('id')->get()->map(fn (Direction $direction) => (object) [
            'name' => $direction->name,
            'statuses' => ($statuses[$direction->id] ?? collect())->pluck('total', 'status'),
            'teams' => $people[$direction->id]->teams ?? 0,
            'participants' => $people[$direction->id]->participants ?? 0,
            'occupancy' => $occupancy[$direction->id] ?? null,
            'attendance' => $people[$direction->id]->attendance ?? null,
        ]);
    }

    /** @param  array<string, mixed>  $period */
    public function topVolunteers(array $period): Collection
    {
        return $this->participants($period)
            ->join('users', 'users.id', '=', 'registration_participants.user_id')
            ->where('events.status', EventStatus::Completed->value)
            ->where('registration_participants.attended', true)
            ->select('users.id', 'users.name', 'users.email')->selectRaw('COUNT(*) AS visits')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('visits')->orderBy('users.name')->orderBy('users.id')
            ->limit(self::TOP_SIZE)->get();
    }

    /** @param  array<string, mixed>  $period */
    public function events(array $period): LengthAwarePaginator
    {
        return $this->inPeriod(Event::query(), $period)
            ->withCount('occupants as occupied_count')
            ->orderByDesc('starts_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();
    }

    /** @return array{event: Event, registrations: Collection, totals: array<string, int|float|null>} */
    public function event(Event $event): array
    {
        $registrations = $event->confirmedRegistrations()->with(['team', 'participants.user'])->orderBy('confirmed_at')->orderBy('id')->get();
        $participants = $registrations->flatMap->participants;
        $present = $participants->where('attended', true)->count();
        $marked = $participants->whereNotNull('attended')->count();

        return [
            'event' => $event,
            'registrations' => $registrations,
            'totals' => [
                'teams' => $registrations->count(),
                'participants' => $participants->count(),
                'capacity' => $event->capacity,
                'present' => $present,
                'absent' => $marked - $present,
                'occupancy' => 100 * $participants->count() / $event->capacity,
                'attendance' => $marked ? 100 * $present / $marked : null,
            ],
        ];
    }

    /** @return iterable<list<string|int>> */
    public function eventRows(Event $event): iterable
    {
        ['registrations' => $registrations, 'totals' => $totals] = $this->event($event);

        foreach ($registrations as $registration) {
            foreach ($registration->participants as $participant) {
                yield [
                    $registration->team->name,
                    $participant->user->name,
                    Phone::format($participant->user->phone),
                    $participant->user->email,
                    $participant->attendanceLabel(),
                ];
            }
        }

        yield [];

        foreach (self::totalLabels($totals) as $label => $value) {
            yield [$label, $value];
        }
    }

    /**
     * @param  array<string, int|float|null>  $totals
     * @return array<string, string>
     */
    public static function totalLabels(array $totals): array
    {
        return [
            'Команд' => (string) $totals['teams'],
            'Участников' => $totals['participants'].' из '.$totals['capacity'],
            'Заполняемость' => self::percent($totals['occupancy']),
            'Присутствовали' => (string) $totals['present'],
            'Отсутствовали' => (string) $totals['absent'],
            'Процент присутствия' => self::percent($totals['attendance']),
        ];
    }

    public static function percent(int|float|string|null $value): string
    {
        return $value === null ? '—' : number_format((float) $value, 1, ',', '').' %';
    }

    /**
     * Составы подтверждённых регистраций за период.
     *
     * @param  array<string, mixed>  $period
     */
    private function participants(array $period): QueryBuilder
    {
        return $this->inPeriod(DB::table('events'), $period)
            ->join('event_registrations', 'event_registrations.event_id', '=', 'events.id')
            ->join('registration_participants', 'registration_participants.event_registration_id', '=', 'event_registrations.id')
            ->where('event_registrations.status', RegistrationStatus::Confirmed->value);
    }

    /**
     * @template T of Builder|QueryBuilder
     *
     * @param  T  $query
     * @param  array<string, mixed>  $period
     * @return T
     */
    private function inPeriod(Builder|QueryBuilder $query, array $period): Builder|QueryBuilder
    {
        return $query
            ->when($period['from'] ?? null, fn ($query, string $date) => $query->where('events.starts_at', '>=', LocalTime::startOfDay($date)))
            ->when($period['to'] ?? null, fn ($query, string $date) => $query->where('events.starts_at', '<=', LocalTime::endOfDay($date)));
    }
}
