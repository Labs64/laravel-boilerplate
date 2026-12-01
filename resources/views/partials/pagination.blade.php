@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        <span class="page-info">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }}</span>

        @if ($paginator->onFirstPage())
            <span class="page-link disabled" aria-disabled="true" aria-label="{{ strip_tags(__('pagination.previous')) }}">‹</span>
        @else
            <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ strip_tags(__('pagination.previous')) }}">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="page-link disabled" aria-disabled="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="page-link active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ strip_tags(__('pagination.next')) }}">›</a>
        @else
            <span class="page-link disabled" aria-disabled="true" aria-label="{{ strip_tags(__('pagination.next')) }}">›</span>
        @endif
    </nav>
@endif
