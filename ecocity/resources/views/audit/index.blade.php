@use('App\Support\LocalTime')
<x-layout title="Журнал аудита" description="Действия пользователей и администраторов EcoCity.">
    <x-page-title title="Журнал аудита" lead="Записи журнала нельзя изменить или удалить." />
    <div class="container">
        <form class="filters" method="get" action="{{ route('audit.index') }}" aria-label="Фильтры журнала">
            <x-filter name="user" label="Имя, почта или «Система»" type="search" :value="$filters['user'] ?? ''" maxlength="255" />
            <x-filter name="object" label="Объект" :options="['' => 'Все', ...__('audit.objects')]" :value="$filters['object'] ?? ''" />
            <x-filter name="action" label="Действие" :options="['' => 'Все', ...__('audit.actions')]" :value="$filters['action'] ?? ''" />
            <x-filter name="from" label="С даты" type="date" :value="$filters['from'] ?? ''" />
            <x-filter name="to" label="По дату" type="date" :value="$filters['to'] ?? ''" />
            <div class="button-row">
                <button class="button" type="submit">Показать</button>
                <a href="{{ route('audit.index') }}">Сбросить</a>
            </div>
        </form>
        @if ($records->isEmpty())
            <p class="empty">Записей с такими условиями нет.</p>
        @else
            <x-table label="Журнал аудита">
                <caption>Найдено записей: {{ $records->total() }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Действие</th><th scope="col">Объект</th>
                        <th scope="col">Было</th><th scope="col">Стало</th><th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr>
                            <td><time datetime="{{ $record->created_at->toAtomString() }}">{{ LocalTime::dateTime($record->created_at) }}</time></td>
                            <td>{{ $record->user?->name ?? __('audit.system') }}</td>
                            <th scope="row">{{ __("audit.actions.{$record->action}") }}</th>
                            <td>{{ $record->object_type ? __("audit.objects.{$record->object_type}")." №{$record->object_id}" : '—' }}</td>
                            <td>@include('audit._values', ['values' => $record->old_values])</td>
                            <td>@include('audit._values', ['values' => $record->new_values])</td>
                            <td>{{ $record->ip ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            {{ $records->links() }}
        @endif
    </div>
</x-layout>
