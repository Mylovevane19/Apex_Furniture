@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-4">
        <span class="font-body text-body-sm text-on-surface-variant">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="btn-icon w-9 h-9 opacity-40" aria-disabled="true"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-icon w-9 h-9" aria-label="Previous page"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-on-surface-variant">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-primary text-on-primary font-label text-label-md">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center w-9 h-9 rounded-md border border-outline-variant bg-surface-container-lowest font-label text-label-md hover:bg-surface-container-low">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-icon w-9 h-9" aria-label="Next page"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            @else
                <span class="btn-icon w-9 h-9 opacity-40" aria-disabled="true"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
            @endif
        </div>
    </nav>
@endif
