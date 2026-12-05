@props([
    'align' => 'right', // 'right' | 'left'
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center ' . ($align === 'left' ? 'justify-start' : 'justify-end') . ' gap-3 whitespace-nowrap']) }}>
    {{ $slot }}
</div>
