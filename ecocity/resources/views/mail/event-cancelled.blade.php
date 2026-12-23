<x-mail>
<p>Здравствуйте, {{ $recipientName }}!</p>
<p>Мероприятие «{{ $event->title }}», на которое была зарегистрирована ваша команда, отменено.</p>
<p>Планировалось: {{ \App\Support\LocalTime::dateTime($event->starts_at) }}, {{ $event->address }}</p>
<p>Причина: {{ $event->cancel_reason }}</p>
<p><a href="{{ route('events.index') }}">Посмотреть другие мероприятия</a></p>
</x-mail>
