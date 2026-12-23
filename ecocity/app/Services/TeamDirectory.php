<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Team;
use App\Models\User;
use App\Support\Text;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Выборки команд для списка и страницы команды.
 */
class TeamDirectory
{
    private const PER_PAGE = 12;

    /** @param  array<string, mixed>  $filters  проверенные значения из TeamListRequest */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? 'name';

        return Team::query()
            ->with('captainMembership.user')
            ->withCount([
                'activeMemberships as members_count',
                'registrations as confirmed_count' => fn ($query) => $query->where('status', RegistrationStatus::Confirmed),
            ])
            ->unless($user->isAdmin() && ($filters['disbanded'] ?? false), fn ($query) => $query->active())
            ->when($filters['q'] ?? null, fn ($query, $text) => $query->where('name', 'like', Text::like(Text::squish($text))))
            ->when($filters['available'] ?? false, fn ($query) => $query->active()->having('members_count', '<', config('ecocity.max_team_size')))
            ->orderBy(str_contains($sort, 'members') ? 'members_count' : 'name', str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** @return array<string, mixed> данные страницы команды с учётом прав зрителя */
    public function details(Team $team, User $viewer): array
    {
        $manages = $viewer->can('manage', $team);
        $seesHistory = $viewer->can('viewHistory', $team);

        return [
            'team' => $team->load('captainMembership.user'),
            'members' => $team->activeMemberships()->with('user')->orderByDesc('is_captain')->orderBy('joined_at')->orderBy('id')->get(),
            'registrations' => $team->registrations()->with('event')->withCount('participants')
                ->unless($seesHistory, fn ($query) => $query->active())
                ->latest('id')->get(),
            'myRequest' => $viewer->joinRequests()->pending()->where('team_id', $team->id)->first(),
            'requests' => $manages ? $team->joinRequests()->pending()->with('user')->oldest()->get() : collect(),
            'invites' => $manages ? $team->invites()->latest('id')->get() : collect(),
            'history' => $seesHistory ? $team->memberships()->with('user')->orderBy('joined_at')->orderBy('id')->get() : collect(),
        ];
    }
}
