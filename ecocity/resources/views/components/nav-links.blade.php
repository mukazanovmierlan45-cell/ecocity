@props(['links'])
<ul class="nav__list">
    @foreach ($links as $link)
        <li>
            <a class="nav__link" href="{{ $link['url'] }}" @if ($link['current']) aria-current="page" @endif>
                {{ $link['label'] }}
                @if ($link['count'] > 0)
                    <span class="badge badge--count">{{ $link['count'] }}<span class="visually-hidden"> новых</span></span>
                @endif
            </a>
        </li>
    @endforeach
</ul>
