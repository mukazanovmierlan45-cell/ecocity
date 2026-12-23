@use(App\Support\LocalTime)
@php($editable = $event->attendanceEditable())
<section class="panel" aria-labelledby="attendance-title">
    <h2 id="attendance-title">Присутствие</h2>
    <p>
        @if ($editable)
            Отметьте тех, кто пришёл. Изменить отметки можно до {{ LocalTime::dateTime($event->ends_at->addDays(config('ecocity.attendance_edit_days'))) }}.
        @else
            Срок изменения отметок истёк, доступен только просмотр.
        @endif
    </p>
    <form class="form" method="post" action="{{ route('events.attendance', $event) }}">
        @csrf
        @method('PUT')
        @foreach ($registrations->filter->isConfirmed() as $registration)
            <fieldset class="fieldset">
                <legend>{{ $registration->team->name }}</legend>
                @foreach ($registration->participants as $participant)
                    <label class="choice">
                        <input type="checkbox" name="present[]" value="{{ $participant->id }}" @checked($participant->attended) @disabled(! $editable)>
                        <span>{{ $participant->user->name }}</span>
                    </label>
                @endforeach
            </fieldset>
        @endforeach
        @if ($editable)
            <button class="button" type="submit">Сохранить отметки</button>
        @endif
    </form>
</section>
