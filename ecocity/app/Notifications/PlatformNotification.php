<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Внутреннее уведомление платформы. Записывается в БД синхронно, в той же
 * транзакции, что и изменение данных, поэтому при откате не появляется.
 */
class PlatformNotification extends Notification
{
    /** @param  string  $event  ключ события из lang/ru/notifications.php */
    public function __construct(
        public readonly string $event,
        public readonly string $text,
        public readonly ?string $url = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string|null> */
    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event, 'text' => $this->text, 'url' => $this->url];
    }
}
