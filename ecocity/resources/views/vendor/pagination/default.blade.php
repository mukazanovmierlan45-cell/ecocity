@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Страницы списка">
        <ul>
            @unless ($paginator->onFirstPage())
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">Назад</a></li>
            @endunless
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pagination__gap">{{ $element }}</span></li>
                @else
                    @foreach ($element as $page => $url)
                        <li>
                            <a href="{{ $url }}" aria-label="Страница {{ $page }}" @if ($page === $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        </li>
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд</a></li>
            @endif
        </ul>
    </nav>
@endif
