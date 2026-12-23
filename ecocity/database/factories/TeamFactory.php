<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Team> */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Команда '.fake()->unique()->numberBetween(1, 9999999),
            'description' => 'Команда для проверки.',
        ];
    }

    /** Создаёт участников; первый становится капитаном. */
    public function withMembers(int $count): static
    {
        return $this->afterCreating(function (Team $team) use ($count) {
            foreach (User::factory($count)->create() as $index => $user) {
                $team->memberships()->create([
                    'user_id' => $user->id,
                    'is_captain' => $index === 0,
                    'joined_at' => now()->subDays(30),
                ]);
            }
        });
    }
}
