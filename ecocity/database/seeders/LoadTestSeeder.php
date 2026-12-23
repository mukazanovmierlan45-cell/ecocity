<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Данные для проверки скорости списков и отчётов. Запускается отдельно:
 * php artisan db:seed --class=LoadTestSeeder
 *
 * Мероприятия проходят в разные дни, поэтому регистрации не пересекаются,
 * а лимит рассчитан так, чтобы все команды мероприятия помещались.
 */
class LoadTestSeeder extends Seeder
{
    private const USERS = 2000;

    private const TEAMS = 300;

    private const TEAM_SIZE = 6;

    private const EVENTS = 200;

    private const PAST_EVENTS = 120;

    private const TEAMS_PER_EVENT = 12;

    public function run(): void
    {
        DB::transaction(function () {
            $users = $this->users();
            $teams = $this->teams($users);
            $this->events($teams);
        });

        // После массовой вставки планировщик запросов опирается на старую статистику.
        // ANALYZE неявно фиксирует транзакцию, поэтому внутри теста он пропускается.
        if (DB::transactionLevel() === 0) {
            DB::statement('ANALYZE TABLE users, teams, team_memberships, events, event_registrations, registration_participants');
        }
    }

    /** @return list<int> */
    private function users(): array
    {
        $password = Hash::make('userpass1');

        return $this->insert('users', array_map(fn (int $number) => [
            'name' => 'Волонтёр '.$number,
            'email' => "load$number@ecocity.wsk",
            'phone' => sprintf('+7777%07d', $number),
            'password' => $password,
            'created_at' => now()->subMinutes($number * 60),
            'updated_at' => now(),
        ], range(1, self::USERS)));
    }

    /**
     * @param  list<int>  $users
     * @return array<int, list<int>> состав по идентификатору команды, первый — капитан
     */
    private function teams(array $users): array
    {
        $ids = $this->insert('teams', array_map(fn (int $number) => [
            'name' => "Отряд $number", 'description' => 'Команда для проверки скорости.',
            'created_at' => now()->subYear(), 'updated_at' => now(),
        ], range(1, self::TEAMS)));

        $teams = array_combine($ids, array_slice(array_chunk($users, self::TEAM_SIZE), 0, self::TEAMS));
        $memberships = [];

        foreach ($teams as $team => $members) {
            foreach ($members as $index => $user) {
                $memberships[] = [
                    'team_id' => $team, 'user_id' => $user, 'is_captain' => $index === 0,
                    'joined_at' => now()->subYear(), 'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }

        $this->insert('team_memberships', $memberships);

        return $teams;
    }

    /** @param  array<int, list<int>>  $teams */
    private function events(array $teams): void
    {
        $directions = Direction::pluck('id')->all();

        $events = $this->insert('events', array_map(function (int $number) use ($directions) {
            $past = $number <= self::PAST_EVENTS;
            $start = now()->startOfDay()->addHours(5)->addDays($past ? -30 - $number : $number - self::PAST_EVENTS + 30);

            return [
                'title' => "Проверочная уборка $number",
                'direction_id' => $directions[$number % count($directions)],
                'description' => 'Мероприятие создано для проверки скорости работы списков и отчётов.',
                'address' => "г. Астана, участок $number",
                'starts_at' => $start, 'ends_at' => $start->addHours(4),
                'registration_starts_at' => $past ? $start->subDays(20) : now()->subDays(5),
                'registration_ends_at' => $start->subDay(),
                'capacity' => self::TEAMS_PER_EVENT * self::TEAM_SIZE + $number % 20,
                'status' => ($past ? EventStatus::Completed : EventStatus::Open)->value,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }, range(1, self::EVENTS)));

        $teamIds = array_keys($teams);
        $registrations = [];

        foreach ($events as $index => $event) {
            for ($offset = 0; $offset < self::TEAMS_PER_EVENT; $offset++) {
                $team = $teamIds[($index * self::TEAMS_PER_EVENT + $offset) % count($teamIds)];
                $registrations[] = [
                    'event_id' => $event, 'team_id' => $team, 'registered_by' => $teams[$team][0],
                    'status' => RegistrationStatus::Confirmed->value, 'confirmed_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }

        $participants = [];

        foreach ($this->insert('event_registrations', $registrations) as $index => $registration) {
            $past = intdiv($index, self::TEAMS_PER_EVENT) < self::PAST_EVENTS;

            foreach ($teams[$registrations[$index]['team_id']] as $user) {
                $participants[] = [
                    'event_registration_id' => $registration, 'user_id' => $user,
                    'attended' => $past ? ($registration + $user) % 5 !== 0 : null,
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }

        $this->insert('registration_participants', $participants);
    }

    /**
     * Вставляет строки порциями и возвращает их идентификаторы. Один INSERT из
     * нескольких строк получает в InnoDB идущие подряд значения AUTO_INCREMENT.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<int>
     */
    private function insert(string $table, array $rows): array
    {
        $ids = [];

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
            $first = (int) DB::getPdo()->lastInsertId();
            array_push($ids, ...range($first, $first + count($chunk) - 1));
        }

        return $ids;
    }
}
