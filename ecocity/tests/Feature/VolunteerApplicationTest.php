<?php

namespace Tests\Feature;

use App\Mail\ApplicationApprovedMail;
use App\Mail\ApplicationRejectedMail;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function form(array $override = []): array
    {
        return [
            'name' => 'Ирина Светлова',
            'email' => 'irina@example.com',
            'phone' => '8 705 555 66 77',
            'format' => 'individual',
            'team_name' => 'Не должно сохраниться',
            'direction_id' => Direction::first()->id,
            'slots' => ['weekend', 'weekday_morning'],
            'comment' => 'Комментарий',
            'consent' => '1',
            ...$override,
        ];
    }

    public function test_guest_submits_application(): void
    {
        $this->post('/volunteer', $this->form())->assertRedirect('/volunteer/thanks');

        $application = VolunteerApplication::where('email', 'irina@example.com')->sole();
        $this->assertSame('+77055556677', $application->phone);
        $this->assertNull($application->team_name);
        $this->assertCount(2, $application->slots);
        $this->get('/volunteer/thanks')->assertSee("Заявка №{$application->id} принята");
        $this->assertSame(1, $this->demoAdmin()->unreadNotifications()->count());
    }

    public function test_invalid_form_keeps_entered_values(): void
    {
        $this->from('/volunteer')->post('/volunteer', $this->form(['name' => 'Ирина', 'format' => 'team', 'team_name' => '', 'consent' => null]))
            ->assertRedirect('/volunteer')->assertSessionHasErrors(['name', 'team_name', 'consent']);

        $this->get('/volunteer')
            ->assertSee('value="irina@example.com"', false)
            ->assertSee('value="team" checked', false)
            ->assertSee('value="weekend" checked', false);
    }

    public function test_existing_user_and_pending_application_are_rejected(): void
    {
        $this->from('/volunteer')->post('/volunteer', $this->form(['email' => 'USER01@ecocity.wsk']))->assertSessionHasErrors('email');
        $this->get('/volunteer')->assertSee('Перейти на страницу входа');

        $this->post('/volunteer', $this->form(['email' => 'aruzhan.musina@example.com']))
            ->assertSessionHasErrors(['email' => __('messages.application_pending')]);
    }

    public function test_rate_limit_and_honeypot(): void
    {
        $before = VolunteerApplication::count();

        $this->post('/volunteer', $this->form(['website' => 'http://spam.example']))->assertRedirect('/volunteer/thanks');
        $this->assertSame($before, VolunteerApplication::count());

        foreach (range(1, 3) as $i) {
            $this->post('/volunteer', $this->form(['email' => "v$i@example.com"]))->assertRedirect('/volunteer/thanks');
        }

        $this->post('/volunteer', $this->form(['email' => 'v4@example.com']))->assertStatus(429)->assertSee('Слишком много запросов');
        $this->assertSame($before + 3, VolunteerApplication::count());
    }

    public function test_approval_creates_user_sends_password_and_requests_team(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('team_name', 'Листопад')->sole();

        $this->actingAs($this->demoAdmin())->post("/applications/{$application->id}/approve")
            ->assertRedirect("/applications/{$application->id}")->assertSessionHas('success');

        $user = User::where('email', $application->email)->sole();
        $this->assertTrue($user->must_change_password);
        $this->assertSame($user->id, $application->fresh()->user_id);
        $this->assertDatabaseHas('team_join_requests', [
            'user_id' => $user->id, 'team_id' => $this->demoTeam('Листопад')->id, 'status' => 'pending',
        ]);
        $this->assertSame(1, $this->demoUser(21)->unreadNotifications()->count());

        Mail::assertSent(ApplicationApprovedMail::class, fn (ApplicationApprovedMail $mail) => $mail->hasTo($application->email)
            && strlen($mail->password) === 12
            && Hash::check($mail->password, $user->password));
    }

    public function test_admin_is_warned_when_team_does_not_exist(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('team_name', 'Новые лица')->sole();

        $this->actingAs($this->demoAdmin())->post("/applications/{$application->id}/approve")
            ->assertSessionHas('warning', 'Команда «Новые лица» не найдена, поэтому заявка на вступление не создана.');
    }

    public function test_reviewed_application_cannot_be_reviewed_again(): void
    {
        Mail::fake();
        $application = VolunteerApplication::pending()->first();
        $this->actingAs($this->demoAdmin())->post("/applications/{$application->id}/approve");
        $users = User::count();

        $this->post("/applications/{$application->id}/approve")
            ->assertSessionHas('error', "Заявка №{$application->id} уже рассмотрена.");
        $this->post("/applications/{$application->id}/reject", ['reason' => 'Достаточно длинная причина'])
            ->assertSessionHas('error', "Заявка №{$application->id} уже рассмотрена.");
        $this->assertSame($users, User::count());
    }

    public function test_approval_is_refused_when_email_is_already_registered(): void
    {
        Mail::fake();
        $application = VolunteerApplication::pending()->first();
        User::factory()->create(['email' => $application->email]);

        $this->actingAs($this->demoAdmin())->post("/applications/{$application->id}/approve")->assertSessionHas('error');

        $this->assertTrue($application->fresh()->isPending());
        Mail::assertNothingSent();
    }

    public function test_rejection_requires_reason_and_sends_mail(): void
    {
        Mail::fake();
        $application = VolunteerApplication::pending()->first();
        $this->actingAs($this->demoAdmin());

        $this->post("/applications/{$application->id}/reject", ['reason' => 'коротко'])->assertSessionHasErrors('reason');
        $this->post("/applications/{$application->id}/reject", ['reason' => 'Не удалось связаться по телефону'])->assertSessionHas('success');

        Mail::assertSent(ApplicationRejectedMail::class, fn ($mail) => $mail->hasTo($application->email));
    }

    public function test_only_admin_opens_applications(): void
    {
        $this->get('/applications')->assertRedirect('/login');
        $this->actingAs($this->demoUser(1))->get('/applications')->assertForbidden();
        $this->post('/applications/3/approve')->assertForbidden();
        $this->actingAs($this->demoAdmin())->get('/applications')->assertOk()->assertSee('Найдено заявок: 3');
    }
}
