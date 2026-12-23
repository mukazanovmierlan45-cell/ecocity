<?php

namespace App\Services;

use App\Models\User;
use App\Support\LocalTime;
use App\Support\Phone;
use App\Support\Text;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Список пользователей для администратора и его выгрузка.
 */
class UserDirectory
{
    public const HEADINGS = ['Имя', 'Телефон', 'Email', 'Команда', 'Капитан', 'Статус', 'Дата регистрации'];

    private const PER_PAGE = 15;

    private const SORTS = [
        'name' => ['name', 'asc'],
        '-name' => ['name', 'desc'],
        'created' => ['created_at', 'asc'],
        '-created' => ['created_at', 'desc'],
    ];

    /** @param  array<string, mixed>  $filters  проверенные значения из UserListRequest */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Строки выгрузки читаются порциями, поэтому память не зависит от их числа.
     *
     * @param  array<string, mixed>  $filters
     * @return LazyCollection<int, list<string>>
     */
    public function rows(array $filters): LazyCollection
    {
        return $this->query($filters)->lazy()->map(fn (User $user) => [
            $user->name,
            Phone::format($user->phone),
            $user->email,
            $user->team()?->name ?? '',
            $user->isCaptain() ? 'Да' : 'Нет',
            $user->is_blocked ? 'Заблокирован' : 'Активен',
            LocalTime::dateTime($user->created_at),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<User>
     */
    private function query(array $filters): Builder
    {
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'name'];

        return User::query()
            ->with('activeMembership.team')
            ->when($filters['q'] ?? null, fn (Builder $query, string $text) => $query->where($this->matches($text)))
            ->when($filters['team'] ?? null, fn (Builder $query, string $team) => $team === 'with'
                ? $query->has('activeMembership')
                : $query->doesntHave('activeMembership'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_blocked', $status === 'blocked'))
            ->orderBy($column, $direction)
            ->orderBy('id');
    }

    private function matches(string $text): callable
    {
        return function (Builder $query) use ($text) {
            $query->where('name', 'like', Text::like(Text::squish($text)))
                ->orWhere('email', 'like', Text::like(trim($text)));

            if ($digits = Phone::searchDigits($text)) {
                $query->orWhere('phone', 'like', Text::like($digits));
            }
        };
    }
}
