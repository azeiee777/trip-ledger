@if($paginator->hasPages())
<nav class="flex items-center justify-between gap-4" aria-label="Pages">
    <p class="text-[13px] text-slate-500">
        <span class="tnum">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> of <span class="tnum">{{ $paginator->total() }}</span>
    </p>
    <div class="flex items-center gap-1">
        @if($paginator->onFirstPage())
            <span class="btn btn-secondary btn-icon btn-sm opacity-40" aria-hidden="true"><x-ui.icon name="chevron-left" :size="16" /></span>
        @else
            <a class="btn btn-secondary btn-icon btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-ui.icon name="chevron-left" :size="16" /></a>
        @endif
        <span class="hidden items-center gap-1 sm:flex">
            @foreach($elements as $element)
                @if(is_string($element))<span class="px-1.5 text-slate-400">…</span>@endif
                @if(is_array($element))
                    @foreach($element as $page => $url)
                        <a href="{{ $url }}" @class(['btn btn-sm btn-ghost tnum min-w-8 px-2', '!bg-navy-50 !text-navy-800' => $page === $paginator->currentPage()]) @if($page === $paginator->currentPage()) aria-current="page" @endif aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endforeach
                @endif
            @endforeach
        </span>
        <span class="tnum px-2 text-[13px] text-slate-500 sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a class="btn btn-secondary btn-icon btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><x-ui.icon name="chevron-right" :size="16" /></a>
        @else
            <span class="btn btn-secondary btn-icon btn-sm opacity-40" aria-hidden="true"><x-ui.icon name="chevron-right" :size="16" /></span>
        @endif
    </div>
</nav>
@endif
