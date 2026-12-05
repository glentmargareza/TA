@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'maxWidth' => null,
])

<header {{ $attributes->merge(['class' => 'bg-white border-b border-wukirsari-border px-4 sm:px-8 py-4 sm:py-5 sticky top-0 z-20 shadow-2xs']) }}>
    <div class="{{ $maxWidth ? $maxWidth . ' mx-auto w-full' : 'w-full' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl sm:text-[30px] font-black text-merapiText-primary tracking-tight font-display">
                    {{ $title }}
                </h1>
                @if($badge)
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase tracking-wide">
                    {{ $badge }}
                </span>
                @endif
            </div>
            @if($subtitle)
            <p class="text-xs text-merapiText-secondary mt-0.5">
                {{ $subtitle }}
            </p>
            @endif
        </div>

        @if(isset($actions))
        <div class="flex items-center gap-2.5 flex-wrap">
            {{ $actions }}
        </div>
        @endif
    </div>
</header>
