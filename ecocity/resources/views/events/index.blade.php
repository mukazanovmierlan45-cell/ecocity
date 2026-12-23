@php
    $page = $events->currentPage();
    $canonical = route('events.index', $page > 1 ? ['page' => $page] : []);
@endphp
<x-layout :title="'Экологические мероприятия'.($page > 1 ? ', страница '.$page : '')" description="Уборка парков, улиц и берегов водоёмов, озеленение: расписание мероприятий EcoCity, свободные места и условия участия." :canonical="$canonical" public>
    <x-page-title title="Экологические мероприятия" lead="Мы регулярно проводим уборки и акции по озеленению в разных районах города. Выберите мероприятие и приходите командой.">
        @can('create', App\Models\Event::class)
            <div class="button-row"><a class="button" href="{{ route('events.create') }}">Создать мероприятие</a></div>
        @endcan
    </x-page-title>

    <div class="container">
        <form class="filters" method="get" action="{{ route('events.index') }}" aria-label="Фильтры мероприятий">
            <x-filter name="q" label="Название или адрес" type="search" :value="$filters['q'] ?? ''" maxlength="150" />
            <x-filter name="direction" label="Направление" :options="['' => 'Все направления'] + $directions->all()" :value="$filters['direction'] ?? ''" />
            <x-filter name="status" label="Статус" :options="['' => 'Любой статус'] + collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" :value="$filters['status'] ?? ''" />
            <x-filter name="from" label="Проведение с" type="date" :value="$filters['from'] ?? ''" />
            <x-filter name="to" label="Проведение по" type="date" :value="$filters['to'] ?? ''" />
            <x-filter name="sort" label="Сортировка" :options="['date' => 'По дате проведения', 'seats_desc' => 'Больше свободных мест', 'seats_asc' => 'Меньше свободных мест']" :value="$filters['sort'] ?? 'date'" />
            <label class="choice">
                <input type="checkbox" name="available" value="1" @checked($filters['available'] ?? false)>
                <span>Только со свободными местами</span>
            </label>
            <div class="button-row">
                <button class="button" type="submit">Показать</button>
                <a href="{{ route('events.index') }}">Сбросить</a>
            </div>
        </form>

        <h2>Найдено мероприятий: {{ $events->total() }}</h2>
        @if ($events->isEmpty())
            <p class="empty">По вашему запросу ничего не нашлось. Измените условия или <a href="{{ route('events.index') }}">сбросьте фильтры</a>.</p>
        @else
            <div class="cards">
                @foreach ($events as $event)
                    <x-event-card :event="$event" heading="h3" :registration="$event->relationLoaded('registrations') ? $event->registrations->last() : null" />
                @endforeach
            </div>
            {{ $events->links() }}
        @endif
    </div>
</x-layout>
