@use('App\Support\LocalTime')
@use('App\Support\Phone')
<x-layout :title="'Заявка №'.$application->id" description="Предварительная заявка волонтёра.">
    <x-page-title :title="'Заявка №'.$application->id">
        <p><x-status :status="$application->status" /></p>
        <a href="{{ route('applications.index') }}">Все заявки</a>
    </x-page-title>
    <div class="container section columns">
        <section class="panel">
            <h2>{{ $application->name }}</h2>
            <dl class="details">
                <dt>Электронная почта</dt><dd>{{ $application->email }}</dd>
                <dt>Телефон</dt><dd>{{ Phone::format($application->phone) }}</dd>
                <dt>Формат участия</dt><dd>{{ $application->format->label() }}</dd>
                @if ($application->team_name)
                    <dt>Название команды</dt><dd>{{ $application->team_name }}</dd>
                @endif
                <dt>Направление</dt><dd>{{ $application->direction->name }}</dd>
                <dt>Удобное время</dt><dd>{{ $application->slots->map(fn ($slot) => $slot->slot->label())->join(', ') }}</dd>
                <dt>Подана</dt><dd>{{ LocalTime::dateTime($application->created_at) }}</dd>
                @if ($application->reviewed_at)
                    <dt>Рассмотрена</dt><dd>{{ LocalTime::dateTime($application->reviewed_at) }}, {{ $application->reviewer->name }}</dd>
                @endif
                @if ($application->reject_reason)
                    <dt>Причина отказа</dt><dd class="preline">{{ $application->reject_reason }}</dd>
                @endif
            </dl>
            @if ($application->comment)
                <h3>Комментарий</h3>
                <p class="preline">{{ $application->comment }}</p>
            @endif
        </section>

        @if ($application->isPending())
            <aside>
                <section class="panel">
                    <h2>Одобрить</h2>
                    <p>Будет создана учётная запись, временный пароль уйдёт на почту заявителя.</p>
                    <form method="post" action="{{ route('applications.approve', $application) }}">
                        @csrf
                        <button class="button" type="submit">Одобрить заявку</button>
                    </form>
                </section>
                <section class="panel">
                    <h2>Отклонить</h2>
                    <form class="form" method="post" action="{{ route('applications.reject', $application) }}">
                        @csrf
                        <x-field name="reason" type="textarea" label="Причина" hint="Не менее 10 символов, заявитель получит её в письме" required minlength="10" maxlength="1000" />
                        <button class="button button--danger" type="submit">Отклонить заявку</button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layout>
