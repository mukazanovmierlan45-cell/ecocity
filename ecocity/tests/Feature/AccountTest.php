<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function form(array $override = []): array
    {
        return [
            'name' => 'Айгерим Садыкова',
            'email' => 'new@example.com',
            'phone' => '+7 (701) 123-45-67',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            ...$override,
        ];
    }

    public function test_registration_with_existing_email_in_other_case_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', $this->form(['email' => '  TAKEN@Example.com ']))
            ->assertSessionHasErrors(['email' => 'Пользователь с таким адресом электронной почты уже зарегистрирован.']);

        $this->assertSame(1, User::where('email', 'taken@example.com')->count());
        $this->assertGuest();
    }

    #[DataProvider('phoneFormats')]
    public function test_phone_is_stored_normalized(string $phone): void
    {
        $this->post('/register', $this->form(['phone' => $phone]))->assertRedirect('/teams');

        $this->assertSame('+77011234567', User::where('email', 'new@example.com')->sole()->phone);
        $this->assertAuthenticated();
    }

    public static function phoneFormats(): array
    {
        return [['+7 (701) 123-45-67'], ['87011234567'], ['7 701 123 45 67'], ['+77011234567']];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_registration_is_rejected(string $field, string $value): void
    {
        $this->post('/register', $this->form([$field => $value]))->assertSessionHasErrors($field);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public static function invalidFields(): array
    {
        return [
            'короткий номер' => ['phone', '8701123456'],
            'буквы в номере' => ['phone', '8701123456a'],
            'пароль без цифры' => ['password', 'onlyletters'],
            'пароль без буквы' => ['password', '1234567890'],
            'цифры в имени' => ['name', 'Иван 123'],
        ];
    }

    public function test_login_is_locked_after_configured_number_of_attempts(): void
    {
        config(['ecocity.login_max_attempts' => 3]);
        $user = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => 'Неверный адрес электронной почты или пароль.']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'userpass1'])->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Слишком много попыток входа. Повторите через ', session('errors')->first('email'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'userpass1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_blocked_user_cannot_log_in_and_is_logged_out(): void
    {
        $user = User::factory()->create(['is_blocked' => true]);
        $message = 'Ваша учётная запись заблокирована. Обратитесь к администратору.';

        $this->post('/login', ['email' => $user->email, 'password' => 'userpass1'])
            ->assertSessionHasErrors(['email' => $message]);

        $this->actingAs($user)->get('/profile')->assertRedirect('/login')->assertSessionHas('error', $message);
        $this->assertGuest();
    }

    public function test_guest_returns_to_requested_page_after_login(): void
    {
        $user = User::factory()->create();

        $this->get('/profile/edit')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'userpass1'])->assertRedirect('/profile/edit');
    }

    public function test_temporary_password_must_be_changed(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/')->assertRedirect('/profile/password');
        $this->put('/profile/password', [
            'current_password' => 'userpass1',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/profile');

        $this->get('/')->assertOk();
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_session_opened_with_old_password_is_closed(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'userpass1']);
        $this->get('/profile')->assertOk();

        // Пароль сменили в другом браузере.
        User::find($user->id)->update(['password' => 'changed123']);
        auth()->forgetGuards();

        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_profile_keeps_own_email_and_phone(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profile', ['name' => 'Новое Имя', 'email' => $user->email, 'phone' => $user->phone])
            ->assertRedirect('/profile')->assertSessionHasNoErrors();

        $this->assertSame('Новое Имя', $user->fresh()->name);
    }

    public function test_logout_by_get_is_not_allowed(): void
    {
        $this->get('/logout')->assertStatus(405);
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_audit_log_has_no_passwords(): void
    {
        $this->post('/register', $this->form());

        $this->assertStringNotContainsString('secret123', AuditLog::all()->toJson());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user_registered']);
    }
}
