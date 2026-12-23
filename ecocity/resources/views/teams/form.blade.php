@php($title = $team->exists ? 'Редактирование команды' : 'Новая команда')
<x-layout :title="$title" description="Название и описание команды волонтёров.">
    <x-page-title :title="$title" />
    <div class="container container--narrow section">
        <form class="form" method="post" action="{{ $team->exists ? route('teams.update', $team) : route('teams.store') }}">
            @csrf
            @if ($team->exists) @method('PUT') @endif
            <x-field name="name" label="Название" :value="$team->name" hint="От 3 до 50 символов, без повторов среди действующих команд" required minlength="3" maxlength="50" />
            <x-field name="description" type="textarea" label="Описание" :value="$team->description" hint="Расскажите, где и как часто вы участвуете в уборках" maxlength="2000" />
            <div class="button-row">
                <button class="button" type="submit">{{ $team->exists ? 'Сохранить' : 'Создать команду' }}</button>
                <a href="{{ $team->exists ? route('teams.show', $team) : route('teams.index') }}">Отмена</a>
            </div>
        </form>
    </div>
</x-layout>
