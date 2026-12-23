@use('App\Services\ReportService')
@use('App\Support\LocalTime')
@use('App\Support\Phone')
<x-layout title="Отчёт: {{ $event->title }}" description="Команды, участники и присутствие на мероприятии.">
    <x-page-title title="Отчёт по мероприятию" :lead="$event->title.', '.LocalTime::dateTime($event->starts_at)">
        <div class="button-row">
            <a class="button" href="{{ route('reports.event.export', $event) }}">Скачать CSV</a>
            <a href="{{ route('events.show', $event) }}">Страница мероприятия</a>
            <a href="{{ route('reports.index') }}">Все отчёты</a>
        </div>
    </x-page-title>
    <div class="container">
        <section class="section stack" aria-labelledby="totals-title">
            <h2 id="totals-title">Итоги</h2>
            <dl class="details">
                @foreach (ReportService::totalLabels($totals) as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                @endforeach
            </dl>
        </section>
        <section class="section stack" aria-labelledby="people-title">
            <h2 id="people-title">Участники</h2>
            @if ($registrations->isEmpty())
                <p class="empty">Подтверждённых регистраций нет.</p>
            @else
                <x-table label="Участники мероприятия">
                    <thead><tr><th scope="col">Команда</th><th scope="col">Участник</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Присутствие</th></tr></thead>
                    <tbody>
                        @foreach ($registrations as $registration)
                            @foreach ($registration->participants as $participant)
                                <tr>
                                    <td>{{ $registration->team->name }}</td>
                                    <th scope="row">{{ $participant->user->name }}</th>
                                    <td class="nowrap">{{ Phone::format($participant->user->phone) }}</td>
                                    <td>{{ $participant->user->email }}</td>
                                    <td>{{ $participant->attendanceLabel() }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </section>
    </div>
</x-layout>
