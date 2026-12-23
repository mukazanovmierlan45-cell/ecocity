@use('App\Support\LocalTime')
@use('App\Support\Phone')
<x-layout title="Пользователи" description="Список пользователей EcoCity, выгрузка и блокировка.">
    <x-page-title title="Пользователи">
        <div class="button-row"><a class="button" href="{{ route('users.export', $filters) }}">Скачать CSV</a></div>
    </x-page-title>
    <div class="container">
        @if ($errors->getBag('block')->any())
            <p class="field__error" role="alert">{{ $errors->getBag('block')->first() }}</p>
        @endif
        <form class="filters" method="get" action="{{ route('users.index') }}" aria-label="Фильтры пользователей">
            <x-filter name="q" label="Имя, почта или телефон" type="search" :value="$filters['q'] ?? ''" maxlength="255" />
            <x-filter name="team" label="Команда" :options="['' => 'Все', 'with' => 'В команде', 'without' => 'Без команды']" :value="$filters['team'] ?? ''" />
            <x-filter name="status" label="Статус" :options="['' => 'Все', 'active' => 'Активен', 'blocked' => 'Заблокирован']" :value="$filters['status'] ?? ''" />
            <x-filter name="sort" label="Сортировка" :options="['name' => 'По имени, А–Я', '-name' => 'По имени, Я–А', '-created' => 'Сначала новые', 'created' => 'Сначала давние']" :value="$filters['sort'] ?? 'name'" />
            <div class="button-row">
                <button class="button" type="submit">Показать</button>
                <a href="{{ route('users.index') }}">Сбросить</a>
            </div>
        </form>
        @if ($users->isEmpty())
            <p class="empty">Пользователей с такими условиями нет.</p>
        @else
            <x-table label="Пользователи">
                <caption>Найдено пользователей: {{ $users->total() }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Имя</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Команда</th>
                        <th scope="col">Статус</th><th scope="col">Регистрация</th><th scope="col">Действие</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <th scope="row">{{ $user->name }}@if ($user->isAdmin())<br><span class="badge">Администратор</span>@endif</th>
                            <td class="nowrap">{{ Phone::format($user->phone) }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if ($team = $user->team())
                                    <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                                    @if ($user->isCaptain())<span class="badge">Капитан</span>@endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if ($user->is_blocked)
                                    <span class="badge badge--cancelled">Заблокирован</span><br>{{ $user->block_reason }}
                                @else
                                    <span class="badge badge--confirmed">Активен</span>
                                @endif
                            </td>
                            <td><time datetime="{{ $user->created_at->toAtomString() }}">{{ LocalTime::dateTime($user->created_at) }}</time></td>
                            <td>
                                @if ($user->is_blocked)
                                    <form method="post" action="{{ route('users.unblock', $user) }}">
                                        @csrf
                                        <button class="button button--small button--outline" type="submit">Разблокировать<span class="visually-hidden">: {{ $user->name }}</span></button>
                                    </form>
                                @elseif (! $user->isAdmin())
                                    <details>
                                        <summary>Заблокировать<span class="visually-hidden">: {{ $user->name }}</span></summary>
                                        <form class="form" method="post" action="{{ route('users.block', $user) }}">
                                            @csrf
                                            <label for="reason-{{ $user->id }}">Причина блокировки</label>
                                            <input class="field__control" id="reason-{{ $user->id }}" name="reason" type="text" required minlength="10" maxlength="500">
                                            <button class="button button--small button--danger" type="submit">Заблокировать</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            {{ $users->links() }}
        @endif
    </div>
</x-layout>
