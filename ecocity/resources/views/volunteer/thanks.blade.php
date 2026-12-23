<x-layout title="Заявка принята" description="Предварительная заявка волонтёра EcoCity отправлена.">
    <div class="container container--narrow section">
        <h1>Спасибо! Заявка №{{ $number }} принята</h1>
        <p>Координатор рассмотрит её и напишет вам на электронную почту. Пока можно посмотреть ближайшие мероприятия.</p>
        <a class="button" href="{{ route('events.index') }}">Посмотреть мероприятия</a>
    </div>
</x-layout>
