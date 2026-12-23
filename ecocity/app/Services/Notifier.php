<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Support\LocalTime;
use Illuminate\Support\Facades\Notification;

/**
 * Создаёт внутренние уведомления. Тексты лежат в lang/ru/notifications.php.
 */
class Notifier
{
    /**
     * @param  iterable<User>|User  $recipients
     * @param  array<string, mixed>  $replace
     */
    public function send(iterable|User $recipients, string $event, array $replace, ?string $url = null): void
    {
        $recipients = $recipients instanceof User ? [$recipients] : $recipients;

        Notification::send($recipients, new PlatformNotification($event, __("notifications.$event", $replace), $url));
    }

    /** @param  array<string, mixed>  $replace */
    public function sendToAdmins(string $event, array $replace, ?string $url = null): void
    {
        $this->send(User::admins()->get(), $event, $replace, $url);
    }

    public static function teamUrl(int $teamId): string
    {
        return "/teams/$teamId";
    }

    public static function eventUrl(Event $event): string
    {
        return "/events/{$event->id}";
    }

    /** @return array<string, string> */
    public static function eventTimes(Event $event): array
    {
        return ['starts' => LocalTime::dateTime($event->starts_at), 'ends' => LocalTime::time($event->ends_at)];
    }
}
