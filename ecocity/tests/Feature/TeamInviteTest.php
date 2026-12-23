<?php

namespace Tests\Feature;

use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamInviteTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIVE = '/invite/TESTINVITE0000000000000000000000000000001';

    private const EXPIRED = '/invite/TESTINVITE0000000000000000000000000000002';

    private const MESSAGE = 'Ссылка-приглашение недействительна или срок её действия истёк.';

    /** Сценарий 15. */
    public function test_guest_registers_by_invite_and_joins_team(): void
    {
        $this->get(self::ACTIVE)->assertOk()->assertSee('Чистый берег')->assertSee('Зарегистрироваться');

        $this->post('/register', [
            'name' => 'Новый Участник', 'email' => 'invited@example.com', 'phone' => '87059998877',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(self::ACTIVE);

        $this->get(self::ACTIVE)->assertSee('Вступить в команду');
        $this->post(self::ACTIVE)->assertSessionHas('success');

        $this->assertSame('Чистый берег', User::where('email', 'invited@example.com')->sole()->team()->name);
        $this->assertSame(1, TeamInvite::where('token_hash', hash('sha256', basename(self::ACTIVE)))->sole()->uses_count);
        $this->assertSame(13, $this->demoEvent('Субботник в Центральном парке')->occupiedSeats());
    }

    public function test_unusable_invites_give_the_same_answer(): void
    {
        $this->get(self::EXPIRED)->assertNotFound()->assertSee(self::MESSAGE);
        $this->get('/invite/unknown')->assertNotFound()->assertSee(self::MESSAGE);

        TeamInvite::where('token_hash', hash('sha256', basename(self::ACTIVE)))->update(['uses_count' => 5]);
        $this->get(self::ACTIVE)->assertNotFound()->assertSee(self::MESSAGE);
        $this->actingAs($this->demoUser(27))->post(self::ACTIVE)->assertNotFound()->assertSee(self::MESSAGE);
        $this->assertNull($this->demoUser(27)->team());
    }

    public function test_joining_by_invite_annuls_other_requests(): void
    {
        $this->actingAs($this->demoUser(28))->post(self::ACTIVE)->assertSessionHas('success');

        $this->assertSame(0, $this->demoUser(28)->joinRequests()->pending()->count());
        $this->assertSame(2, $this->demoUser(28)->joinRequests()->where('status', 'annulled')->count());
    }

    public function test_failed_join_does_not_spend_invite(): void
    {
        $this->actingAs($this->demoUser(1))->post(self::ACTIVE)->assertSessionHas('error');

        $this->assertSame(0, (int) TeamInvite::sum('uses_count'));
    }

    public function test_link_is_shown_once_and_can_be_revoked(): void
    {
        config(['ecocity.invite_max_uses' => 2, 'ecocity.invite_ttl_hours' => 1]);
        $team = $this->demoTeam('Зелёный патруль');
        $this->actingAs($this->demoUser(1))->post("/teams/{$team->id}/invites")->assertSessionHas('invite_url');

        $url = session('invite_url');
        $token = basename($url);
        $this->assertGreaterThanOrEqual(40, strlen($token));
        $this->get("/teams/{$team->id}")->assertSee($token);
        $this->get("/teams/{$team->id}")->assertDontSee($token);

        $invite = $team->invites()->sole();
        $this->assertSame(hash('sha256', $token), $invite->token_hash);
        $this->assertSame(2, $invite->max_uses);

        $this->delete("/teams/{$team->id}/invites/{$invite->id}")->assertSessionHas('success');
        $this->get("/invite/$token")->assertNotFound();
    }

    public function test_admin_cannot_use_invites(): void
    {
        $this->actingAs($this->demoAdmin())->get(self::ACTIVE)->assertForbidden();
        $this->post(self::ACTIVE)->assertForbidden();
    }
}
