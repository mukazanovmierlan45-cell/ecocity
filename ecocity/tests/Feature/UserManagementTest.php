<?php

namespace Tests\Feature;

use App\Enums\MembershipEndReason;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_opens_users(): void
    {
        $this->get('/users')->assertRedirect('/login');
        $this->actingAs($this->demoUser(1));
        $this->get('/users')->assertForbidden();
        $this->get('/users/export.csv')->assertForbidden();
        $this->post('/users/2/block', ['reason' => 'Достаточно длинная причина'])->assertForbidden();
    }

    /** @param  array<string, string>  $query */
    #[DataProvider('searches')]
    public function test_users_are_searched_and_filtered(array $query, int $total): void
    {
        $this->actingAs($this->demoAdmin())->get('/users?'.http_build_query($query))
            ->assertOk()->assertSee($total ? "Найдено пользователей: $total" : 'Пользователей с такими условиями нет');
    }

    public static function searches(): array
    {
        return [
            'почта' => [['q' => 'user01@'], 1],
            'телефон с восьмёркой' => [['q' => '8 (701) 234-56-37'], 1],
            'телефон с +7' => [['q' => '+7 701 2345637'], 1],
            'спецсимвол ищется буквально' => [['q' => '%'], 0],
            'в команде' => [['team' => 'with'], 26],
            'заблокирован' => [['status' => 'blocked'], 1],
            'неверное значение не применяется' => [['status' => 'x', 'sort' => 'password'], 32],
        ];
    }

    public function test_export_matches_filters_and_opens_in_excel(): void
    {
        $user = $this->demoUser(27);
        $user->update(['name' => '=1+1']);

        $csv = $this->actingAs($this->demoAdmin())->get('/users/export.csv?team=without&sort=-name')
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}Имя;Телефон;Email;Команда;Капитан;Статус;\"Дата регистрации\"\n", $csv);
        $this->assertStringContainsString("'=1+1;", $csv);
        $this->assertStringNotContainsString('user01@ecocity.wsk', $csv);
        $this->assertSame(1 + User::doesntHave('activeMembership')->count(), substr_count($csv, "\n"));
    }

    public function test_blocking_removes_member_and_ends_session(): void
    {
        $member = $this->demoUser(5);
        $this->actingAs($this->demoAdmin());
        $this->post("/users/{$member->id}/block")->assertSessionHasErrorsIn('block', 'reason');
        $this->post("/users/{$member->id}/block", ['reason' => 'Нарушение правил платформы'])->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $member->id, 'is_blocked' => true, 'block_reason' => 'Нарушение правил платформы']);
        $this->assertSame(MembershipEndReason::Blocked, $member->memberships()->latest('id')->first()->end_reason);
        $this->assertSame(11, $this->demoEvent('Субботник в Центральном парке')->occupiedSeats());
        $this->actingAs($member->fresh())->get('/profile')->assertRedirect('/login');

        $this->actingAs($this->demoAdmin())->post("/users/{$member->id}/unblock")->assertSessionHas('success');
        $this->actingAs($member->fresh())->get('/profile')->assertOk();
    }

    public function test_blocking_follows_roster_rules(): void
    {
        $this->actingAs($this->demoAdmin());

        foreach ([$this->demoAdmin(), $this->demoUser(1), $this->demoUser(22)] as $user) {
            $this->post("/users/{$user->id}/block", ['reason' => 'Нарушение правил платформы'])->assertSessionHas('error');
            $this->assertFalse($user->fresh()->is_blocked);
        }
        $this->assertNotNull($this->demoUser(22)->activeMembership);

        $this->post("/users/{$this->demoUser(26)->id}/block", ['reason' => 'Нарушение правил платформы'])->assertSessionHas('success');
        $this->assertTrue($this->demoTeam('Одиночка')->isDisbanded());
    }
}
