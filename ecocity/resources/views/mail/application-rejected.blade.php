<x-mail>
<p>Здравствуйте, {{ $application->name }}!</p>
<p>К сожалению, мы не можем одобрить вашу заявку волонтёра №{{ $application->id }}.</p>
<p style="white-space:pre-line">Причина: {{ $application->reject_reason }}</p>
<p>Вы можете исправить данные и <a href="{{ route('volunteer') }}">подать заявку ещё раз</a>.</p>
</x-mail>
