<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user, int $count = 1): void
    {
        foreach (range(1, $count) as $number) {
            app(Notifier::class)->send($user, 'member_removed', ['team' => "Команда $number"], '/teams');
        }
    }

    public function test_user_reads_one_and_all_notifications(): void
    {
        $user = $this->demoUser(5);
        $this->notify($user, 22);
        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Непрочитанных: 22')->assertSee('page=2');
        $this->get('/')->assertSee('badge--count', false);

        $this->post('/notifications/'.$user->notifications()->first()->id.'/read')->assertRedirect();
        $this->assertSame(21, $user->unreadNotifications()->count());
        $this->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_foreign_notification_is_not_found(): void
    {
        $this->notify($owner = $this->demoUser(5));

        $this->actingAs($this->demoUser(6))->post('/notifications/'.$owner->notifications()->first()->id.'/read')->assertNotFound();
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->get('/notifications')->assertDontSee('Команда 1');
    }

    public function test_notification_disappears_with_rolled_back_transaction(): void
    {
        $user = $this->demoUser(5);

        try {
            DB::transaction(function () use ($user) {
                $this->notify($user);
                throw new RuntimeException;
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, $user->notifications()->count());
    }
}
