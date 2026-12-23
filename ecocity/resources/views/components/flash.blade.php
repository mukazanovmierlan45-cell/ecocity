@foreach (['success' => 'status', 'warning' => 'status', 'error' => 'alert'] as $type => $role)
    @if (session($type))
        <div class="container">
            <div class="alert alert--{{ $type }}" role="{{ $role }}">{{ session($type) }}</div>
        </div>
    @endif
@endforeach
@if (collect($errors->getBags())->contains->any())
    <div class="container">
        <div class="alert alert--error" role="alert">Проверьте форму: некоторые поля заполнены неверно.</div>
    </div>
@endif
