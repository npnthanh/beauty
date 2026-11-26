@if($paginator->hasPages())
<nav class="pagination" aria-label="Phân trang">
    @if($paginator->onFirstPage())<span>← Trước</span>@else<a href="{{ $paginator->previousPageUrl() }}">← Trước</a>@endif
    @foreach($elements as $element)
        @if(is_string($element))<span>{{ $element }}</span>@else
            @foreach($element as $page=>$url)
                @if($page==$paginator->currentPage())<span class="current" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
        @endif
    @endforeach
    @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Sau →</a>@else<span>Sau →</span>@endif
</nav>
@endif
