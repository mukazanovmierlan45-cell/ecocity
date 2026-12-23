<?php

namespace Database\Seeders;

use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\FindsDemoUsers;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    use FindsDemoUsers;

    private CarbonImmutable $now;

    public function run(CarbonImmutable $now): void
    {
        $this->now = $now;

        $this->team('Зелёный патруль', 'Следим за парками района и каждые две недели выходим на уборку.', 1, 5, 40);
        $this->team('Чистый берег', 'Любим реку Есиль и убираем её берега от пластика.', 6, 12, 45);
        $this->team('Эко-десант', 'Берёмся за самые запущенные места города.', 13, 20, 50);
        $this->team('Листопад', 'Небольшая команда друзей и соседей.', 21, 23, 35);
        $this->team('Городские садовники', 'Сажаем деревья и ухаживаем за клумбами.', 24, 25, 35);
        $this->team('Одиночка', 'Команда только создана, ждём участников.', 26, 26, 20);

        // user05 присоединился к «Зелёному патрулю» позже остальных.
        $this->user(5)->memberships()->first()->update(['joined_at' => $now->subDays(10)]);

        $this->disbandedTeam();
        $this->joinRequests();
        $this->invites();
    }

    /** Первый участник диапазона становится капитаном. */
    private function team(string $name, string $description, int $first, int $last, int $daysAgo): void
    {
        $joinedAt = $this->now->subDays($daysAgo);

        $team = new Team(compact('name', 'description'));
        $team->created_at = $joinedAt;
        $team->save();

        foreach (range($first, $last) as $number) {
            $team->memberships()->create([
                'user_id' => $this->user($number)->id,
                'is_captain' => $number === $first,
                'joined_at' => $joinedAt,
            ]);
        }
    }

    private function disbandedTeam(): void
    {
        $team = new Team([
            'name' => 'Старая гвардия',
            'description' => 'Одна из первых команд EcoCity.',
        ]);
        $team->created_at = $this->now->subDays(80);
        $team->disbanded_at = $this->now->subDays(30);
        $team->save();

        $team->memberships()->create([
            'user_id' => $this->user(27)->id,
            'is_captain' => true,
            'joined_at' => $this->now->subDays(80),
            'left_at' => $this->now->subDays(30),
            'end_reason' => MembershipEndReason::TeamDisbanded,
        ]);
    }

    private function joinRequests(): void
    {
        $this->joinRequest(27, 'Листопад');
        $this->joinRequest(28, 'Зелёный патруль');
        $this->joinRequest(28, 'Эко-десант');

        $rejected = $this->joinRequest(29, 'Чистый берег');
        $rejected->status = JoinRequestStatus::Rejected;
        $rejected->decided_by = $this->user(6)->id;
        $rejected->decided_at = $this->now->subHours(2);
        $rejected->comment = 'Пока набираем участников только из нашего района.';
        $rejected->save();
    }

    private function joinRequest(int $user, string $team): TeamJoinRequest
    {
        $request = new TeamJoinRequest([
            'user_id' => $this->user($user)->id,
            'team_id' => Team::activeNamed($team)->value('id'),
        ]);
        $request->created_at = $this->now->subDay();
        $request->save();

        return $request;
    }

    private function invites(): void
    {
        $team = Team::activeNamed('Чистый берег')->first();

        // Открытые токены нужны только для проверки, в БД попадает хеш.
        $this->invite($team, 'TESTINVITE0000000000000000000000000000001', $this->now);
        $this->invite($team, 'TESTINVITE0000000000000000000000000000002', $this->now->subDays(10));
    }

    private function invite(Team $team, string $token, CarbonImmutable $createdAt): void
    {
        $invite = new TeamInvite([
            'team_id' => $team->id,
            'created_by' => $this->user(6)->id,
            'token_hash' => TeamInvite::hashToken($token),
            'expires_at' => $createdAt->addHours(config('ecocity.invite_ttl_hours')),
            'max_uses' => config('ecocity.invite_max_uses'),
        ]);
        $invite->created_at = $createdAt;
        $invite->save();
    }
}
