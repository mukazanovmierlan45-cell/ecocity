@use('App\Support\LocalTime')
<x-layout title="Заявки волонтёров" description="Рассмотрение предварительных заявок волонтёров.">
    <x-page-title title="Заявки волонтёров" />
    <div class="container">
        <form class="filters" method="get" action="{{ route('applications.index') }}" aria-label="Фильтры заявок">
            <x-filter name="q" label="Имя или почта" type="search" :value="$filters['q'] ?? ''" maxlength="100" />
            <x-filter name="status" label="Статус" :options="['pending' => 'На рассмотрении', 'approved' => 'Одобрена', 'rejected' => 'Отклонена', 'all' => 'Все заявки']" :value="$filters['status']" />
            <div class="button-row">
                <button class="button" type="submit">Показать</button>
                <a href="{{ route('applications.index') }}">Сбросить</a>
            </div>
        </form>
        @if ($applications->isEmpty())
            <p class="empty">Заявок с такими условиями нет.</p>
        @else
            <x-table label="Заявки волонтёров">
                <caption>Найдено заявок: {{ $applications->total() }}</caption>
                <thead>
                    <tr>
                        <th scope="col">№</th><th scope="col">Имя</th><th scope="col">Почта</th><th scope="col">Формат</th>
                        <th scope="col">Направление</th><th scope="col">Подана</th><th scope="col">Статус</th><th scope="col">Действие</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($applications as $application)
                        <tr>
                            <td>{{ $application->id }}</td>
                            <th scope="row">{{ $application->name }}</th>
                            <td>{{ $application->email }}</td>
                            <td>{{ $application->team_name ? "Команда «{$application->team_name}»" : 'Индивидуально' }}</td>
                            <td>{{ $application->direction->name }}</td>
                            <td><time datetime="{{ $application->created_at->toAtomString() }}">{{ LocalTime::dateTime($application->created_at) }}</time></td>
                            <td><x-status :status="$application->status" /></td>
                            <td><a href="{{ route('applications.show', $application) }}">Открыть<span class="visually-hidden"> заявку №{{ $application->id }}</span></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            {{ $applications->links() }}
        @endif
    </div>
</x-layout>
