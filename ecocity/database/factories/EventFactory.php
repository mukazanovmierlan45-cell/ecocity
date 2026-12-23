<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\Direction;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(20)->startOfHour();

        return [
            'direction_id' => Direction::query()->value('id') ?? Direction::create([
                'name' => 'Уборка парков и скверов',
                'description' => 'Уборка зелёных зон.',
                'icon' => 'tree',
                'placeholder' => 'event-park.jpg',
            ])->id,
            'title' => 'Мероприятие '.fake()->unique()->numberBetween(1, 9999999),
            'description' => 'Убираем территорию вместе: собираем мусор, сортируем его и приводим в порядок зоны отдыха.',
            'address' => 'г. Астана, Центральный парк',
            'starts_at' => $start,
            'ends_at' => $start->addHours(3),
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => $start->subDays(2),
            'capacity' => 20,
        ];
    }

    public function open(): static
    {
        return $this->state(['status' => EventStatus::Open]);
    }

    public function closed(): static
    {
        return $this->state(['status' => EventStatus::Closed, 'registration_ends_at' => now()->subDay()]);
    }

    /** Мероприятие уже прошло. */
    public function past(int $days = 3): static
    {
        $start = now()->subDays($days)->startOfHour();

        return $this->state([
            'starts_at' => $start,
            'ends_at' => $start->addHours(3),
            'registration_starts_at' => $start->subDays(10),
            'registration_ends_at' => $start->subDay(),
        ]);
    }
}
