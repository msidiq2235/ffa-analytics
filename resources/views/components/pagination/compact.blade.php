@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex min-w-0 justify-end">
        <div class="inline-flex max-w-full items-center gap-1 overflow-x-auto whitespace-nowrap">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                    &laquo; Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#4062D6] hover:bg-blue-50 hover:text-[#4062D6]">
                    &laquo; Previous
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="inline-flex items-center px-2 py-2 text-xs text-slate-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#4062D6] bg-[#4062D6] px-3 text-xs font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 transition-colors hover:border-[#4062D6] hover:bg-blue-50 hover:text-[#4062D6]">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#4062D6] hover:bg-blue-50 hover:text-[#4062D6]">
                    Next &raquo;
                </a>
            @else
                <span aria-disabled="true" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                    Next &raquo;
                </span>
            @endif
        </div>
    </nav>
@endif
