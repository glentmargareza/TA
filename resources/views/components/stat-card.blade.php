@props([
    'label' => null,
    'title' => null,
    'value',
    'subtext' => null,
    'unit' => null,
    'trend' => null, // e.g. ['type' => 'up', 'value' => '+15%'] or number
    'delta' => null, // numeric percent change
    'lowerIsBetter' => false,
    'sparkline' => null, // 'up' | 'down' | null
    'icon' => null,  // icon name string or slot
    'iconWrapper' => null,
    'variant' => null, // 'emerald' | 'sky' | 'amber' | 'indigo' | 'rose' | 'slate'
    'valueClass' => null,
])

@php
    $cardLabel = $label ?? $title ?? '';
    
    $variantWrappers = [
        'emerald' => 'bg-emerald-100 text-emerald-800',
        'sky'     => 'bg-sky-100 text-sky-800',
        'blue'    => 'bg-sky-100 text-sky-800',
        'amber'   => 'bg-amber-100 text-amber-800',
        'indigo'  => 'bg-wukirsari-sage text-wukirsari-primary',
        'purple'  => 'bg-wukirsari-sage text-wukirsari-primary',
        'rose'    => 'bg-rose-100 text-rose-800',
        'red'     => 'bg-rose-100 text-rose-800',
        'slate'   => 'bg-wukirsari-sage text-merapiText-primary',
    ];

    $resolvedWrapper = $iconWrapper ?? ($variant ? ($variantWrappers[$variant] ?? 'bg-emerald-50 text-emerald-800') : 'bg-emerald-50 text-emerald-800');

    $hasDelta = $delta !== null;
    $deltaNum = $hasDelta ? (int) $delta : 0;
    $isUp = $deltaNum >= 0;
    $isGood = $lowerIsBetter ? ($deltaNum <= 0) : ($deltaNum >= 0);
    $deltaBadgeClass = $isGood
        ? 'bg-emerald-100 text-emerald-800 border-emerald-200/60'
        : 'bg-rose-100 text-rose-800 border-rose-200/60';
    $deltaArrow = $isUp ? '↑' : '↓';
    $deltaFormatted = $isUp ? ('+' . $deltaNum . '%') : ($deltaNum . '%');
    $sparkColorClass = $isGood ? 'text-emerald-700/50' : 'text-rose-400/60';
    $sparkPath = ($sparkline === 'down' || (!$sparkline && !$isUp))
        ? 'M0 6 C 30 10, 50 16, 80 18'
        : 'M0 16 C 30 18, 50 8, 80 6';
@endphp

@if($hasDelta)
<div {{ $attributes->merge(['class' => 'bg-white p-3.5 sm:p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs hover:shadow-md transition-all relative overflow-hidden flex flex-col justify-between min-w-0']) }}>
    <div class="min-w-0">
        <div class="flex items-center justify-between mb-2 sm:mb-3">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold border tabular-nums {{ $deltaBadgeClass }}">
                {{ $deltaArrow }} {{ $deltaFormatted }}
            </span>
        </div>
        <span class="text-2xl sm:text-3xl font-extrabold text-merapiText-primary block tracking-tight font-display tabular-nums leading-tight sm:hidden">
            {{ $value }}
        </span>
        <span class="text-xs font-semibold text-merapiText-secondary block mt-1 sm:mt-0 truncate">{{ $cardLabel }}</span>
        <span class="hidden sm:block text-3xl font-extrabold text-merapiText-primary mt-1 tracking-tight font-display tabular-nums">
            {{ $value }}
        </span>
    </div>
    <div class="mt-3 sm:mt-4 pt-2 border-t border-wukirsari-border flex items-center justify-between gap-2 min-w-0">
        @if($subtext)
        <span class="text-xs text-merapiText-muted truncate tabular-nums">{{ $subtext }}</span>
        @endif
        <svg class="w-10 sm:w-16 h-4 sm:h-5 shrink-0 {{ $sparkColorClass }}" viewBox="0 0 80 20" fill="none" aria-hidden="true">
            <path d="{{ $sparkPath }}" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
        </svg>
    </div>
</div>
@else
<div {{ $attributes->merge(['class' => 'bg-white p-4 sm:p-5 rounded-3xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex items-center justify-between min-w-0 transition-all hover:shadow-sm']) }}>
    <div class="min-w-0 flex-1">
        <span class="text-xs sm:text-xs font-semibold text-merapiText-secondary block truncate">{{ $cardLabel }}</span>
        <div class="flex items-baseline gap-1 mt-0.5 sm:mt-1 tabular-nums">
            <span class="{{ $valueClass ?? 'text-xl sm:text-2xl md:text-3xl' }} font-extrabold text-merapiText-primary tracking-tight font-display tabular-nums">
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
@endif
