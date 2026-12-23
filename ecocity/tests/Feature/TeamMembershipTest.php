<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Models\Event;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TeamMembershipTest extends TestCase
{
    use RefreshDatabase;

    private function requestOf(User $user, Team $team): TeamJoinRequest
    {
        return $user->joinRequests()->where('team_id', $team->id)->latest('id')->firstOrFail();
    }

    private function approve(int $captain, int $user, string $team): TestResponse
    {
        $team = $this->demoTeam($team);
        $request = $this->requestOf($this->demoUser($user), $team);

        return $this->actingAs($this->demoUser($captain))->post("/teams/{$team->id}/requests/{$request->id}/approve");
    }

    public function test_team_name_is_unique_among_active_teams_only(): void
    {
        $this->actingAs($this->demoUser(27));

        $this->post('/teams', ['name' => '  зелёный   ПАТРУЛЬ '])->assertSessionHasErrors(['name' => 'Команда с таким названием уже существует.']);
        $this->post('/teams', ['name' => 'Старая гвардия'])->assertSessionHasNoErrors();

        $team = $this->demoUser(27)->team();
        $this->assertSame('Старая гвардия', $team->name);
        $this->assertTrue($this->demoUser(27)->isCaptainOf($team));
    }

    public function test_user_in_team_cannot_create_or_join_another(): void
    {
        $message = 'Вы уже состоите в команде «Зелёный патруль». Чтобы вступить в другую команду, сначала покиньте текущую.';
        $this->actingAs($this->demoUser(2));

        $this->post('/teams', ['name' => 'Ещё одна'])->assertSessionHas('error', $message);
        $this->post("/teams/{$this->demoTeam('Листопад')->id}/requests")->assertSessionHas('error', $message);
    }

    /** Сценарий 5. */
    public function test_approval_updates_registrations_and_annuls_other_requests(): void
    {
        $this->approve(1, 28, 'Зелёный патруль')->assertSessionHas('success');

        $user = $this->demoUser(28);
        $this->assertSame(6, $this->demoTeam('Зелёный патруль')->activeMemberships()->count());
        $this->assertFalse($user->isCaptain());
        $this->assertSame(13, $this->demoEvent('Субботник в Центральном парке')->occupiedSeats());
        $this->assertSame(8, $this->demoEvent('Чистые улицы Старого города')->occupiedSeats());
        $this->assertSame(JoinRequestStatus::Annulled, $this->requestOf($user, $this->demoTeam('Эко-десант'))->status);
        $this->assertSame(2, $user->unreadNotifications()->count());
        // Снимок завершённого мероприятия не меняется.
        $this->assertSame(12, $this->demoEvent('Весенняя уборка набережной')->occupiedSeats());
    }

    /** Сценарий 6. */
    public function test_approval_is_blocked_by_closed_registration(): void
    {
        $this->approve(21, 27, 'Листопад')->assertSessionHas('error',
            'Изменение состава невозможно: команда зарегистрирована на мероприятие «Высадка деревьев в сквере Победы», регистрация на которое закрыта.');

        $this->assertNull($this->demoUser(27)->team());
        $this->assertTrue($this->requestOf($this->demoUser(27), $this->demoTeam('Листопад'))->isPending());
    }

    /** Сценарий 7. */
    public function test_leaving_is_blocked_by_closed_registration(): void
    {
        $this->actingAs($this->demoUser(22))->post("/teams/{$this->demoTeam('Листопад')->id}/leave")
            ->assertSessionHas('error', fn (string $text) => str_contains($text, 'регистрация на которое закрыта'));

        $this->assertNotNull($this->demoUser(22)->team());
    }

    public function test_expired_registration_period_blocks_roster_even_without_scheduler(): void
    {
        $this->travelTo($this->demoEvent('Субботник в Центральном парке')->registration_ends_at->addMinute());

        $this->actingAs($this->demoUser(2))->post("/teams/{$this->demoTeam('Зелёный патруль')->id}/leave")
            ->assertSessionHas('error', fn (string $text) => str_contains($text, 'Субботник'));
    }

    public function test_approval_over_event_limit_changes_nothing(): void
    {
        Event::where('title', 'Субботник в Центральном парке')->update(['capacity' => 12]);

        $this->approve(1, 28, 'Зелёный патруль')->assertSessionHas('error',
            'Изменение состава невозможно: на мероприятии «Субботник в Центральном парке» не хватает свободных мест (0 из 1).');

        $user = $this->demoUser(28);
        $this->assertNull($user->team());
        $this->assertSame(2, $user->joinRequests()->pending()->count());
        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(12, $this->demoEvent('Субботник в Центральном парке')->occupiedSeats());
    }

    public function test_captain_cannot_leave_team_with_members(): void
    {
        $this->actingAs($this->demoUser(6))->post("/teams/{$this->demoTeam('Чистый берег')->id}/leave")
            ->assertSessionHas('error', 'Капитан не может покинуть команду. Передайте права капитана другому участнику.');
    }

    public function test_last_member_disbands_team(): void
    {
        $team = $this->demoTeam('Одиночка');
        $request = $this->demoUser(27)->joinRequests()->create(['team_id' => $team->id]);

        $this->actingAs($this->demoUser(26))->post("/teams/{$team->id}/leave")->assertSessionHas('success');

        $this->assertTrue($team->fresh()->isDisbanded());
        $this->assertSame(MembershipEndReason::TeamDisbanded, $team->memberships()->sole()->end_reason);
        $this->assertSame(JoinRequestStatus::Annulled, $request->fresh()->status);
        $this->get("/teams/{$team->id}")->assertNotFound();
    }

    public function test_leaving_below_minimum_is_blocked(): void
    {
        config(['ecocity.min_team_size' => 5]);

        $this->actingAs($this->demoUser(2))->post("/teams/{$this->demoTeam('Зелёный патруль')->id}/leave")
            ->assertSessionHas('error', fn (string $text) => str_contains($text, 'не менее 5 участников'));
    }

    public function test_leaving_frees_seats_and_processes_waitlist(): void
    {
        // «Эко-десант» занимает 8 из 12 мест, «Зелёному патрулю» нужно 5.
        Event::where('title', 'Чистые улицы Старого города')->update(['capacity' => 12]);

        $this->actingAs($this->demoUser(14))->post("/teams/{$this->demoTeam('Эко-десант')->id}/leave")->assertSessionHas('success');

        $this->assertSame(12, $this->demoEvent('Чистые улицы Старого города')->occupiedSeats());
        $this->assertSame(0, $this->demoEvent('Чистые улицы Старого города')->waitlist()->count());
        $this->assertDatabaseHas('team_memberships', ['user_id' => $this->demoUser(14)->id, 'end_reason' => 'left']);
    }

    public function test_captain_removes_member_but_not_himself(): void
    {
        $team = $this->demoTeam('Чистый берег');
        $this->actingAs($this->demoUser(6));

        $this->delete("/teams/{$team->id}/members/{$this->demoUser(7)->id}")->assertSessionHas('success');
        $this->assertNull($this->demoUser(7)->team());
        $this->assertSame(1, $this->demoUser(7)->unreadNotifications()->count());

        $this->delete("/teams/{$team->id}/members/{$this->demoUser(6)->id}")->assertSessionHas('error');
        $this->assertNotNull($this->demoUser(6)->team());
    }

    public function test_stranger_cannot_manage_team(): void
    {
        $team = $this->demoTeam('Зелёный патруль');
        $request = $this->requestOf($this->demoUser(28), $team);
        $other = $this->demoTeam('Чистый берег');
        $this->actingAs($this->demoUser(6));

        $this->get("/teams/{$team->id}/edit")->assertForbidden();
        $this->put("/teams/{$team->id}", ['name' => 'Взлом'])->assertForbidden();
        $this->post("/teams/{$team->id}/requests/{$request->id}/approve")->assertForbidden();
        $this->post("/teams/{$team->id}/invites")->assertForbidden();
        $this->delete("/teams/{$team->id}/members/{$this->demoUser(2)->id}")->assertForbidden();
        // Заявка чужой команды через адрес своей.
        $this->post("/teams/{$other->id}/requests/{$request->id}/approve")->assertNotFound();
        // Чужую заявку нельзя отозвать.
        $this->delete("/teams/{$team->id}/requests/{$request->id}")->assertNotFound();
    }

    public function test_captaincy_transfer_requires_password(): void
    {
        $team = $this->demoTeam('Зелёный патруль');
        $this->actingAs($this->demoUser(1));

        $this->post("/teams/{$team->id}/captain", ['user_id' => $this->demoUser(2)->id, 'current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('transfer', 'current_password');
        $this->post("/teams/{$team->id}/captain", ['user_id' => $this->demoUser(6)->id, 'current_password' => 'userpass1'])
            ->assertSessionHas('error');
        $this->post("/teams/{$team->id}/captain", ['user_id' => $this->demoUser(2)->id, 'current_password' => 'userpass1'])
            ->assertSessionHas('success');

        $this->assertTrue($this->demoUser(2)->isCaptainOf($team));
        $this->assertFalse($this->demoUser(1)->isCaptain());
    }

    public function test_reapplying_after_rejection_waits_for_cooldown(): void
    {
        $team = $this->demoTeam('Чистый берег');
        $user = $this->demoUser(29);
        $availableAt = $this->requestOf($user, $team)->decided_at->addHours(24);
        $this->actingAs($user);

        $this->post("/teams/{$team->id}/requests")->assertSessionHas('error',
            'Повторно подать заявку в команду «Чистый берег» можно после '.LocalTime::dateTime($availableAt).'.');

        config(['ecocity.reapply_cooldown_hours' => 1]);
        $this->post("/teams/{$team->id}/requests")->assertSessionHas('success');
        $this->post("/teams/{$team->id}/requests")->assertSessionHas('error');
    }

    public function test_full_team_rejects_requests(): void
    {
        config(['ecocity.max_team_size' => 3]);

        $this->actingAs($this->demoUser(28))->post("/teams/{$this->demoTeam('Листопад')->id}/requests")
            ->assertSessionHas('error', 'В команде «Листопад» достигнуто максимальное количество участников (3).');
        $this->approve(1, 28, 'Зелёный патруль')
            ->assertSessionHas('error', 'В команде «Зелёный патруль» достигнуто максимальное количество участников (3).');
    }

    public function test_team_pages_open_for_each_role(): void
    {
        $team = $this->demoTeam('Зелёный патруль');

        $this->get('/teams')->assertRedirect('/login');
        $this->actingAs($this->demoUser(1))->get('/teams')->assertOk()->assertSee('Найдено команд: 6');
        $this->get("/teams/{$team->id}")->assertOk()->assertSee('Передать права капитана')->assertDontSee('История членства');
        $this->actingAs($this->demoUser(28))->get("/teams/{$team->id}")->assertOk()->assertSee('Отозвать заявку');
        $this->actingAs($this->demoAdmin())->get("/teams/{$team->id}")->assertOk()->assertSee('История членства');
        $this->get('/teams?disbanded=1')->assertSee('Найдено команд: 7');
        $this->get('/teams/new')->assertForbidden();
        $this->post("/teams/{$team->id}/requests")->assertForbidden();
    }
}
