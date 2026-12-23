<?php

namespace Tests;

use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Демонстрационные данные загружаются один раз вместе с миграциями,
     * а изменения каждого теста откатываются.
     */
    protected bool $seed = true;

    /** Смена пользователя в одном тесте соответствует входу в новом браузере. */
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        $this->flushSession();

        return parent::actingAs($user, $guard);
    }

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
