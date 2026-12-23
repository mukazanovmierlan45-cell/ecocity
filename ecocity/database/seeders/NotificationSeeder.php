<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Team;
use App\Notifications\PlatformNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\FindsDemoUsers;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    use FindsDemoUsers;

    /** У user01 два непрочитанных уведомления и одно прочитанное. */
    public function run(CarbonImmutable $now): void
    {
        $team = Team::activeNamed('Зелёный патруль')->first();
        $event = Event::where('title', 'Субботник в Центральном парке')->first();
        $names = ['team' => $team->name, 'event' => $event->title];

        $this->notify('captain_transferred', ['user' => $this->user(1)->name] + $names, "/teams/{$team->id}", $now->subDays(35), $now->subDays(34));
        $this->notify('registration_confirmed', $names, "/events/{$event->id}", $now->subDays(4));
        $this->notify('join_request_created', ['user' => $this->user(28)->name] + $names, "/teams/{$team->id}", $now->subDay());
    }

    /** @param  array<string, string>  $replace */
    private function notify(string $event, array $replace, string $url, CarbonImmutable $createdAt, ?CarbonImmutable $readAt = null): void
    {
        $this->user(1)->notifications()->forceCreate([
            'id' => (string) Str::uuid(),
            'type' => PlatformNotification::class,
            'data' => ['event' => $event, 'text' => __("notifications.$event", $replace), 'url' => $url],
            'read_at' => $readAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
