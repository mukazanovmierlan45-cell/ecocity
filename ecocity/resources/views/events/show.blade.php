@use('App\Support\LocalTime')
@use('App\Support\Text')
@use('App\Enums\EventStatus')
<x-layout :title="$event->title" :description="Text::excerpt($event->description, 160)" :image="$event->imageUrl('full')" public>
    <x-page-title :title="$event->title">
        <p><x-status :status="$event->status" /> {{ $event->direction->name }}</p>
        @can('update', $event)
            <div class="button-row">
                <a class="button" href="{{ route('events.edit', $event) }}">Редактировать</a>
                @if ($event->isDraft())
                    <form method="post" action="{{ route('events.destroy', $event) }}" data-confirm="Удалить черновик?">
                        @csrf
                        @method('DELETE')
                        <button class="button button--danger" type="submit">Удалить черновик</button>
                    </form>
                @endif
            </div>
        @endcan
    </x-page-title>

    <div class="container section columns">
        <div class="stack">
            @if ($event->status === EventStatus::Cancelled)
                <div class="alert alert--error"><strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}</div>
            @endif

            <img class="rounded" src="{{ $event->imageUrl('full') }}" alt="" width="1200" height="675">

            <section>
                <h2>О мероприятии</h2>
                <p class="preline prose">{{ $event->description }}</p>
            </section>

            <section>
                <h2>Команды-участники</h2>
                @if ($event->confirmedRegistrations->isEmpty())
                    <p>Подтверждённых команд пока нет.</p>
                @else
                    <ul>
                        @foreach ($event->confirmedRegistrations as $registration)
                            <li>{{ $registration->team->name }} — {{ trans_choice('messages.participants', $registration->participants_count) }}</li>
                        @endforeach
                    </ul>
                @endif
                <p>В листе ожидания команд: {{ $event->waitlist_count }}</p>
            </section>

            @can('manageRegistrations', $event)
                @if ($event->status === EventStatus::Completed)
                    @include('events._attendance')
                @endif
                @include('events._registrations')
                @include('events._status_history')
            @endcan
        </div>

        <aside>
            @include('events._registration')

            <section class="panel">
                <h2>Когда и где</h2>
                <dl class="details">
                    <dt>Начало</dt><dd>{{ LocalTime::dateTime($event->starts_at) }}</dd>
                    <dt>Окончание</dt><dd>{{ LocalTime::dateTime($event->ends_at) }}</dd>
                    <dt>Длительность</dt><dd>{{ LocalTime::duration($event->starts_at, $event->ends_at) }}</dd>
                    <dt>Место</dt><dd>{{ $event->address }}</dd>
                    <dt>Регистрация</dt><dd>{{ LocalTime::dateTime($event->registration_starts_at) }} – {{ LocalTime::dateTime($event->registration_ends_at) }}</dd>
                    <dt>Места</dt><dd>занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->capacity }}</dd>
                </dl>
            </section>

            @can('changeStatus', $event)
                @include('events._status_form')
            @endcan
        </aside>
    </div>
</x-layout>
