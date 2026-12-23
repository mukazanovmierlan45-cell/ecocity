@if ($values)
    <pre class="changes">{{ json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre>
@else
    —
@endif
