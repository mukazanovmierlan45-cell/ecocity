<section aria-labelledby="history-title">
    <h2 id="history-title">История статусов</h2>
    @if ($event->statusChanges->isEmpty())
        <p>Статус ещё не менялся.</p>
    @else
        <x-table label="История статусов" :wide="false">
            <thead><tr><th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Из статуса</th><th scope="col">В статус</th><th scope="col">Комментарий</th></tr></thead>
            <tbody>
                @foreach ($event->statusChanges as $change)
                    <tr>
                        <td>{{ \App\Support\LocalTime::dateTime($change->created_at) }}</td>
                        <td>{{ $change->user?->name ?? 'Система' }}</td>
                        <td>{{ $change->from_status->label() }}</td>
                        <td>{{ $change->to_status->label() }}</td>
                        <td>{{ $change->comment ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</section>
