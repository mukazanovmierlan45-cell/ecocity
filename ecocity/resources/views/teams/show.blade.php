@use('App\Support\LocalTime')
@php($user = auth()->user())
<x-layout :title="'Команда «'.$team->name.'»'" :description="'Команда волонтёров «'.$team->name.'»: состав и мероприятия.'">
    <x-page-title :title="$team->name">
        <p class="page-title__lead">
            @if ($team->isDisbanded())
                Расформирована {{ LocalTime::dateTime($team->disbanded_at) }}
            @else
                Капитан: {{ $team->captain()?->name }}
            @endif
        </p>
        <div class="button-row">
            @can('manage', $team)
                <a class="button" href="{{ route('teams.edit', $team) }}">Редактировать</a>
            @endcan
            @if ($user->isMemberOf($team))
                <form method="post" action="{{ route('teams.leave', $team) }}" data-confirm="Выйти из команды?">
                    @csrf
                    <button class="button button--danger" type="submit">Покинуть команду</button>
                </form>
            @elseif ($myRequest)
                <p>Ваша заявка от {{ LocalTime::dateTime($myRequest->created_at) }} на рассмотрении.</p>
                <form method="post" action="{{ route('teams.requests.destroy', [$team, $myRequest]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button button--outline" type="submit">Отозвать заявку</button>
                </form>
            @elseif (! $user->isAdmin() && ! $user->team())
                <form method="post" action="{{ route('teams.requests.store', $team) }}">
                    @csrf
                    <button class="button" type="submit">Подать заявку</button>
                </form>
            @endif
        </div>
    </x-page-title>

    <div class="container section stack">
        @if (session('invite_url'))
            <div class="alert alert--success">
                <label class="field__label" for="invite-url">Ссылка-приглашение</label>
                <input class="field__control" id="invite-url" type="text" readonly value="{{ session('invite_url') }}">
            </div>
        @endif

        @if ($team->description)
            <p class="preline prose">{{ $team->description }}</p>
        @endif

        @can('manage', $team)
            <section class="panel" aria-labelledby="requests-title">
                <h2 id="requests-title">Заявки на вступление</h2>
                @forelse ($requests as $joinRequest)
                    <div class="notice">
                        <p><strong>{{ $joinRequest->user->name }}</strong>, заявка от {{ LocalTime::dateTime($joinRequest->created_at) }}</p>
                        <div class="button-row">
                            <form method="post" action="{{ route('teams.requests.approve', [$team, $joinRequest]) }}">
                                @csrf
                                <button class="button button--small" type="submit">Одобрить<span class="visually-hidden">: {{ $joinRequest->user->name }}</span></button>
                            </form>
                            <form class="button-row" method="post" action="{{ route('teams.requests.reject', [$team, $joinRequest]) }}">
                                @csrf
                                <label for="comment-{{ $joinRequest->id }}">Комментарий</label>
                                <input id="comment-{{ $joinRequest->id }}" name="comment" type="text" maxlength="500">
                                <button class="button button--small button--danger" type="submit">Отклонить<span class="visually-hidden">: {{ $joinRequest->user->name }}</span></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p>Новых заявок нет.</p>
                @endforelse
            </section>
        @endcan

        <section aria-labelledby="members-title">
            <h2 id="members-title">Участники: {{ $members->count() }}</h2>
            @if ($members->isNotEmpty())
                <x-table label="Участники команды" :wide="false">
                    <thead><tr><th scope="col">Имя</th><th scope="col">В команде с</th>@can('removeMember', $team)<th scope="col">Действие</th>@endcan</tr></thead>
                    <tbody>
                        @foreach ($members as $member)
                            <tr>
                                <th scope="row">{{ $member->user->name }} @if ($member->is_captain)<span class="badge">Капитан</span>@endif</th>
                                <td>{{ LocalTime::date($member->joined_at) }}</td>
                                @can('removeMember', $team)
                                    <td>
                                        @unless ($member->is_captain)
                                            <form method="post" action="{{ route('teams.members.destroy', [$team, $member->user_id]) }}" data-confirm="Исключить участника из команды?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button button--small button--danger" type="submit">Исключить<span class="visually-hidden">: {{ $member->user->name }}</span></button>
                                            </form>
                                        @endunless
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @else
                <p>В команде никого нет.</p>
            @endif
        </section>

        <section aria-labelledby="registrations-title">
            <h2 id="registrations-title">Регистрации на мероприятия</h2>
            @if ($registrations->isEmpty())
                <p>Действующих регистраций нет.</p>
            @else
                <x-table label="Регистрации команды">
                    <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата</th><th scope="col">Статус регистрации</th><th scope="col">Человек в составе</th></tr></thead>
                    <tbody>
                        @foreach ($registrations as $registration)
                            <tr>
                                <th scope="row"><a href="{{ route('events.show', $registration->event) }}">{{ $registration->event->title }}</a></th>
                                <td>{{ LocalTime::dateTime($registration->event->starts_at) }}</td>
                                <td><x-status :status="$registration->status" />@if ($registration->end_reason)<br>{{ $registration->end_reason }}@endif</td>
                                <td>{{ $registration->isWaitlisted() ? $members->count() : ($registration->participants_count ?: '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </section>

        @can('manage', $team)
            <section class="panel" aria-labelledby="invites-title">
                <h2 id="invites-title">Приглашения</h2>
                <p>Ссылка действует {{ config('ecocity.invite_ttl_hours') }} ч, использовать её можно не более {{ config('ecocity.invite_max_uses') }} раз.</p>
                <form method="post" action="{{ route('teams.invites.store', $team) }}">
                    @csrf
                    <button class="button" type="submit">Создать приглашение</button>
                </form>
                @if ($invites->isNotEmpty())
                    <div class="section">
                        <x-table label="Приглашения команды" :wide="false">
                            <thead><tr><th scope="col">Создано</th><th scope="col">Действует до</th><th scope="col">Использовано</th><th scope="col">Статус</th><th scope="col">Действие</th></tr></thead>
                            <tbody>
                                @foreach ($invites as $invite)
                                    <tr>
                                        <td>{{ LocalTime::dateTime($invite->created_at) }}</td>
                                        <td>{{ LocalTime::dateTime($invite->expires_at) }}</td>
                                        <td>{{ $invite->uses_count }} из {{ $invite->max_uses }}</td>
                                        <td><span class="badge badge--{{ $invite->state() }}">{{ __('teams.invite_state.'.$invite->state()) }}</span></td>
                                        <td>
                                            @if ($invite->state() === 'active')
                                                <form method="post" action="{{ route('teams.invites.destroy', [$team, $invite]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="button button--small button--danger" type="submit">Отозвать</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    </div>
                @endif
            </section>

            @if ($members->count() > 1)
                <section class="panel" aria-labelledby="captain-title">
                    <h2 id="captain-title">Передать права капитана</h2>
                    <form class="form" method="post" action="{{ route('teams.captain', $team) }}">
                        @csrf
                        <x-field name="user_id" type="select" label="Новый капитан" bag="transfer" required
                            :options="$members->where('is_captain', false)->mapWithKeys(fn ($m) => [$m->user_id => $m->user->name])->all()" />
                        <x-field name="current_password" type="password" label="Ваш текущий пароль" bag="transfer" required autocomplete="current-password" />
                        <button class="button" type="submit">Передать права</button>
                    </form>
                </section>
            @endif
        @endcan

        @can('viewHistory', $team)
            <section aria-labelledby="history-title">
                <h2 id="history-title">История членства</h2>
                <x-table label="История членства">
                    <thead><tr><th scope="col">Участник</th><th scope="col">Вступление</th><th scope="col">Выход</th><th scope="col">Причина</th></tr></thead>
                    <tbody>
                        @foreach ($history as $record)
                            <tr>
                                <th scope="row">{{ $record->user->name }}</th>
                                <td>{{ LocalTime::dateTime($record->joined_at) }}</td>
                                <td>{{ LocalTime::dateTime($record->left_at) ?: '—' }}</td>
                                <td>{{ $record->end_reason?->label() ?? 'Состоит в команде' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </section>
        @endcan
    </div>
</x-layout>
