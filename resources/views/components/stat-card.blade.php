@props([
    'label' => null,
    'title' => null,
    'value',
    'subtext' => null,
    'unit' => null,
    'trend' => null, // e.g. ['type' => 'up', 'value' => '+15%'] or number
    'icon' => null,  // icon name string or slot
    'iconWrapper' => null,
    'variant' => null, // 'emerald' | 'sky' | 'amber' | 'indigo' | 'rose' | 'slate'
])

@php
    $cardLabel = $label ?? $title ?? '';
    
    $variantWrappers = [
        'emerald' => 'bg-emerald-100 text-emerald-800',
        'sky'     => 'bg-sky-100 text-sky-800',
        'blue'    => 'bg-sky-100 text-sky-800',
        'amber'   => 'bg-amber-100 text-amber-800',
        'indigo'  => 'bg-indigo-100 text-indigo-800',
        'purple'  => 'bg-purple-100 text-purple-800',
        'rose'    => 'bg-rose-100 text-rose-800',
        'red'     => 'bg-rose-100 text-rose-800',
        'slate'   => 'bg-wukirsari-sage text-merapiText-primary',
    ];

    $resolvedWrapper = $iconWrapper ?? ($variant ? ($variantWrappers[$variant] ?? 'bg-emerald-50 text-emerald-800') : 'bg-emerald-50 text-emerald-800');
@endphp

<div {{ $attributes->merge(['class' => 'bg-white p-4 sm:p-5 rounded-3xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex items-center justify-between min-w-0 transition-all hover:shadow-sm']) }}>
    <div class="min-w-0 flex-1">
        <span class="text-xs sm:text-xs font-semibold text-merapiText-secondary block truncate">{{ $cardLabel }}</span>
        <div class="flex items-baseline gap-1 mt-0.5 sm:mt-1 tabular-nums">
            <span class="text-xl sm:text-2xl md:text-3xl font-extrabold text-merapiText-primary tracking-tight font-display tabular-nums">
                {{ $value }}
            </span>
            @if($unit)
            <span class="text-xs sm:text-xs font-normal text-merapiText-muted tabular-nums">{{ $unit }}</span>
            @endif
        </div>

        @if($subtext)
        <span class="inline-flex items-center gap-1 text-xs text-xs text-merapiText-secondary font-medium mt-1 truncate tabular-nums">
            {{ $subtext }}
        </span>
        @endif
    </div>

    @if($icon || isset($iconSlot))
    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-lg {{ $resolvedWrapper }} flex items-center justify-center shrink-0 ml-3 shadow-2xs">
        @if($icon)
            <x-icon :name="$icon" class="w-5 h-5 sm:w-6 sm:h-6" />
        @else
            {{ $iconSlot }}
        @endif
    </div>
    @endif
</div>
