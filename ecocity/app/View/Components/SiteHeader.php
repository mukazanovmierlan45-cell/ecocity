<?php

namespace App\View\Components;

use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

/**
 * Шапка сайта: навигация зависит от роли, текущий раздел отмечается на сервере.
 */
class SiteHeader extends Component
{
    /** @param  bool  $static  страница ошибки 500: к базе данных обращаться нельзя */
    public function __construct(private readonly Request $request, private readonly bool $static = false) {}

    public function render(): View
    {
        $user = $this->static ? null : $this->request->user();

        return view('components.site-header', [
            'user' => $user,
            'mainLinks' => $this->links($this->mainItems($user)),
            'accountLinks' => $this->links($this->accountItems($user)),
        ]);
    }

    /** @return list<array{0: string, 1: string, 2: bool, 3?: mixed, 4?: int}> */
    private function mainItems(?User $user): array
    {
        $team = $user?->team();
        $viewingOwnTeam = $team && $this->isTeamPage($team->id);

        $items = [
            ['Главная', 'home', $this->request->routeIs('home')],
            ['О компании', 'about', $this->request->routeIs('about')],
            ['Мероприятия', 'events.index', $this->request->routeIs('events.*')],
        ];

        if (! $user) {
            return [...$items, ['Как стать волонтёром', 'volunteer', $this->request->routeIs('volunteer*')]];
        }

        $items[] = ['Команды', 'teams.index', $this->request->routeIs('teams.*') && ! $viewingOwnTeam];

        if ($team) {
            $items[] = ['Моя команда', 'teams.show', $viewingOwnTeam, $team];
        }

        if ($user->isAdmin()) {
            array_push(
                $items,
                ['Пользователи', 'users.index', $this->request->routeIs('users.*')],
                ['Заявки волонтёров', 'applications.index', $this->request->routeIs('applications.*'), null, VolunteerApplication::pending()->count()],
                ['Отчёты', 'reports.index', $this->request->routeIs('reports.*')],
                ['Журнал', 'audit.index', $this->request->routeIs('audit.*')],
            );
        }

        return $items;
    }

    /** @return list<array{0: string, 1: string, 2: bool, 3?: mixed, 4?: int}> */
    private function accountItems(?User $user): array
    {
        if (! $user) {
            return [
                ['Вход', 'login', $this->request->routeIs('login')],
                ['Регистрация', 'register', $this->request->routeIs('register')],
            ];
        }

        return [
            ['Уведомления', 'notifications.index', $this->request->routeIs('notifications.*'), null, $user->unreadNotifications()->count()],
            ['Профиль', 'profile.show', $this->request->routeIs('profile.*')],
        ];
    }

    /**
     * Разделы, маршруты которых ещё не реализованы, в меню не попадают.
     *
     * @return list<array{label: string, url: string, current: bool, count: int}>
     */
    private function links(array $items): array
    {
        $items = array_filter($items, fn (array $item) => Route::has($item[1]));

        return array_values(array_map(fn (array $item) => [
            'label' => $item[0],
            'url' => route($item[1], $item[3] ?? []),
            'current' => $item[2],
            'count' => $item[4] ?? 0,
        ], $items));
    }

    private function isTeamPage(int $teamId): bool
    {
        $team = $this->request->route('team');

        return $this->request->routeIs('teams.*') && $team && (int) ($team->id ?? $team) === $teamId;
    }
}
