<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_journal_is_for_admin_only(): void
    {
        $this->get('/audit')->assertRedirect('/login');
        $this->actingAs($this->demoUser(1))->get('/audit')->assertForbidden();
        $this->actingAs($this->demoAdmin())->get('/audit')->assertOk();
    }

    public function test_journal_is_filtered(): void
    {
        $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'wrong-pass1']);
        $this->actingAs($this->demoUser(13))->delete('/events/3/registration');
        $this->actingAs($this->demoAdmin());

        $this->get('/audit?user=user13&object=event_registration')->assertSee('Найдено записей: 2')->assertSee('Отмена регистрации командой');
        $this->get('/audit?user=Система&action=login_failed')->assertSee('Найдено записей: 1')->assertSee('127.0.0.1');
        $this->get('/audit?to='.now()->subYear()->format('Y-m-d'))->assertSee('Записей с такими условиями нет');
        $this->get('/audit?action=unknown&from=31.12.2026')->assertOk();
    }

    public function test_secrets_are_not_logged_and_records_are_immutable(): void
    {
        $this->post('/register', [
            'name' => 'Новый Участник', 'email' => 'new@ecocity.wsk', 'phone' => '+77019990011',
            'password' => 'verysecret1', 'password_confirmation' => 'verysecret1',
        ])->assertSessionHasNoErrors();
        app(AuditLogger::class)->log(AuditAction::Export, new: ['password' => 'verysecret1', 'token' => 'verysecret1', 'file' => 'a.csv']);

        $this->assertStringNotContainsString('verysecret1', AuditLog::all()->toJson());

        $this->expectException(LogicException::class);
        AuditLog::first()->update(['ip' => '10.0.0.1']);
    }
}
