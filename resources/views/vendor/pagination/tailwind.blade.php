@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}">

        <div class="flex gap-2 items-center justify-between sm:hidden">

            @if ($paginator->onFirstPage())
                <span class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed leading-5 rounded-xl">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-merapiText-primary bg-white border border-wukirsari-border leading-5 rounded-xl hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-merapiText-primary bg-white border border-wukirsari-border leading-5 rounded-xl hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="min-h-10 min-w-10 inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed leading-5 rounded-xl">
                    {!! __('pagination.next') !!}
                </span>
            @endif

        </div>

        <div class="hidden sm:flex-1 sm:flex sm:gap-2 sm:items-center sm:justify-between">

            <div>
                <p class="text-sm text-merapiText-secondary leading-5">
                    {!! __('Showing') !!}
                    @if ($paginator->firstItem())
                        <span class="font-medium text-merapiText-primary">{{ $paginator->firstItem() }}</span>
                        {!! __('to') !!}
                        <span class="font-medium text-merapiText-primary">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    {!! __('of') !!}
                    <span class="font-medium text-merapiText-primary">{{ $paginator->total() }}</span>
                    {!! __('results') !!}
                </p>
            </div>

            <div>
                <span class="inline-flex items-center gap-1 rtl:flex-row-reverse">

                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                            <span class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-2.5 text-sm font-semibold text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed rounded-xl leading-5" aria-hidden="true">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-2.5 text-sm font-semibold text-merapiText-secondary bg-white border border-wukirsari-border rounded-xl leading-5 hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150" aria-label="{{ __('pagination.previous') }}">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        {{-- "Three Dots" Separator --}}
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-3.5 rounded-xl text-sm font-semibold text-merapiText-secondary bg-white border border-wukirsari-border cursor-default leading-5">{{ $element }}</span>
                            </span>
                        @endif

                        {{-- Array Of Links --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-3.5 rounded-xl text-sm font-semibold text-white bg-wukirsari-primary border border-wukirsari-primary cursor-default leading-5">{{ $page }}</span>
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-3.5 rounded-xl text-sm font-semibold text-merapiText-secondary bg-white border border-wukirsari-border leading-5 hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-2.5 rounded-xl text-sm font-semibold text-merapiText-secondary bg-white border border-wukirsari-border rounded-xl leading-5 hover:text-wukirsari-primary hover:bg-wukirsari-cream focus:outline-none focus:ring ring-wukirsari-primary/30 transition ease-in-out duration-150" aria-label="{{ __('pagination.next') }}">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                            <span class="min-h-10 min-w-10 sm:min-h-0 sm:min-w-0 sm:h-9 inline-flex items-center justify-center px-2.5 rounded-xl text-sm font-semibold text-merapiText-muted bg-white border border-wukirsari-border cursor-not-allowed rounded-xl leading-5" aria-hidden="true">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
