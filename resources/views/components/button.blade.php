@props([
    'variant' => 'primary', // 'primary' | 'secondary' | 'danger' | 'ghost'
    'size' => 'md',         // 'lg' | 'md' | 'sm'
    'as' => 'button',       // 'button' | 'submit' | 'a'
    'loadingText' => null,
])

@php
    $sizeClasses = match ($size) {
        'lg' => 'btn-lg px-6 rounded-2xl',
        'sm' => 'btn-sm px-3.5 rounded-xl',
        default => 'btn-md px-5 rounded-xl',
    };

    $variantClasses = match ($variant) {
        'secondary' => 'border border-wukirsari-border bg-white text-merapiText-primary hover:bg-wukirsari-sage',
        'danger' => 'bg-rose-600 hover:bg-rose-700 text-white shadow-xs',
        'ghost' => 'text-merapiText-secondary hover:bg-wukirsari-sage hover:text-merapiText-primary',
        default => 'bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs',
    };

    $classes = 'inline-flex items-center justify-center gap-2 transition-colors whitespace-nowrap shrink-0 ' . $sizeClasses . ' ' . $variantClasses;
@endphp

@if($as === 'a')
    <a {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $as === 'submit' ? 'submit' : 'button' }}"
        @if($loadingText) data-loading-text="{{ $loadingText }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        {{ $slot }}
    </button>
@endif
