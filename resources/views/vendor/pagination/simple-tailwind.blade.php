@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed leading-5 rounded-md">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-primary bg-white border border-wukirsari-border leading-5 rounded-md hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-primary bg-white border border-wukirsari-border leading-5 rounded-md hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed leading-5 rounded-md">
                {!! __('pagination.next') !!}
            </span>
        @endif

    </nav>
@endif
