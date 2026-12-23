@use(App\Enums\EventStatus)
@use(App\Support\LocalTime)
@php($canExclude = in_array($event->status, [EventStatus::Open, EventStatus::Closed], true))
<section aria-labelledby="registrations-title">
    <h2 id="registrations-title">Все регистрации</h2>
    @if ($errors->getBag('exclude')->any())
        <p class="field__error" role="alert">{{ $errors->getBag('exclude')->first() }}</p>
    @endif
    @if ($registrations->isEmpty())
        <p>Команды ещё не регистрировались.</p>
    @else
        <x-table label="Все регистрации">
            <thead><tr><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Подана</th><th scope="col">Состав</th>@if ($canExclude)<th scope="col">Действие</th>@endif</tr></thead>
            <tbody>
                @foreach ($registrations as $registration)
                    <tr>
                        <th scope="row"><a href="{{ route('teams.show', $registration->team) }}">{{ $registration->team->name }}</a></th>
                        <td>
                            <x-status :status="$registration->status" />
                            @if ($registration->end_reason)<br>Причина: {{ $registration->end_reason }}@endif
                        </td>
                        <td>{{ LocalTime::dateTime($registration->created_at) }}</td>
                        <td>
                            @if ($registration->participants->isEmpty())
                                {{ $registration->isWaitlisted() ? 'В команде '.$registration->team->members_count.' чел.' : '—' }}
                            @else
                                <details>
                                    <summary>{{ $registration->participants->count() }} чел.</summary>
                                    {{ $registration->participants->pluck('user.name')->join(', ') }}
                                </details>
                            @endif
                        </td>
                        @if ($canExclude)
                        <td>
                            @if ($registration->status->isActive())
                                <form class="form" method="post" action="{{ route('events.registrations.exclude', [$event, $registration]) }}">
                                    @csrf
                                    <label for="reason-{{ $registration->id }}">Причина исключения</label>
                                    <input class="field__control" id="reason-{{ $registration->id }}" name="reason" type="text" required minlength="10" maxlength="1000">
                                    <button class="button button--small button--danger" type="submit">Исключить<span class="visually-hidden"> команду «{{ $registration->team->name }}»</span></button>
                                </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</section>
