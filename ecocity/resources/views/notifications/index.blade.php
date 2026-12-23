@use('App\Support\LocalTime')
<x-layout title="Уведомления" description="Уведомления о команде и мероприятиях.">
    <x-page-title title="Уведомления" :lead="$unread ? 'Непрочитанных: '.$unread : 'Все уведомления прочитаны.'">
        @if ($unread)
            <form method="post" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="button" type="submit">Отметить все прочитанными</button>
            </form>
        @endif
    </x-page-title>
    <div class="container container--narrow section">
        @if ($notifications->isEmpty())
            <p class="empty">Уведомлений пока нет.</p>
        @else
            <ul class="notices">
                @foreach ($notifications as $notification)
                    <li class="notice @if ($notification->unread()) notice--new @endif">
                        <p>
                            @if ($notification->unread())<strong>Новое.</strong>@endif
                            {{ $notification->data['text'] }}
                        </p>
                        <div class="notice__foot">
                            <time datetime="{{ $notification->created_at->toAtomString() }}">{{ LocalTime::dateTime($notification->created_at) }}</time>
                            @if ($notification->data['url'] ?? null)
                                <a href="{{ url($notification->data['url']) }}">Перейти</a>
                            @endif
                            @if ($notification->unread())
                                <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button class="button button--small button--outline" type="submit">Прочитано</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            {{ $notifications->links() }}
        @endif
    </div>
</x-layout>
