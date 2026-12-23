<section class="panel" aria-labelledby="status-title">
    <h2 id="status-title">Сменить статус</h2>
    @if ($event->status->isFinal())
        <p>Статус «{{ $event->status->label() }}» окончательный.</p>
    @else
        <form class="form" method="post" action="{{ route('events.status', $event) }}">
            @csrf
            <x-field name="status" type="select" label="Новый статус" bag="status" required
                :options="collect($event->status->allowedTransitions())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()" />
            <x-field name="comment" type="textarea" label="Комментарий или причина отмены" bag="status" rows="3" maxlength="1000" hint="Для отмены обязательно, не менее 10 символов" />
            <button class="button" type="submit">Сменить статус</button>
        </form>
    @endif
</section>
