<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\FindsDemoUsers;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    use FindsDemoUsers;

    private CarbonImmutable $now;

    public function run(CarbonImmutable $now): void
    {
        $this->now = $now;

        $park = $this->event('Субботник в Центральном парке', DirectionSeeder::PARKS, EventStatus::Open,
            7, '10:00', '14:00', -5, 5, 20, 'г. Астана, Центральный парк, главный вход',
            "Приводим в порядок аллеи и газоны Центрального парка.\n\nСобираем мусор, листву и сухие ветки, красим скамейки. Перчатки, мешки и инвентарь выдаём на месте, перед началом проводим инструктаж.");
        $this->confirm($park, 'Зелёный патруль', range(1, 5), 4);
        $this->confirm($park, 'Чистый берег', range(6, 12), 3);
        $this->history($park, [[EventStatus::Draft, EventStatus::Open, 5]]);

        $river = $this->event('Очистка берега реки Есиль', DirectionSeeder::WATER, EventStatus::Open,
            7, '13:00', '17:00', -5, 6, 15, 'г. Астана, набережная реки Есиль, у пешеходного моста',
            "Собираем пластик и бытовой мусор, который попадает в воду.\n\nПластик сортируем на месте и отправляем на переработку. Возьмите непромокаемую обувь.");
        $this->confirm($river, 'Эко-десант', range(13, 20), 4);
        $this->history($river, [[EventStatus::Draft, EventStatus::Open, 5]]);

        $streets = $this->event('Чистые улицы Старого города', DirectionSeeder::STREETS, EventStatus::Open,
            12, '09:00', '12:00', -3, 10, 10, 'г. Астана, проспект Республики, 15',
            "Убираем тротуары, газоны и остановки на улицах Старого города.\n\nМаршрут разбит на участки, каждая команда получает свой.");
        $this->confirm($streets, 'Эко-десант', range(13, 20), 2);
        $this->waitlist($streets, 'Зелёный патруль', 1, 1);
        $this->history($streets, [[EventStatus::Draft, EventStatus::Open, 3]]);

        $trees = $this->event('Высадка деревьев в сквере Победы', DirectionSeeder::GREENING, EventStatus::Closed,
            2, '10:00', '15:00', -10, -1, 30, 'г. Астана, сквер Победы',
            "Высаживаем молодые клёны и берёзы и разбиваем клумбы.\n\nСаженцы и инструменты предоставляет EcoCity, опыт не нужен.");
        $this->confirm($trees, 'Листопад', range(21, 23), 8);
        $this->confirm($trees, 'Городские садовники', range(24, 25), 7);
        $this->history($trees, [
            [EventStatus::Draft, EventStatus::Open, 10],
            [EventStatus::Open, EventStatus::Closed, 1],
        ]);

        $embankment = $this->event('Весенняя уборка набережной', DirectionSeeder::WATER, EventStatus::Completed,
            -20, '10:00', '13:00', -35, -22, 25, 'г. Астана, набережная реки Есиль, амфитеатр',
            "Убираем набережную после зимы: мусор, песок и прошлогоднюю листву.\n\nСобранный мусор вывозят городские службы.");
        $this->confirm($embankment, 'Зелёный патруль', range(1, 4), 30, absent: []);
        $this->confirm($embankment, 'Эко-десант', range(13, 20), 29, absent: [19, 20]);
        $this->history($embankment, [
            [EventStatus::Draft, EventStatus::Open, 35],
            [EventStatus::Open, EventStatus::Closed, 22],
            [EventStatus::Closed, EventStatus::Completed, 19],
        ]);

        $reason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
        $marathon = $this->event('Эко-марафон', DirectionSeeder::STREETS, EventStatus::Cancelled,
            15, '08:00', '12:00', -10, 10, 50, 'г. Астана, проспект Мангилик Ел, 53',
            "Проходим пять километров по проспекту и собираем мусор по пути.\n\nНа финише взвешиваем собранное и награждаем команды.", $reason);
        $this->registration($marathon, 'Чистый берег', RegistrationStatus::EventCancelled, 9, range(6, 12), [
            'confirmed_at' => $this->now->subDays(9),
            'ended_at' => $this->now->subDays(2),
        ]);
        $this->history($marathon, [
            [EventStatus::Draft, EventStatus::Open, 10],
            [EventStatus::Open, EventStatus::Cancelled, 2, $reason],
        ]);

        $this->event('Озеленение школьного двора', DirectionSeeder::GREENING, EventStatus::Draft,
            30, '10:00', '13:00', 5, 25, 20, 'г. Астана, улица Сарыарка, 22, школа-лицей',
            'Высаживаем кустарники и цветы во дворе школы вместе с учениками и родителями.');

        $forest = $this->event('Уборка лесопарка', DirectionSeeder::PARKS, EventStatus::Open,
            25, '10:00', '14:00', 2, 20, 40, 'г. Астана, Ботанический сад, южный вход',
            "Очищаем тропы и поляны лесопарка от мусора и валежника.\n\nНаденьте закрытую одежду и удобную обувь.");
        $this->history($forest, [[EventStatus::Draft, EventStatus::Open, 1]]);
    }

    private function event(
        string $title, string $direction, EventStatus $status,
        int $day, string $from, string $to, int $registrationFrom, int $registrationTo,
        int $capacity, string $address, string $description, ?string $cancelReason = null,
    ): Event {
        // «D+7 10:00» — это время по Алматы, поэтому день берётся в том же поясе.
        $date = $this->now->setTimezone(LocalTime::zone())->addDays($day);

        $event = new Event([
            'title' => $title,
            'direction_id' => Direction::where('name', $direction)->value('id'),
            'description' => $description,
            'address' => $address,
            'starts_at' => $date->setTimeFromTimeString($from)->utc(),
            'ends_at' => $date->setTimeFromTimeString($to)->utc(),
            'registration_starts_at' => $this->now->addDays($registrationFrom),
            'registration_ends_at' => $this->now->addDays($registrationTo),
            'capacity' => $capacity,
        ]);
        $event->status = $status;
        $event->cancel_reason = $cancelReason;
        $event->created_at = $this->now->subDays(40);
        $event->save();

        return $event;
    }

    /**
     * @param  list<int>  $users
     * @param  list<int>|null  $absent  номера отсутствовавших или null, если присутствие не отмечалось
     */
    private function confirm(Event $event, string $team, array $users, int $daysAgo, ?array $absent = null): void
    {
        $this->registration($event, $team, RegistrationStatus::Confirmed, $daysAgo, $users, [
            'confirmed_at' => $this->now->subDays($daysAgo),
        ], $absent);
    }

    private function waitlist(Event $event, string $team, int $captain, int $daysAgo): void
    {
        $this->registration($event, $team, RegistrationStatus::Waitlisted, $daysAgo, [$captain], [
            'waitlisted_at' => $this->now->subDays($daysAgo),
        ]);
    }

    /**
     * @param  list<int>  $users  первый в списке — капитан, который регистрировал команду
     * @param  array<string, mixed>  $dates
     * @param  list<int>|null  $absent
     */
    private function registration(
        Event $event, string $team, RegistrationStatus $status, int $daysAgo,
        array $users, array $dates, ?array $absent = null,
    ): void {
        $registration = new EventRegistration([
            'event_id' => $event->id,
            'team_id' => Team::activeNamed($team)->value('id'),
            'registered_by' => $this->user($users[0])->id,
            ...$dates,
        ]);
        $registration->status = $status;
        $registration->created_at = $this->now->subDays($daysAgo);
        $registration->save();

        // Состав хранится только у регистраций, которые были подтверждены.
        if ($status === RegistrationStatus::Waitlisted) {
            return;
        }

        foreach ($users as $number) {
            $registration->participants()->create([
                'user_id' => $this->user($number)->id,
                'attended' => $absent === null ? null : ! in_array($number, $absent, true),
            ]);
        }
    }

    /** @param  list<array{0: EventStatus, 1: EventStatus, 2: int, 3?: string}>  $changes */
    private function history(Event $event, array $changes): void
    {
        foreach ($changes as $change) {
            $row = $event->statusChanges()->make([
                'user_id' => $this->admin()->id,
                'from_status' => $change[0],
                'to_status' => $change[1],
                'comment' => $change[3] ?? null,
            ]);
            $row->created_at = $this->now->subDays($change[2]);
            $row->save();
        }
    }
}
