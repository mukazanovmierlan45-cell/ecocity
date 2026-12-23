<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Демонстрационные данные по Приложению А. Все даты считаются от одного
     * момента D, чтобы данные были корректны в любой день проверки.
     */
    public function run(): void
    {
        $now = now()->startOfSecond();

        DB::transaction(function () use ($now) {
            $this->call(DirectionSeeder::class);
            $this->callWith(UserSeeder::class, ['now' => $now]);
            $this->callWith(TeamSeeder::class, ['now' => $now]);
            $this->callWith(EventSeeder::class, ['now' => $now]);
            $this->callWith(VolunteerApplicationSeeder::class, ['now' => $now]);
            $this->callWith(NotificationSeeder::class, ['now' => $now]);
        });
    }
}
