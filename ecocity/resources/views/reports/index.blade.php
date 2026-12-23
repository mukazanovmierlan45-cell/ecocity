@use('App\Enums\EventStatus')
@use('App\Services\ReportService')
@use('App\Support\LocalTime')
<x-layout title="Отчёты" description="Показатели мероприятий EcoCity по направлениям за период.">
    <x-page-title title="Отчёты" lead="Период считается по дате проведения мероприятия." />
    <div class="container">
        <form class="filters" method="get" action="{{ route('reports.index') }}" aria-label="Период отчёта">
            <x-filter name="from" label="С даты" type="date" :value="$filters['from'] ?? ''" />
            <x-filter name="to" label="По дату" type="date" :value="$filters['to'] ?? ''" />
            <div class="button-row">
                <button class="button" type="submit">Показать</button>
                <a href="{{ route('reports.index') }}">За всё время</a>
            </div>
        </form>

        <section class="section stack" aria-labelledby="directions-title">
            <h2 id="directions-title">По направлениям</h2>
            <x-table class="table--dense" label="Сводка по направлениям">
                <thead>
                    <tr>
                        <th scope="col">Направление</th>
                        @foreach (EventStatus::cases() as $status)
                            <th class="number wrap" scope="col">{{ $status->label() }}</th>
                        @endforeach
                        <th class="number" scope="col">Команд</th><th class="number" scope="col">Участников</th>
                        <th class="number wrap" scope="col">Заполняе&shy;мость, средняя</th><th class="number" scope="col">Присутствие</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($directions as $direction)
                        <tr>
                            <th scope="row">{{ $direction->name }}</th>
                            @foreach (EventStatus::cases() as $status)
                                <td class="number">{{ $direction->statuses[$status->value] ?? 0 }}</td>
                            @endforeach
                            <td class="number">{{ $direction->teams }}</td>
                            <td class="number">{{ $direction->participants }}</td>
                            <td class="number">{{ ReportService::percent($direction->occupancy) }}</td>
                            <td class="number">{{ ReportService::percent($direction->attendance) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <p class="field__hint">Команды и участники уникальные, из подтверждённых регистраций. Черновики и отменённые мероприятия не входят в заполняемость. Присутствие считается среди участников с отметкой на завершённых мероприятиях.</p>
        </section>

        <section class="section stack" aria-labelledby="top-title">
            <h2 id="top-title">Самые активные волонтёры</h2>
            @if ($volunteers->isEmpty())
                <p class="empty">За этот период посещений нет.</p>
            @else
                <x-table label="Топ-10 волонтёров" :wide="false">
                    <thead><tr><th class="number" scope="col">Место</th><th scope="col">Волонтёр</th><th scope="col">Email</th><th class="number" scope="col">Посещено</th></tr></thead>
                    <tbody>
                        @foreach ($volunteers as $volunteer)
                            <tr>
                                <td class="number">{{ $loop->iteration }}</td>
                                <th scope="row">{{ $volunteer->name }}</th>
                                <td>{{ $volunteer->email }}</td>
                                <td class="number">{{ $volunteer->visits }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </section>

        <section class="section stack" aria-labelledby="events-title">
            <h2 id="events-title">По мероприятиям</h2>
            @if ($events->isEmpty())
                <p class="empty">За этот период мероприятий нет.</p>
            @else
                <x-table label="Мероприятия за период">
                    <thead><tr><th scope="col">Мероприятие</th><th scope="col">Начало</th><th scope="col">Статус</th><th class="number" scope="col">Занято мест</th><th scope="col">Отчёт</th></tr></thead>
                    <tbody>
                        @foreach ($events as $event)
                            <tr>
                                <th scope="row">{{ $event->title }}</th>
                                <td><time datetime="{{ $event->starts_at->toAtomString() }}">{{ LocalTime::dateTime($event->starts_at) }}</time></td>
                                <td><x-status :status="$event->status" /></td>
                                <td class="number">{{ $event->occupiedSeats() }} из {{ $event->capacity }}</td>
                                <td><a href="{{ route('reports.event', $event) }}">Открыть<span class="visually-hidden"> отчёт «{{ $event->title }}»</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                {{ $events->links() }}
            @endif
        </section>
    </div>
</x-layout>
