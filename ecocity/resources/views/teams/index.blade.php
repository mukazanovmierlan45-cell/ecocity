<x-layout title="Команды" description="Команды волонтёров EcoCity: найдите свою или создайте новую.">
    <x-page-title title="Команды" lead="Участвовать в мероприятиях можно только в составе команды.">
        @if (! auth()->user()->isAdmin() && ! auth()->user()->team())
            <div class="button-row"><a class="button" href="{{ route('teams.create') }}">Создать команду</a></div>
        @endif
    </x-page-title>
    <div class="container">
        <form class="filters" method="get" action="{{ route('teams.index') }}" aria-label="Фильтры команд">
            <x-filter name="q" label="Название" type="search" :value="$filters['q'] ?? ''" maxlength="50" />
            <x-filter name="sort" label="Сортировка" :options="['name' => 'По названию, А–Я', '-name' => 'По названию, Я–А', '-members' => 'Сначала большие', 'members' => 'Сначала маленькие']" :value="$filters['sort'] ?? 'name'" />
            <label class="choice">
                <input type="checkbox" name="available" value="1" @checked($filters['available'] ?? false)>
                <span>Есть свободные места</span>
            </label>
            @if (auth()->user()->isAdmin())
                <label class="choice">
                    <input type="checkbox" name="disbanded" value="1" @checked($filters['disbanded'] ?? false)>
                    <span>Показать расформированные</span>
                </label>
            @endif
            <div class="button-row">
                <button class="button" type="submit">Показать</button>
                <a href="{{ route('teams.index') }}">Сбросить</a>
            </div>
        </form>

        <h2>Найдено команд: {{ $teams->total() }}</h2>
        @if ($teams->isEmpty())
            <p class="empty">Команд с такими условиями нет.</p>
        @else
            <div class="cards">
                @foreach ($teams as $team)
                    <article class="card">
                        <div class="card__body">
                            <h3><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></h3>
                            @if ($team->isDisbanded())
                                <p><span class="badge badge--cancelled">Расформирована</span></p>
                            @endif
                            <ul class="facts">
                                <li>Капитан: {{ $team->captain()?->name ?? 'нет' }}</li>
                                <li>Участников: {{ $team->members_count }} из {{ config('ecocity.max_team_size') }}</li>
                                <li>Мероприятий с подтверждённой регистрацией: {{ $team->confirmed_count }}</li>
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $teams->links() }}
        @endif
    </div>
</x-layout>
