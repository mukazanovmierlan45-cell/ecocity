<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function teamOf(int $members): Team
    {
        return Team::factory()->withMembers($members)->create();
    }

    private function captain(Team $team): User
    {
        return User::findOrFail($team->activeMemberships()->where('is_captain', true)->value('user_id'));
    }

    private function statusOf(Event $event, Team $team): ?string
    {
        return $event->registrations()->where('team_id', $team->id)->latest('id')->first()?->status->value;
    }

    public function test_seats_are_counted_by_people(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 20]);

        foreach ([5, 7, 8] as $size) {
            $this->actingAs($this->captain($this->teamOf($size)))->post("/events/{$event->id}/registration")->assertSessionHas('success');
        }

        $this->assertSame(20, $event->occupiedSeats());
        $this->assertSame(0, $event->freeSeats());
    }

    public function test_registration_without_enough_seats_is_not_confirmed(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 6]);
        $this->actingAs($this->captain($this->teamOf(4)))->post("/events/{$event->id}/registration");
        $late = $this->teamOf(3);
        $this->actingAs($this->captain($late));

        $this->get("/events/{$event->id}")->assertSee('Встать в лист ожидания');
        $this->post("/events/{$event->id}/registration")->assertSessionHas('error',
            'Недостаточно свободных мест: требуется 3, доступно 2. Вы можете встать в лист ожидания.');
        $this->assertNull($this->statusOf($event, $late));

        $this->post("/events/{$event->id}/waitlist")->assertSessionHas('success');
        $this->assertSame('waitlisted', $this->statusOf($event, $late));
        $this->assertSame(4, $event->occupiedSeats());
        $this->get("/events/{$event->id}")->assertSee('Место в очереди: 1');
    }

    /** Сценарий 3. */
    public function test_overlapping_events_are_rejected(): void
    {
        $river = $this->demoEvent('Очистка берега реки Есиль');

        $this->actingAs($this->demoUser(1))->post("/events/{$river->id}/registration")->assertSessionHas('error',
            'Команда «Зелёный патруль» уже зарегистрирована на мероприятие «Субботник в Центральном парке», время проведения которого пересекается с выбранным.');
    }

    /** Сценарии 8 и 20. */
    public function test_small_team_is_rejected(): void
    {
        $park = $this->demoEvent('Субботник в Центральном парке');
        $this->actingAs($this->demoUser(26))->post("/events/{$park->id}/registration")
            ->assertSessionHas('error', 'Для регистрации на мероприятие в команде должно быть не менее 2 участников.');

        config(['ecocity.min_team_size' => 4]);
        $this->actingAs($this->demoUser(21))->post("/events/{$this->demoEvent('Очистка берега реки Есиль')->id}/registration")
            ->assertSessionHas('error', 'Для регистрации на мероприятие в команде должно быть не менее 4 участников.');
    }

    public function test_registration_is_possible_only_within_period(): void
    {
        $forest = $this->demoEvent('Уборка лесопарка');
        $this->actingAs($this->demoUser(1));

        $message = 'Регистрация на мероприятие «Уборка лесопарка» начнётся '.LocalTime::dateTime($forest->registration_starts_at).'.';
        $this->post("/events/{$forest->id}/registration")->assertSessionHas('error', $message);
        $this->get("/events/{$forest->id}")->assertSee('Регистрация начнётся '.LocalTime::dateTime($forest->registration_starts_at));

        $this->travelTo($forest->registration_ends_at->addSecond());
        $this->post("/events/{$forest->id}/registration")
            ->assertSessionHas('error', 'Регистрация на мероприятие «Уборка лесопарка» закрыта.');
        $this->assertSame(EventStatus::Open, $forest->fresh()->status);
    }

    /** Сценарий 4. */
    public function test_cancellation_promotes_waiting_team_and_notifies_members(): void
    {
        $event = $this->demoEvent('Чистые улицы Старого города');

        $this->actingAs($this->demoUser(13))->delete("/events/{$event->id}/registration")->assertSessionHas('success');

        $this->assertSame('confirmed', $this->statusOf($event, $this->demoTeam('Зелёный патруль')));
        $this->assertSame(5, $event->occupiedSeats());
        $this->assertSame(1, $this->demoUser(5)->unreadNotifications()->count());
        $this->assertSame(3, $this->demoUser(1)->unreadNotifications()->count());
    }

    public function test_waitlist_skips_teams_that_do_not_fit_and_keeps_order(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        [$big, $first, $second, $third] = [$this->teamOf(6), $this->teamOf(9), $this->teamOf(3), $this->teamOf(4)];
        $holder = $this->teamOf(4);

        foreach ([$big, $holder] as $team) {
            $this->actingAs($this->captain($team))->post("/events/{$event->id}/registration")->assertSessionHas('success');
        }
        foreach ([$first, $second, $third] as $team) {
            $this->travel(1)->seconds();
            $this->actingAs($this->captain($team))->post("/events/{$event->id}/waitlist")->assertSessionHas('success');
        }

        // Освобождается 6 мест: 9 не помещается, 3 помещается, для 4 остаётся только 3.
        $this->actingAs($this->captain($big))->delete("/events/{$event->id}/registration");

        $this->assertSame('waitlisted', $this->statusOf($event, $first));
        $this->assertSame('confirmed', $this->statusOf($event, $second));
        $this->assertSame('waitlisted', $this->statusOf($event, $third));
        $this->assertSame([$first->id, $third->id], $event->waitlist()->pluck('team_id')->all());

        // После отмены команда может зарегистрироваться повторно.
        $this->actingAs($this->captain($big))->post("/events/{$event->id}/waitlist")->assertSessionHas('success');
        $this->post("/events/{$event->id}/waitlist")->assertSessionHas('error', "Команда «{$big->name}» уже зарегистрирована на это мероприятие.");
    }

    public function test_only_captain_registers_and_only_before_closing(): void
    {
        $event = $this->demoEvent('Субботник в Центральном парке');
        $this->actingAs($this->demoUser(2))->delete("/events/{$event->id}/registration")->assertForbidden();
        $this->actingAs($this->demoAdmin())->post("/events/{$event->id}/registration")->assertForbidden();

        $closed = $this->demoEvent('Высадка деревьев в сквере Победы');
        $this->actingAs($this->demoUser(21))->delete("/events/{$closed->id}/registration")
            ->assertSessionHas('error', 'Регистрация на мероприятие «Высадка деревьев в сквере Победы» закрыта.');
    }

    public function test_admin_excludes_team_and_unblocks_its_roster(): void
    {
        $event = $this->demoEvent('Высадка деревьев в сквере Победы');
        $team = $this->demoTeam('Листопад');
        $registration = $event->registrations()->where('team_id', $team->id)->sole();
        $url = "/events/{$event->id}/registrations/{$registration->id}/exclude";

        $this->actingAs($this->demoUser(1))->post($url, ['reason' => 'Достаточно длинная причина'])->assertForbidden();
        $this->actingAs($this->demoAdmin());
        $this->post($url)->assertSessionHasErrorsIn('exclude', 'reason');
        $this->post("/events/1/registrations/{$registration->id}/exclude", ['reason' => 'Достаточно длинная причина'])->assertNotFound();
        $this->post($url, ['reason' => 'Команда не вышла на связь'])->assertSessionHas('success');

        $this->assertSame('excluded', $this->statusOf($event, $team));
        $this->assertSame(1, $this->demoUser(22)->unreadNotifications()->count());
        $this->actingAs($this->demoUser(22))->post("/teams/{$team->id}/leave")->assertSessionHas('success');
    }

    public function test_event_page_opens_for_every_role(): void
    {
        foreach (Event::all() as $event) {
            foreach ([$this->demoUser(1), $this->demoUser(14), $this->demoUser(27), $this->demoAdmin()] as $user) {
                $expected = $event->isDraft() && ! $user->isAdmin() ? 404 : 200;
                $this->actingAs($user)->get("/events/{$event->id}")->assertStatus($expected);
            }
        }
    }
}
