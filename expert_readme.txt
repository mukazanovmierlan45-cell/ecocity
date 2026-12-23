ECOCITY: УСТАНОВКА И ПРОВЕРКА
=============================

Публичный сайт и платформа волонтёрских мероприятий.
Laravel 12, PHP, MySQL, Blade. Приложение лежит в каталоге ecocity/.


1. ТРЕБОВАНИЯ
-------------

- PHP 8.2 или новее с расширениями pdo_mysql, mbstring, gd (с поддержкой
  JPEG, PNG и WebP), fileinfo, openssl, tokenizer, xml, ctype, json.
- MySQL 8.0.16 или новее: нужны CHECK-ограничения и генерируемые столбцы.
  MariaDB и SQLite не подходят.
- Composer 2 и Git.
- Node.js и сборка фронтенда не нужны: CSS, JS и шрифты уже в ecocity/public.

В php.ini нужны upload_max_filesize не меньше 2M и post_max_size не меньше 8M.
Для больших снимков приложение само поднимает memory_limit до 512M.


2. УСТАНОВКА
------------

2.1. Создайте две базы и пользователя (в консоли MySQL):

    CREATE DATABASE ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER 'ecocity'@'localhost' IDENTIFIED BY 'ваш_пароль';
    GRANT ALL ON ecocity.* TO 'ecocity'@'localhost';
    GRANT ALL ON ecocity_test.* TO 'ecocity'@'localhost';

2.2. Установите приложение:

    cd ecocity
    composer install
    cp .env.example .env
    php artisan key:generate

2.3. Укажите в .env доступ к MySQL: DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD.
     Тестовая база берёт те же доступы, её имя задаёт DB_TEST_DATABASE.

2.4. Создайте таблицы, демонстрационные данные и ссылку на загрузки:

    php artisan migrate:fresh --seed
    php artisan storage:link

2.5. Запустите сайт и откройте http://localhost:8000

    php artisan serve

Дамп db/ecocity.sql — запасной способ получить те же данные. Даты в нём
зафиксированы на день создания, поэтому для проверки сценариев лучше миграции.


3. ФОНОВЫЕ ПРОЦЕССЫ
-------------------

Каждый запускается в своём терминале из каталога ecocity/.

    php artisan schedule:work    планировщик, раз в минуту закрывает регистрацию
    php artisan queue:work       обработчик очереди, отправляет письма об отмене

На сервере вместо schedule:work добавьте строку в cron:

    * * * * * cd /путь/к/ecocity && php artisan schedule:run >> /dev/null 2>&1

Закрыть регистрацию вручную:

    php artisan events:close-registrations

Без планировщика поздние регистрации всё равно отклоняются: период проверяется
при каждом запросе.

Письма пишутся в ecocity/storage/logs/laravel.log (MAIL_MAILER=log). Письма
о рассмотрении заявок уходят сразу, об отмене мероприятия — через очередь.


4. ТЕСТЫ И СТИЛЬ КОДА
---------------------

    php artisan test
    vendor/bin/pint --test

Тесты работают с базой ecocity_test и сами создают в ней таблицы. Основная
база не меняется.

Данные для проверки скорости (2000 пользователей, 300 команд, 200 мероприятий):

    php artisan db:seed --class=LoadTestSeeder

Вернуть демонстрационные данные: php artisan migrate:fresh --seed


5. GIT-ХУКИ
-----------

Один раз после клонирования, из корня репозитория:

    git config core.hooksPath .githooks

- pre-commit: синтаксис PHP, стиль кода (Pint), отладочные вызовы, .env и файлы
  больше 1 МБ. Проверяются только файлы, добавленные в коммит.
- commit-msg: формат сообщения «тип(область): описание».
- pre-push: запуск тестов перед отправкой в develop и main.

Для хуков нужны PHP в PATH и выполненный composer install.


6. УЧЁТНЫЕ ЗАПИСИ
-----------------

Администраторы:

    admin@ecocity.wsk     adminpass
    admin2@ecocity.wsk    adminpass2

Пользователи user01@ecocity.wsk … user30@ecocity.wsk, пароль у всех userpass1:

    user01–user05    «Зелёный патруль», капитан user01
    user06–user12    «Чистый берег», капитан user06
    user13–user20    «Эко-десант», капитан user13
    user21–user23    «Листопад», капитан user21
    user24–user25    «Городские садовники», капитан user24
    user26           «Одиночка», капитан и единственный участник
    user27–user29    без команды
    user30           заблокирован

