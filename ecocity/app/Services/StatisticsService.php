<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\RegistrationParticipant;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Показатели «EcoCity в цифрах» для главной страницы и страницы «О компании».
 */
class StatisticsService
{
    private const CACHE_KEY = 'site-statistics';

    /** @return array{volunteers: int, teams: int, events: int, attended: int} */
    public function totals(): array
    {
        $minutes = (int) config('ecocity.stats_cache_minutes');

        if ($minutes <= 0) {
            return $this->calculate();
        }

        $cached = Cache::get(self::CACHE_KEY);

        // Срок сравнивается с текущей настройкой, поэтому её изменение действует сразу.
        if ($cached && $cached['at'] > now()->subMinutes($minutes)->getTimestamp()) {
            return $cached['totals'];
        }

        $totals = $this->calculate();
        Cache::put(self::CACHE_KEY, ['at' => now()->getTimestamp(), 'totals' => $totals], now()->addMinutes($minutes));

        return $totals;
    }

    /** Сбрасывает кэш после фиксации транзакции, чтобы в него не попали старые данные. */
    public function forget(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** @return array{volunteers: int, teams: int, events: int, attended: int} */
    private function calculate(): array
    {
        return [
            'volunteers' => User::volunteers()->where('is_blocked', false)->count(),
            'teams' => Team::active()->count(),
            'events' => Event::where('status', EventStatus::Completed)->count(),
            'attended' => RegistrationParticipant::where('attended', true)
                ->whereRelation('registration.event', 'status', EventStatus::Completed)
                ->count(),
        ];
    }
}
