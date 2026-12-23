<x-layout title="Приглашение недействительно" description="Ссылка-приглашение в команду EcoCity больше не действует.">
    <div class="container container--narrow section">
        <h1>Приглашение недействительно</h1>
        <p>{{ __('messages.invite_unavailable') }}</p>
        <p>Попросите капитана прислать новую ссылку.</p>
        <a class="button" href="{{ route('home') }}">На главную</a>
    </div>
</x-layout>
