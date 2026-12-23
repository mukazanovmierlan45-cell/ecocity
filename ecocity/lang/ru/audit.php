<?php

return [

    // Действие без вошедшего пользователя: планировщик или гость.
    'system' => 'Система',

    'actions' => [
        'login' => 'Вход',
        'login_failed' => 'Неудачная попытка входа',
        'user_registered' => 'Регистрация пользователя',
        'profile_updated' => 'Изменение профиля',
        'password_changed' => 'Смена пароля',
        'user_blocked' => 'Блокировка пользователя',
        'user_unblocked' => 'Разблокировка пользователя',
        'application_approved' => 'Одобрение заявки волонтёра',
        'application_rejected' => 'Отклонение заявки волонтёра',
        'team_created' => 'Создание команды',
        'team_updated' => 'Изменение команды',
        'team_disbanded' => 'Расформирование команды',
        'member_joined' => 'Вступление в команду',
        'member_left' => 'Выход из команды',
        'member_removed' => 'Исключение из команды',
        'captain_transferred' => 'Передача капитанства',
        'join_request_rejected' => 'Отклонение заявки в команду',
        'invite_created' => 'Создание приглашения',
        'invite_revoked' => 'Отзыв приглашения',
        'event_created' => 'Создание мероприятия',
        'event_updated' => 'Изменение мероприятия',
        'event_deleted' => 'Удаление мероприятия',
        'event_status_changed' => 'Смена статуса мероприятия',
        'registration_confirmed' => 'Подтверждение регистрации',
        'registration_waitlisted' => 'Постановка в лист ожидания',
        'registration_cancelled' => 'Отмена регистрации командой',
        'registration_excluded' => 'Исключение команды из мероприятия',
        'registration_expired' => 'Истечение листа ожидания',
        'attendance_saved' => 'Отметка присутствия',
        'export' => 'Выгрузка в CSV',
    ],

    'objects' => [
        'user' => 'Пользователь',
        'team' => 'Команда',
        'team_invite' => 'Приглашение',
        'team_join_request' => 'Заявка в команду',
        'event' => 'Мероприятие',
        'event_registration' => 'Регистрация',
        'volunteer_application' => 'Заявка волонтёра',
    ],

];
