<?php

namespace Tests;

use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Пользователь демонстрационных данных: demoUser(5) — user05@ecocity.wsk. */
    protected function demoUser(int $number): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $number))->firstOrFail();
    }

    protected function demoAdmin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    protected function demoTeam(string $name): Team
    {
        return Team::where('name', $name)->firstOrFail();
    }

    protected function demoEvent(string $title): Event
    {
        return Event::where('title', $title)->firstOrFail();
    }
}
