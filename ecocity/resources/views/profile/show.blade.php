@use('App\Support\LocalTime')
@use('App\Support\Phone')
<x-layout title="Профиль" description="Личные данные, команда и мероприятия участника EcoCity.">
    <x-page-title :title="$user->name" lead="Ваш профиль" />
    <div class="container section">
        <div class="columns">
            <div class="stack">
                <section class="panel">
                    <h2>Личные данные</h2>
                    <dl class="details">
                        <dt>Телефон</dt><dd>{{ Phone::format($user->phone) }}</dd>
                        <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
                        <dt>Дата регистрации</dt><dd>{{ LocalTime::dateTime($user->created_at) }}</dd>
                        @unless ($user->isAdmin())
                            <dt>Команда</dt>
                            <dd>
                                @if ($team = $user->team())
                                    <a href="{{ url('/teams/'.$team->id) }}">{{ $team->name }}</a>
                                    @if ($user->isCaptain()) <span class="badge">Капитан</span> @endif
                                @else
                                    Вы пока не состоите в команде
                                @endif
                            </dd>
                        @endunless
                    </dl>
                    <div class="button-row">
                        <a class="button" href="{{ route('profile.edit') }}">Редактировать</a>
                        <a class="button button--outline" href="{{ route('profile.password.edit') }}">Сменить пароль</a>
                    </div>
                </section>

                @unless ($user->isAdmin())
                    <section aria-labelledby="events-title">
                        <h2 id="events-title">Мои мероприятия</h2>
                        <h3>Предстоящие</h3>
                        @if ($upcoming->isEmpty())
                            <p>Предстоящих мероприятий нет.</p>
                        @else
                            <ul>
                                @foreach ($upcoming as $participation)
                                    @php($event = $participation->registration->event)
                                    <li><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>, {{ LocalTime::dateTime($event->starts_at) }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <h3>История участия</h3>
                        @if ($completed->isEmpty())
                            <p>Завершённых мероприятий пока нет.</p>
                        @else
                            <ul>
                                @foreach ($completed as $participation)
                                    @php($event = $participation->registration->event)
                                    <li>
                                        <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>, {{ LocalTime::date($event->starts_at) }}:
                                        {{ match ($participation->attended) { true => 'Присутствовал', false => 'Отсутствовал', null => 'Присутствие ещё не отмечено' } }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endunless
            </div>
            @if ($application = $user->volunteerApplication)
                <aside>
                    <section class="panel">
                        <h2>Предпочтения из заявки</h2>
                        <dl class="details">
                            <dt>Направление</dt><dd>{{ $application->direction->name }}</dd>
                            <dt>Формат</dt><dd>{{ $application->format->label() }}</dd>
                            <dt>Удобное время</dt><dd>{{ $application->slots->map(fn ($slot) => $slot->slot->label())->join(', ') }}</dd>
                        </dl>
                        @if ($application->comment)
                            <p class="preline">{{ $application->comment }}</p>
                        @endif
                    </section>
                </aside>
            @endif
        </div>
    </div>
</x-layout>
