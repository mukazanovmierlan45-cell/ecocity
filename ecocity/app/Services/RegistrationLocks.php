<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;

/**
 * Единый порядок блокировок для операций с местами и составом: сначала
 * мероприятия по возрастанию id, затем команды по возрастанию id. Одинаковый
 * порядок во всех сервисах не даёт транзакциям ждать друг друга по кругу.
 */
class RegistrationLocks
{
    /** Повторы транзакции на случай взаимной блокировки. */
    public const ATTEMPTS = 5;

    /**
     * Блокирует мероприятия, указанные команды и команды из листов ожидания:
     * при освобождении мест их регистрации тоже могут измениться.
     *
     * @param  list<int>  $eventIds
     * @param  list<int>  $teamIds
     * @return Collection<int, Event> мероприятия по id
     */
    public function acquire(array $eventIds, array $teamIds = []): Collection
    {
        $events = Event::whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $waiting = EventRegistration::whereIn('event_id', $eventIds)
            ->where('status', RegistrationStatus::Waitlisted)
            ->pluck('team_id')
            ->all();

        Team::whereIn('id', [...$teamIds, ...$waiting])->orderBy('id')->lockForUpdate()->get('id');

        return $events;
    }
}
