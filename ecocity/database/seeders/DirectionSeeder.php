<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public const PARKS = 'Уборка парков и скверов';

    public const WATER = 'Очистка берегов водоёмов';

    public const STREETS = 'Уборка городских улиц';

    public const GREENING = 'Озеленение территорий';

    public function run(): void
    {
        $directions = [
            [self::PARKS, 'Очищаем зелёные зоны от мусора, листвы и сухих веток.', 'tree', 'event-park.jpg'],
            [self::WATER, 'Собираем пластик и бытовой мусор на берегах рек и озёр.', 'water', 'event-river.jpg'],
            [self::STREETS, 'Приводим в порядок дворы, улицы и общественные пространства.', 'broom', 'event-street.jpg'],
            [self::GREENING, 'Высаживаем деревья, кустарники и цветы и ухаживаем за посадками.', 'sprout', 'event-greening.jpg'],
        ];

        foreach ($directions as $position => [$name, $description, $icon, $placeholder]) {
            Direction::create(compact('name', 'description', 'icon', 'placeholder', 'position'));
        }
    }
}
