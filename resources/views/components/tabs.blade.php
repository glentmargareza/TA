@props([
    'label' => 'Navigasi tab',
])

<div class="relative">
    <div {{ $attributes->merge([
        'role' => 'tablist',
        'aria-label' => $label,
        'data-scroll' => 'tabs',
        'class' => 'bg-white p-1.5 rounded-2xl border border-wukirsari-border shadow-2xs flex items-center gap-1 overflow-x-auto no-scrollbar scroll-smooth',
    ]) }}>
        {{ $slot }}
    </div>
</div>
