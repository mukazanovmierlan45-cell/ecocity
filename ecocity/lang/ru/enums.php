<?php

return [

    'user_role' => [
        'user' => 'Пользователь',
        'admin' => 'Администратор',
    ],

    'event_status' => [
        'draft' => 'Черновик',
        'open' => 'Регистрация открыта',
        'closed' => 'Регистрация закрыта',
        'completed' => 'Завершено',
        'cancelled' => 'Отменено',
    ],

    'registration_status' => [
        'confirmed' => 'Подтверждена',
        'waitlisted' => 'В листе ожидания',
        'cancelled_by_team' => 'Отменена командой',
        'excluded' => 'Исключена администратором',
        'event_cancelled' => 'Отменена в связи с отменой мероприятия',
        'expired' => 'Не подтверждена (лист ожидания истёк)',
    ],

    'join_request_status' => [
        'pending' => 'На рассмотрении',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
        'withdrawn' => 'Отозвана',
        'annulled' => 'Аннулирована',
    ],

    'membership_end_reason' => [
        'left' => 'Вышел сам',
        'removed_by_captain' => 'Исключён капитаном',
        'removed_by_admin' => 'Исключён администратором',
        'blocked' => 'Заблокирован',
        'team_disbanded' => 'Команда расформирована',
    ],

    'application_status' => [
        'pending' => 'На рассмотрении',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
    ],

    'participation_format' => [
        'individual' => 'Индивидуальное участие',
        'team' => 'Участие в составе команды',
    ],

    'time_slot' => [
        'weekday_morning' => 'Будние дни утром',
        'weekday_evening' => 'Будние дни вечером',
        'weekend' => 'Выходные дни',
    ],

];
