@use('App\Support\LocalTime')
@use('App\Support\Text')
@props(['event', 'heading' => 'h2', 'registration' => null])
<article class="card">
    <img class="card__image" src="{{ $event->imageUrl() }}" alt="" width="400" height="225" loading="lazy">
    <div class="card__body">
        <p><x-status :status="$event->status" /></p>
        <{{ $heading }}>{{ $event->title }}</{{ $heading }}>
        <p class="muted">{{ $event->direction->name }}</p>
        <p>{{ Text::excerpt($event->description, 200) }}</p>
        <ul class="facts">
            <li><x-icon name="calendar" /><time datetime="{{ $event->starts_at->toAtomString() }}">{{ LocalTime::dateTime($event->starts_at) }}</time></li>
            <li><x-icon name="location" /><span>{{ $event->address }}</span></li>
            <li><x-icon name="team" /><span>Места: занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }}</span></li>
        </ul>
        @if ($registration)
            <p>Ваша команда: <x-status :status="$registration->status" /></p>
        @endif
        <p class="card__more"><a href="{{ route('events.show', $event) }}">Подробнее<span class="visually-hidden"> о мероприятии «{{ $event->title }}»</span></a></p>
    </div>
</article>
