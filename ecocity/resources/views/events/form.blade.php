@use('App\Support\LocalTime')
@php($title = $event->exists ? 'Редактирование мероприятия' : 'Новое мероприятие')
<x-layout :title="$title" description="Данные мероприятия EcoCity.">
    <x-page-title :title="$title" :lead="$event->exists ? $event->title : 'Мероприятие сохранится как черновик, его увидит только администратор.'" />
    <div class="container container--narrow section">
        @if (session('stale'))
            <section class="panel">
                <h2>Сейчас в системе</h2>
                <dl class="details">
                    <dt>Название</dt><dd>{{ $event->title }}</dd>
                    <dt>Направление</dt><dd>{{ $directions[$event->direction_id] }}</dd>
                    <dt>Статус</dt><dd>{{ $event->status->label() }}</dd>
                    <dt>Проведение</dt><dd>{{ LocalTime::dateTime($event->starts_at) }} – {{ LocalTime::dateTime($event->ends_at) }}</dd>
                    <dt>Регистрация</dt><dd>{{ LocalTime::dateTime($event->registration_starts_at) }} – {{ LocalTime::dateTime($event->registration_ends_at) }}</dd>
                    <dt>Адрес</dt><dd>{{ $event->address }}</dd>
                    <dt>Участников</dt><dd>{{ $event->capacity }}</dd>
                    <dt>Описание</dt><dd class="preline">{{ $event->description }}</dd>
                </dl>
                <p>В форме ниже остались ваши значения. Если сохранить её, они заменят текущие.</p>
            </section>
        @endif

        <form class="form section" method="post" enctype="multipart/form-data" action="{{ $event->exists ? route('events.update', $event) : route('events.store') }}">
            @csrf
            @if ($event->exists)
                @method('PUT')
                {{-- После ошибок полей остаётся прежняя версия, иначе чужие изменения затёрлись бы незаметно. --}}
                <input type="hidden" name="version" value="{{ old('version', $event->version) }}">
            @endif
            <x-field name="title" label="Название" :value="$event->title" required minlength="5" maxlength="150" />
            <x-field name="direction_id" type="select" label="Направление деятельности" :value="$event->direction_id" :options="['' => 'Выберите направление'] + $directions->all()" required />
            <x-field name="description" type="textarea" label="Описание" :value="$event->description" hint="От 50 до 10 000 символов" required minlength="50" maxlength="10000" rows="8" />
            <x-field name="address" label="Адрес места проведения" :value="$event->address" required maxlength="255" />

            @if ($locked)
                <p class="alert alert--warning">{{ __('messages.event_fields_locked') }}</p>
            @endif
            <p class="muted">Дата и время указываются по Алматы.</p>
            <div class="form-grid">
                <x-field name="starts_at" type="datetime-local" label="Начало" :value="LocalTime::input($event->starts_at)" required :readonly="$locked" />
                <x-field name="ends_at" type="datetime-local" label="Окончание" :value="LocalTime::input($event->ends_at)" required :readonly="$locked" />
                <x-field name="registration_starts_at" type="datetime-local" label="Начало регистрации" :value="LocalTime::input($event->registration_starts_at)" required />
                <x-field name="registration_ends_at" type="datetime-local" label="Окончание регистрации" :value="LocalTime::input($event->registration_ends_at)" required />
            </div>
            <x-field name="capacity" type="number" label="Максимальное количество участников" :value="$event->capacity" required :min="config('ecocity.min_team_size')" max="1000" :readonly="$locked" />

            @if ($event->image)
                <img class="rounded" src="{{ $event->imageUrl() }}" alt="Текущее изображение мероприятия" width="400" height="225">
                <label class="choice">
                    <input type="checkbox" name="remove_image" value="1">
                    <span>Удалить изображение</span>
                </label>
            @endif
            <x-field name="image" type="file" label="Изображение" hint="JPEG, PNG или WebP, до 2 МБ, не меньше 800×450. Без изображения покажем заглушку направления." accept="image/jpeg,image/png,image/webp" />

            <div class="button-row">
                <button class="button" type="submit">Сохранить</button>
                <a href="{{ $event->exists ? route('events.show', $event) : route('events.index') }}">Отмена</a>
            </div>
        </form>
    </div>
</x-layout>
