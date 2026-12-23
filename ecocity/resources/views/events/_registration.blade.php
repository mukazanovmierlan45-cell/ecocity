@use(App\Support\LocalTime)
{{-- Блок участия: содержимое зависит от роли и состояния регистрации. --}}
@php($user = auth()->user())
@if (! $user?->isAdmin())
    <section class="panel" aria-labelledby="registration-title">
        <h2 id="registration-title">Участие</h2>

        @if ($event->registrationNotStarted())
            <p>Регистрация начнётся {{ LocalTime::dateTime($event->registration_starts_at) }}</p>
        @elseif (! $event->registrationIsOpen())
            <p>Регистрация на мероприятие не принимается.</p>
        @endif

        @if (! $user && $event->status->isFinal())
            <p>Выберите <a href="{{ route('events.index') }}">другое мероприятие</a>.</p>
        @elseif (! $user)
            <p>Участвовать можно только командой. <a href="{{ route('login') }}">Войдите</a>, чтобы зарегистрировать команду, или <a href="{{ route('register') }}">создайте учётную запись</a>.</p>
        @elseif (! $team)
            <p>Участвовать можно только командой. <a href="{{ route('teams.index') }}">Найдите команду</a> или создайте свою.</p>
        @else
            @if ($teamRegistration)
                <p>Команда «{{ $team->name }}»: <x-status :status="$teamRegistration->status" /></p>
                @if ($teamRegistration->isWaitlisted())
                    <p>Место в очереди: {{ $position }}, размер команды: {{ $team->members_count }}</p>
                @else
                    <p>{{ $participates ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав регистрации.' }}</p>
                @endif
            @else
                <p>Команда «{{ $team->name }}» не зарегистрирована на это мероприятие.</p>
            @endif

            @if ($user->isCaptain() && $event->registrationIsOpen())
                @if ($teamRegistration)
                    <form method="post" action="{{ route('events.registration.destroy', $event) }}" data-confirm="{{ $teamRegistration->isWaitlisted() ? 'Выйти из листа ожидания?' : 'Отменить регистрацию команды?' }}">
                        @csrf
                        @method('DELETE')
                        <button class="button button--danger" type="submit">{{ $teamRegistration->isWaitlisted() ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}</button>
                    </form>
                @elseif ($team->members_count > $event->freeSeats())
                    <p>Свободных мест: {{ $event->freeSeats() }}, а в команде {{ $team->members_count }} чел. Можно встать в лист ожидания.</p>
                    <form method="post" action="{{ route('events.waitlist.store', $event) }}">
                        @csrf
                        <button class="button" type="submit">Встать в лист ожидания</button>
                    </form>
                @else
                    <form method="post" action="{{ route('events.registration.store', $event) }}">
                        @csrf
                        <button class="button" type="submit">Зарегистрировать команду</button>
                    </form>
                @endif
            @elseif (! $teamRegistration && $event->registrationIsOpen())
                <p>Зарегистрировать команду может её капитан.</p>
            @endif
        @endif
    </section>
@endif
