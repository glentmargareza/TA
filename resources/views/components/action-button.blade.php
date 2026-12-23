@props([
    'type' => 'view', // 'view' | 'edit' | 'delete' | 'cancel' | 'print' | 'settle' | 'assign' | 'photo' | 'calendar' | 'toggle' | 'verify' | 'cash'
    'title' => '',
    'as' => 'button', // 'button' | 'a' | 'submit'
    'icon' => null,
])

@php
    $configs = [
        'view' => [
            'icon' => 'eye',
            'classes' => 'bg-sky-50 border-sky-200 text-sky-700 hover:bg-sky-100 hover:border-sky-300 hover:text-sky-900',
            'defaultTitle' => 'Lihat Detail',
        ],
        'edit' => [
            'icon' => 'pencil',
            'classes' => 'bg-amber-50 border-amber-200 text-amber-700 hover:bg-amber-100 hover:border-amber-300 hover:text-amber-900',
            'defaultTitle' => 'Ubah Data',
        ],
        'delete' => [
            'icon' => 'trash',
            'classes' => 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100 hover:border-rose-300 hover:text-rose-800',
            'defaultTitle' => 'Hapus Data',
        ],
        'cancel' => [
            'icon' => 'x-mark',
            'classes' => 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100 hover:border-rose-300 hover:text-rose-800',
            'defaultTitle' => 'Batalkan',
        ],
        'print' => [
            'icon' => 'printer',
            'classes' => 'bg-wukirsari-sage border-wukirsari-border text-merapiText-primary hover:bg-slate-200 hover:border-slate-400 hover:text-merapiText-primary',
            'defaultTitle' => 'Cetak',
        ],
        'settle' => [
            'icon' => 'cash',
            'classes' => 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100 hover:border-emerald-400 hover:text-emerald-950',
            'defaultTitle' => 'Pelunasan Kasir Loket',
        ],
        'assign' => [
            'icon' => 'user',
            'classes' => 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 hover:text-emerald-900',
            'defaultTitle' => 'Atur Supir / Armada',
        ],
        'photo' => [
            'icon' => 'photo',
            'classes' => 'bg-wukirsari-sage border-wukirsari-border text-wukirsari-primary hover:bg-emerald-100 hover:border-emerald-300 hover:text-wukirsari-dark',
            'defaultTitle' => 'Kelola Foto / Media',
        ],
        'calendar' => [
            'icon' => 'calendar',
            'classes' => 'bg-sky-50 border-sky-200 text-sky-800 hover:bg-sky-100 hover:border-sky-300 hover:text-sky-950',
            'defaultTitle' => 'Atur Jadwal',
        ],
        'toggle' => [
            'icon' => 'check',
            'classes' => 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 hover:text-emerald-900',
            'defaultTitle' => 'Ubah Status',
        ],
        'verify' => [
            'icon' => 'shield-check',
            'classes' => 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100 hover:border-amber-400 hover:text-amber-950',
            'defaultTitle' => 'Verifikasi Bukti Transfer',
        ],
        'cash' => [
            'icon' => 'cash',
            'classes' => 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100 hover:border-emerald-400 hover:text-emerald-950',
            'defaultTitle' => 'Terima Pembayaran Kasir',
        ],
        'download' => [
            'icon' => 'download',
            'classes' => 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 hover:text-emerald-900',
            'defaultTitle' => 'Simpan ke perangkat',
        ],
        'restore' => [
            'icon' => 'restore',
            'classes' => 'bg-amber-50 border-amber-200 text-amber-800 hover:bg-amber-100 hover:border-amber-300 hover:text-amber-950',
            'defaultTitle' => 'Restore database',
        ],
    ];

    $config = $configs[$type] ?? $configs['view'];
    $iconName = $icon ?? $config['icon'];
    $tooltip = $title ?: $config['defaultTitle'];
    $baseClasses = 'btn-icon p-1.5 rounded-xl border text-sm font-semibold shadow-2xs transition-colors cursor-pointer inline-flex items-center justify-center shrink-0 ' . $config['classes'];
@endphp

@if($as === 'a')
    <a title="{{ $tooltip }}" aria-label="{{ $tooltip }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        <x-icon :name="$iconName" class="w-4 h-4 shrink-0" />
    </a>
@elseif($as === 'submit')
    <button type="submit" title="{{ $tooltip }}" aria-label="{{ $tooltip }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        <x-icon :name="$iconName" class="w-4 h-4 shrink-0" />
    </button>
@else
    <button type="button" title="{{ $tooltip }}" aria-label="{{ $tooltip }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        <x-icon :name="$iconName" class="w-4 h-4 shrink-0" />
    </button>
@endif
