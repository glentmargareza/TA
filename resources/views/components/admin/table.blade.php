@props([
    'title' => null,
    'subtitle' => null,
    'columns' => null,      // ['title' => fn($row), 'status' => fn($row), 'fields' => [['label' => '...', 'value' => fn($row)]], 'actions' => fn($row)]
    'rows' => null,         // iterable untuk mode kartu mobile otomatis
    'mobileCards' => null,  // array alternatif: [['title' => '...', 'status' => '...', 'fields' => [...], 'actions' => '...']]
    'horizontalScroll' => false, // true untuk tabel keuangan yang tetap tabel geser horizontal di mobile
    'tableClass' => 'w-full text-left text-xs min-w-[680px] tabular-nums',
    'tbodyId' => null,
    'emptyText' => 'Belum ada data.',
])

@php
    $resolvedTableClass = str_contains($tableClass, 'tabular-nums') ? $tableClass : ($tableClass . ' tabular-nums');
    $hasMobileMode = ($columns && $rows !== null) || $mobileCards !== null || isset($mobile);
    $resolvedCards = [];
    if ($mobileCards !== null) {
        $resolvedCards = $mobileCards;
    } elseif ($columns && $rows !== null) {
        foreach ($rows as $row) {
            $fields = [];
            foreach (($columns['fields'] ?? []) as $f) {
                $val = is_callable($f['value'] ?? null) ? ($f['value'])($row) : ($row->{$f['key'] ?? ''} ?? '-');
                $fields[] = ['label' => $f['label'] ?? '', 'value' => $val];
            }
            $resolvedCards[] = [
                'title'   => is_callable($columns['title'] ?? null) ? ($columns['title'])($row) : ($row->{$columns['titleKey'] ?? 'id'} ?? ''),
                'status'  => is_callable($columns['status'] ?? null) ? ($columns['status'])($row) : '',
                'fields'  => $fields,
                'actions' => is_callable($columns['actions'] ?? null) ? ($columns['actions'])($row) : '',
            ];
        }
    }
@endphp

<div {{ $attributes->merge(['class' => ($hasMobileMode ? 'lg:bg-white lg:rounded-3xl lg:border lg:border-wukirsari-border/80 lg:shadow-xs lg:overflow-hidden' : 'bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden') . ' transition-opacity aria-busy:opacity-60 aria-busy:pointer-events-none']) }}>
    @if($title || isset($headerActions))
    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $hasMobileMode ? 'bg-white rounded-2xl border border-wukirsari-border/80 shadow-2xs mb-3 lg:mb-0 lg:rounded-none lg:border-0 lg:border-b lg:border-wukirsari-border lg:bg-wukirsari-cream/50 lg:shadow-none' : 'border-b border-wukirsari-border bg-wukirsari-cream/50' }}">
        <div>
            @if($title)
            <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display tracking-tight">{{ $title }}</h2>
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

    @if($hasMobileMode)
    <!-- Mode Kartu Mobile & Tablet (< 1024px) -->
    <div class="lg:hidden space-y-3">
        @if(isset($mobile))
            {{ $mobile }}
        @else
            @forelse($resolvedCards as $card)
            <div class="p-4 space-y-2.5 bg-white rounded-2xl border border-wukirsari-border shadow-2xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="font-bold text-sm text-merapiText-primary min-w-0">{!! $card['title'] !!}</div>
                    @if(!empty($card['status']))
                    <div class="shrink-0">{!! $card['status'] !!}</div>
                    @endif
                </div>
                @if(!empty($card['fields']))
                <div class="space-y-1 text-xs text-merapiText-secondary">
                    @foreach($card['fields'] as $field)
                    <div class="flex items-baseline justify-between gap-2">
                        @if(!empty($field['label']))
                        <span class="text-merapiText-muted shrink-0">{{ $field['label'] }}:</span>
                        @endif
                        <span class="text-merapiText-primary font-medium text-right min-w-0 break-words">{!! $field['value'] !!}</span>
                    </div>
                    @endforeach
                </div>
                @endif
                @if(!empty($card['actions']))
                <div class="flex items-center justify-end pt-1">
                    {!! $card['actions'] !!}
                </div>
                @endif
            </div>
            @empty
            <div class="py-10 px-4 text-center text-xs text-merapiText-muted">{{ $emptyText }}</div>
            @endforelse
        @endif
    </div>
    @endif

    <!-- Tabel Desktop (atau Tabel Geser Horizontal untuk Laporan Keuangan) -->
    <div class="{{ $hasMobileMode ? 'hidden lg:block overflow-x-auto' : ($horizontalScroll ? '' : 'overflow-x-auto') }}">
        @if($horizontalScroll)
        <div class="overflow-x-auto" data-scroll="table">
            <table class="{{ $resolvedTableClass }}">
                @if(isset($head))
                <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs border-b border-wukirsari-border select-none">
                    {{ $head }}
                </thead>
                @endif
                <tbody @if($tbodyId) id="{{ $tbodyId }}" @endif class="divide-y divide-wukirsari-border text-merapiText-primary">
                    {{ $slot }}
                </tbody>
                @if(isset($foot))
                <tfoot>{{ $foot }}</tfoot>
                @endif
            </table>
        </div>
        <div data-table-scroll-hint="true" class="hidden px-4 py-2 border-t border-wukirsari-border/70 bg-wukirsari-cream/40 text-xs text-merapiText-secondary text-right lg:hidden">
            Geser tabel ke samping untuk melihat semua kolom
        </div>
        @else
        <table class="{{ $resolvedTableClass }}">
            @if(isset($head))
            <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs border-b border-wukirsari-border select-none">
                {{ $head }}
            </thead>
            @endif
            <tbody @if($tbodyId) id="{{ $tbodyId }}" @endif class="divide-y divide-wukirsari-border text-merapiText-primary">
                {{ $slot }}
            </tbody>
            @if(isset($foot))
            <tfoot>{{ $foot }}</tfoot>
            @endif
        </table>
        @endif
    </div>

    @if(isset($footer))
    <div class="p-4 {{ $hasMobileMode ? 'mt-3 bg-white rounded-2xl border border-wukirsari-border/80 shadow-2xs lg:mt-0 lg:rounded-none lg:border-0 lg:border-t lg:border-wukirsari-border lg:bg-wukirsari-cream/60 lg:shadow-none' : 'border-t border-wukirsari-border bg-wukirsari-cream/60' }}">
        {{ $footer }}
    </div>
    @endif
</div>
