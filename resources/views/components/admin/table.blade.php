@props([
    'title' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden']) }}>
    @if($title || isset($headerActions))
    <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-slate-50 to-white">
        <div>
            @if($title)
            <h3 class="text-base font-extrabold text-merapiText-primary font-display tracking-tight">{{ $title }}</h3>
            @endif
            @if($subtitle)
            <p class="text-xs text-merapiText-secondary mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        @if(isset($headerActions))
        <div class="flex items-center gap-2">
            {{ $headerActions }}
        </div>
        @endif
    </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs min-w-[680px] tabular-nums">
            @if(isset($head))
            <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs text-xs border-b border-wukirsari-border select-none">
                {{ $head }}
            </thead>
            @endif
            <tbody class="divide-y divide-wukirsari-border text-merapiText-primary">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if(isset($footer))
    <div class="p-4 border-t border-wukirsari-border bg-wukirsari-cream/60">
        {{ $footer }}
    </div>
    @endif
</div>
