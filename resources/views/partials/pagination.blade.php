@if ($paginator->hasPages())
    <div class="pager">
        <div class="info">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</div>
        <div class="pages">
            @if ($paginator->onFirstPage())
                <span class="disabled"><i class="ri-arrow-left-s-line"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><i class="ri-arrow-left-s-line"></i></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="disabled">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><i class="ri-arrow-right-s-line"></i></a>
            @else
                <span class="disabled"><i class="ri-arrow-right-s-line"></i></span>
            @endif
        </div>
    </div>
@endif

