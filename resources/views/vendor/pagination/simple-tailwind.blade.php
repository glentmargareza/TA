@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed leading-5 rounded-xl">
                Sebelumnya
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-primary bg-white border border-wukirsari-border leading-5 rounded-xl hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150">
                Sebelumnya
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-primary bg-white border border-wukirsari-border leading-5 rounded-xl hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150">
                Berikutnya
            </a>
        @else
            <span class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed leading-5 rounded-xl">
                Berikutnya
            </span>
        @endif

    </nav>
@endif
