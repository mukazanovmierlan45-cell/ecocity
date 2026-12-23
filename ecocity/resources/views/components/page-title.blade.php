@props(['title', 'lead' => null])
<div class="page-title">
    <div class="container">
        <h1>{{ $title }}</h1>
        @if ($lead)
            <p class="page-title__lead">{{ $lead }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