Приглашения в «Чистый берег»:

    /invite/TESTINVITE0000000000000000000000000000001    действует
    /invite/TESTINVITE0000000000000000000000000000002    просрочено


7. НАСТРОЙКИ
------------

Правила платформы находятся в ecocity/config/ecocity.php: размер команды, срок
и лимит приглашений, пауза перед повторной заявкой, ограничения частоты, срок
правки присутствия, часовой пояс. Если включён кэш конфигурации, после правки
выполните php artisan config:clear.


8. МАРШРУТЫ
-----------

PUT и DELETE отправляются формой методом POST с полем _method. Все такие запросы
защищены CSRF-токеном. «Капитан» означает капитана этой команды.

GET    /                                                        все
GET    /about                                                   все
GET    /applications                                            администратор
GET    /applications/{application}                              администратор
POST   /applications/{application}/approve                      администратор
POST   /applications/{application}/reject                       администратор
GET    /audit                                                   администратор
GET    /events                                                  все
POST   /events                                                  администратор
GET    /events/new                                              администратор
DELETE /events/{event}                                          администратор
GET    /events/{event}                                          все
PUT    /events/{event}                                          администратор
PUT    /events/{event}/attendance                               администратор
GET    /events/{event}/edit                                     администратор
DELETE /events/{event}/registration                             капитан
POST   /events/{event}/registration                             капитан
POST   /events/{event}/registrations/{registration}/exclude     администратор
POST   /events/{event}/status                                   администратор
POST   /events/{event}/waitlist                                 капитан
GET    /invite/{token}                                          все
POST   /invite/{token}                                          вошедший
GET    /login                                                   гость
POST   /login                                                   гость
POST   /logout                                                  вошедший
GET    /notifications                                           вошедший
POST   /notifications/read                                      вошедший
POST   /notifications/{notification}/read                       вошедший
GET    /profile                                                 вошедший
PUT    /profile                                                 вошедший
GET    /profile/edit                                            вошедший
GET    /profile/password                                        вошедший
PUT    /profile/password                                        вошедший
GET    /register                                                гость
POST   /register                                                гость
GET    /reports                                                 администратор
GET    /reports/events/{event}                                  администратор
GET    /reports/events/{event}.csv                              администратор
GET    /robots.txt                                              все
GET    /sitemap.xml                                             все
GET    /teams                                                   вошедший
POST   /teams                                                   вошедший
GET    /teams/new                                               вошедший
GET    /teams/{team}                                            вошедший
PUT    /teams/{team}                                            капитан
POST   /teams/{team}/captain                                    капитан
GET    /teams/{team}/edit                                       капитан
POST   /teams/{team}/invites                                    капитан
DELETE /teams/{team}/invites/{invite}                           капитан
POST   /teams/{team}/leave                                      вошедший
DELETE /teams/{team}/members/{user}                             капитан, администратор
POST   /teams/{team}/requests                                   вошедший
DELETE /teams/{team}/requests/{joinRequest}                     вошедший
POST   /teams/{team}/requests/{joinRequest}/approve             капитан
POST   /teams/{team}/requests/{joinRequest}/reject              капитан
GET    /users                                                   администратор
GET    /users/export.csv                                        администратор
POST   /users/{user}/block                                      администратор
POST   /users/{user}/unblock                                    администратор
GET    /volunteer                                               все
POST   /volunteer                                               гость
GET    /volunteer/thanks                                        гость


9. ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
------------------------

- Даты вводятся и показываются по времени Алматы (Asia/Almaty), пояс один для
  всех пользователей.
- Изображение мероприятия принимается размером до 6000×6000 точек.
- Если администратор переносит мероприятие с открытой регистрацией, оно может
  пересечься с другим мероприятием уже подтверждённой команды. Регистрация
  сохраняется, участники получают уведомление об изменении.
- Лист ожидания обрабатывается, когда освобождаются места. Если уменьшилась
  сама ожидающая команда, её подтвердит следующее освобождение мест.
- Восстановления пароля по почте нет: его не было в задании.
- Интерфейс проверялся в Chromium на ширине 320, 768 и 1280 точек.
