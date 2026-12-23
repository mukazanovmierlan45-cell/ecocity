<x-layout :title="'Приглашение в команду «'.$team->name.'»'" description="Приглашение вступить в команду волонтёров EcoCity.">
    <x-page-title :title="'Приглашение в команду «'.$team->name.'»'" />
    <div class="container container--narrow section stack">
        <dl class="details">
            <dt>Капитан</dt><dd>{{ $team->captain()?->name }}</dd>
            <dt>Участников</dt><dd>{{ $team->members_count }}</dd>
        </dl>
        @if ($team->description)
            <p class="preline">{{ $team->description }}</p>
        @endif

        @guest
            <p>Войдите или зарегистрируйтесь, и вы вернётесь на эту страницу.</p>
            <div class="button-row">
                <a class="button" href="{{ route('login') }}">Войти</a>
                <a class="button button--outline" href="{{ route('register') }}">Зарегистрироваться</a>
            </div>
        @endguest
        @auth
            @if ($currentTeam)
            <p class="alert alert--warning">{{ __('messages.already_in_team', ['team' => $currentTeam->name]) }}</p>
            @else
            <form method="post" action="{{ route('invites.accept', $token) }}">
                @csrf
                <button class="button" type="submit">Вступить в команду</button>
            </form>
            @endif
        @endauth
    </div>
</x-layout>
