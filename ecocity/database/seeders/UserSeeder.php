<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    private const NAMES = [
        'Айгерим Садыкова', 'Данияр Ахметов', 'Мария Кузнецова', 'Тимур Жумабаев', 'Алина Ким',
        'Ерлан Оспанов', 'Ольга Петрова', 'Нурлан Сериков', 'Динара Абдуллина', 'Игорь Волков',
        'Асель Нургалиева', 'Павел Соколов', 'Бауыржан Касымов', 'Елена Морозова', 'Арман Тулегенов',
        'Жанна Бекова', 'Сергей Новиков', 'Камила Исаева', 'Руслан Каримов', 'Анна Лебедева',
        'Мадина Смагулова', 'Виктор Орлов', 'Гульнара Омарова', 'Азамат Есимов', 'Наталья Попова',
        'Кирилл Зайцев', 'Сауле Байжанова', 'Олег Макаров', 'Томирис Алиева', 'Денис Фёдоров',
    ];

    public function run(CarbonImmutable $now): void
    {
        $this->admin('Администратор EcoCity', 'admin@ecocity.wsk', '+77172551234', 'adminpass', $now);
        $this->admin('Второй администратор', 'admin2@ecocity.wsk', '+77172551235', 'adminpass2', $now);

        // Один хеш на всех: пароль общий, а bcrypt на 30 записей заметно замедляет сидер.
        $password = Hash::make('userpass1');

        foreach (self::NAMES as $index => $name) {
            $number = $index + 1;

            $user = new User([
                'name' => $name,
                'email' => sprintf('user%02d@ecocity.wsk', $number),
                'phone' => sprintf('+7701%07d', 2345600 + $number * 37),
                'password' => $password,
            ]);

            // user29 создан из одобренной заявки волонтёра, остальные раньше.
            $user->created_at = $number === 29 ? $now->subDays(5) : $now->subDays(90)->addHours($number * 7);

            if ($number === 30) {
                $user->is_blocked = true;
                $user->blocked_at = $now->subDays(3);
                $user->block_reason = 'Нарушение правил сообщества';
            }

            $user->save();
        }
    }

    private function admin(string $name, string $email, string $phone, string $password, CarbonImmutable $now): void
    {
        $admin = new User(compact('name', 'email', 'phone', 'password'));
        $admin->role = UserRole::Admin;
        $admin->created_at = $now->subDays(100);
        $admin->save();
    }
}
