<?php

namespace Database\Seeders\Concerns;

use App\Models\User;
use Illuminate\Support\Collection;

trait FindsDemoUsers
{
    /** @var Collection<string, User>|null */
    private ?Collection $demoUsers = null;

    /** user(5) возвращает user05@ecocity.wsk */
    private function user(int $number): User
    {
        return $this->byEmail(sprintf('user%02d@ecocity.wsk', $number));
    }

    private function admin(): User
    {
        return $this->byEmail('admin@ecocity.wsk');
    }

    private function byEmail(string $email): User
    {
        $this->demoUsers ??= User::all()->keyBy('email');

        return $this->demoUsers[$email];
    }
}
