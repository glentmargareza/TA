@props([
    'id',
    'title' => null,
    'subtitle' => null,
    'size' => 'md', // 'sm' | 'md' | 'lg' | 'xl'
    'closeHandler' => null,
])

@php
    $maxWidth = match ($size) {
        'sm' => 'max-w-md',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        default => 'max-w-lg',
    };
    $titleId = $id . 'Title';
    $closeExpr = $closeHandler ?: "document.getElementById('{$id}')?.classList.add('hidden')";
@endphp

<div id="{{ $id }}"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $titleId }}"
     onclick="if (event.target === this) { {{ $closeExpr }}; }"
     {{ $attributes->merge(['class' => 'fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4 hidden']) }}>
    <div class="bg-white rounded-3xl {{ $maxWidth }} w-full max-h-[90dvh] flex flex-col shadow-2xl border border-wukirsari-border overflow-hidden">
        @if($title || isset($header))
        <div class="px-5 py-4 sm:px-6 border-b border-wukirsari-border flex items-start justify-between gap-3 shrink-0 bg-wukirsari-cream/50">
            <div class="min-w-0">
                @if(isset($header))
                    {{ $header }}
                @else
                    <h2 id="{{ $titleId }}" class="text-base sm:text-lg font-bold text-merapiText-primary font-display tracking-tight">{{ $title }}</h2>
                    @if($subtitle)
                        <p class="text-xs text-merapiText-secondary mt-0.5">{{ $subtitle }}</p>
                    @endif
                @endif
            </div>
            <button type="button"
                    data-modal-close
                    onclick="{{ $closeExpr }}"
                    aria-label="Tutup modal"
                    title="Tutup"
                    class="btn-icon -mr-1.5 -mt-1 rounded-xl text-merapiText-muted hover:text-merapiText-primary hover:bg-wukirsari-sage inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
            </button>
        </div>
        @endif

        <div class="p-5 sm:p-6 overflow-y-auto flex-1 min-h-0">
            {{ $slot }}
        </div>

        @if(isset($footer))
        <div class="px-5 py-3.5 sm:px-6 border-t border-wukirsari-border bg-wukirsari-cream/50 flex items-center justify-end gap-2.5 shrink-0">
            {{ $footer }}
        </div>
        @endif
    </div>
</div>
