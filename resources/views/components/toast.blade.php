{{--
    Komponen Toast Pop-up Reusable
    Menangani session flash ('success', 'error', 'warning', 'info')
    serta menyediakan fungsi global JS window.showToast(message, type, duration)
--}}
<div id="global-toast-container" class="fixed top-6 left-1/2 -translate-x-1/2 z-[9999] pointer-events-none flex flex-col items-center gap-3 max-w-[92vw] sm:max-w-md w-full px-4 select-none">
    @php
        $flashTypes = [
            'success' => [
                'icon' => 'check',
                'role' => 'status',
                'autoDismiss' => true,
                'border' => 'border-emerald-200',
                'iconWrapper' => 'bg-emerald-100 text-emerald-700 ring-4 ring-emerald-50',
                'titleColor' => 'text-emerald-800',
                'barColor' => 'bg-emerald-700',
                'title' => 'Berhasil',
            ],
            'error' => [
                'icon' => 'x-mark',
                'role' => 'alert',
                'autoDismiss' => false,
                'border' => 'border-rose-200',
                'iconWrapper' => 'bg-rose-100 text-rose-700 ring-4 ring-rose-50',
                'titleColor' => 'text-rose-800',
                'barColor' => 'bg-rose-600',
                'title' => 'Gagal',
            ],
            'warning' => [
                'icon' => 'warning',
                'role' => 'alert',
                'autoDismiss' => true,
                'border' => 'border-amber-200',
                'iconWrapper' => 'bg-amber-100 text-amber-700 ring-4 ring-amber-50',
                'titleColor' => 'text-amber-800',
                'barColor' => 'bg-amber-600',
                'title' => 'Perhatian',
            ],
            'info' => [
                'icon' => 'info',
                'role' => 'status',
                'autoDismiss' => true,
                'border' => 'border-sky-200',
                'iconWrapper' => 'bg-sky-100 text-sky-700 ring-4 ring-sky-50',
                'titleColor' => 'text-sky-800',
                'barColor' => 'bg-sky-600',
                'title' => 'Informasi',
            ],
        ];
    @endphp

    @foreach ($flashTypes as $type => $config)
        @if (session($type))
            <div class="toast-card pointer-events-auto w-full bg-white rounded-3xl border shadow-lg overflow-hidden transform translate-y-0 opacity-100 scale-100 transition-[transform,opacity] duration-300 {{ $config['border'] }}"
                 role="{{ $config['role'] }}"
                 data-toast-type="{{ $type }}"
                 data-auto-dismiss="{{ $config['autoDismiss'] ? '1' : '0' }}">
                <div class="p-3.5 sm:p-4 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-lg {{ $config['iconWrapper'] }} flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon :name="$config['icon']" class="w-5 h-5 shrink-0" />
                    </div>

                    <div class="flex-1 min-w-0 h-auto pt-0.5 flex flex-col gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold {{ $config['titleColor'] }}">{{ $config['title'] }}</span>
                            <span class="text-xs text-merapiText-muted font-medium">Baru saja</span>
                        </div>
                        <p class="text-xs font-semibold text-merapiText-primary leading-snug break-words">
                            {{ session($type) }}
                        </p>
                    </div>

                    <button type="button"
                            onclick="dismissToast(this.closest('.toast-card'))"
                            class="w-11 h-11 sm:w-9 sm:h-9 rounded-lg inline-flex items-center justify-center text-merapiText-muted hover:text-merapiText-primary hover:bg-wukirsari-sage transition-colors shrink-0 -mr-1 -mt-1 cursor-pointer"
                            aria-label="Tutup notifikasi">
                        <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                    </button>
                </div>

                @if($config['autoDismiss'])
                <div class="h-1 w-full bg-wukirsari-sage overflow-hidden">
                    <div class="toast-progress-bar h-full w-full origin-left {{ $config['barColor'] }} motion-reduce:animate-none" style="animation: toastProgressBar 3800ms linear forwards;"></div>
                </div>
                @endif
            </div>
        @endif
    @endforeach

    {{-- Fallback jika terdapat validation error redirect back tanpa session('error') --}}
    @if (!empty($errors) && $errors->any() && !session('error'))
        <div class="toast-card pointer-events-auto w-full bg-white rounded-3xl border shadow-lg overflow-hidden transform translate-y-0 opacity-100 scale-100 transition-[transform,opacity] duration-300 {{ $flashTypes['error']['border'] }}"
             role="alert"
             data-toast-type="error"
             data-auto-dismiss="0">
            <div class="p-3.5 sm:p-4 flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-lg {{ $flashTypes['error']['iconWrapper'] }} flex items-center justify-center shrink-0" aria-hidden="true">
                    <x-icon :name="$flashTypes['error']['icon']" class="w-5 h-5 shrink-0" />
                </div>

                <div class="flex-1 min-w-0 h-auto pt-0.5 flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold {{ $flashTypes['error']['titleColor'] }}">Gagal Validasi</span>
                        <span class="text-xs text-merapiText-muted font-medium">Baru saja</span>
                    </div>
                    <p class="text-xs font-semibold text-merapiText-primary leading-snug break-words">
                        {{ $errors->first() }}
                    </p>
                </div>

                <button type="button"
                        onclick="dismissToast(this.closest('.toast-card'))"
                        class="w-11 h-11 sm:w-9 sm:h-9 rounded-lg inline-flex items-center justify-center text-merapiText-muted hover:text-merapiText-primary hover:bg-wukirsari-sage transition-colors shrink-0 -mr-1 -mt-1 cursor-pointer"
                        aria-label="Tutup notifikasi">
                    <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                </button>
            </div>
        </div>
    @endif
</div>

<style>
    @keyframes toastProgressBar {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }
    @keyframes toastSpringIn {
        0% { transform: translateY(-26px) scale(0.92); opacity: 0; }
        65% { transform: translateY(4px) scale(1.015); opacity: 1; }
        100% { transform: translateY(0) scale(1); opacity: 1; }
    }
    .toast-card {
        animation: toastSpringIn 420ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
        transition: transform 350ms cubic-bezier(0.16, 1, 0.3, 1), opacity 350ms cubic-bezier(0.16, 1, 0.3, 1);
    }
    .toast-card:hover .toast-progress-bar {
        animation-play-state: paused !important;
    }
</style>

<script>
    function dismissToast(toastEl) {
        if (!toastEl) return;
        toastEl.classList.remove('translate-y-0', 'opacity-100', 'scale-100');
        toastEl.classList.add('-translate-y-4', 'opacity-0', 'scale-95');
        setTimeout(() => {
            if (toastEl && toastEl.parentElement) toastEl.remove();
        }, 320);
    }

    // Auto-dismiss hanya untuk toast non-error
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.toast-card').forEach(function (card) {
            if (card.dataset.autoDismiss === '0') return;
            let timeoutId = setTimeout(function () { dismissToast(card); }, 3800);
            card.addEventListener('mouseenter', () => clearTimeout(timeoutId));
            card.addEventListener('mouseleave', () => {
                timeoutId = setTimeout(() => dismissToast(card), 1500);
            });
        });
    });

    // Helper JS Global: window.showToast("Pesan", "success", 3800)
    window.showToast = function (message, type = 'success', duration = 3800) {
        const container = document.getElementById('global-toast-container');
        if (!container) return;

        const typeConfigs = {
            success: {
                role: 'status',
                autoDismiss: true,
                border: 'border-emerald-200',
                iconWrapper: 'bg-emerald-100 text-emerald-700 ring-4 ring-emerald-50',
                titleColor: 'text-emerald-800',
                barColor: 'bg-emerald-700',
                title: 'Berhasil',
                iconSvg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>'
            },
            error: {
                role: 'alert',
                autoDismiss: false,
                border: 'border-rose-200',
                iconWrapper: 'bg-rose-100 text-rose-700 ring-4 ring-rose-50',
                titleColor: 'text-rose-800',
                barColor: 'bg-rose-600',
                title: 'Gagal',
                iconSvg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>'
            },
            warning: {
                role: 'alert',
                autoDismiss: true,
                border: 'border-amber-200',
                iconWrapper: 'bg-amber-100 text-amber-700 ring-4 ring-amber-50',
                titleColor: 'text-amber-800',
                barColor: 'bg-amber-600',
                title: 'Perhatian',
                iconSvg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>'
            },
            info: {
                role: 'status',
                autoDismiss: true,
                border: 'border-sky-200',
                iconWrapper: 'bg-sky-100 text-sky-700 ring-4 ring-sky-50',
                titleColor: 'text-sky-800',
                barColor: 'bg-sky-600',
                title: 'Informasi',
                iconSvg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'
            }
        };

        const cfg = typeConfigs[type] || typeConfigs.info;
        const card = document.createElement('div');
        card.className = `toast-card pointer-events-auto w-full bg-white rounded-3xl border shadow-lg overflow-hidden transform translate-y-0 opacity-100 scale-100 transition-[transform,opacity] duration-300 ${cfg.border}`;
        card.setAttribute('role', cfg.role);

        const progressHtml = cfg.autoDismiss
            ? `<div class="h-1 w-full bg-wukirsari-sage overflow-hidden"><div class="toast-progress-bar h-full w-full origin-left ${cfg.barColor}" style="animation: toastProgressBar ${duration}ms linear forwards;"></div></div>`
            : '';

        card.innerHTML = `
            <div class="p-3.5 sm:p-4 flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-lg ${cfg.iconWrapper} flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">${cfg.iconSvg}</svg>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-xs font-bold ${cfg.titleColor}">${cfg.title}</span>
                        <span class="text-xs text-merapiText-muted font-medium">Baru saja</span>
                    </div>
                    <p class="toast-message text-xs font-semibold text-merapiText-primary leading-snug break-words"></p>
                </div>
                <button type="button" onclick="dismissToast(this.closest('.toast-card'))" aria-label="Tutup notifikasi" class="w-11 h-11 sm:w-9 sm:h-9 rounded-lg inline-flex items-center justify-center text-merapiText-muted hover:text-merapiText-primary hover:bg-wukirsari-sage transition-colors shrink-0 -mr-1 -mt-1 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            ${progressHtml}
        `;

        const msgEl = card.querySelector('.toast-message');
        if (msgEl) {
            msgEl.textContent = String(message ?? '');
        }

        container.appendChild(card);

        if (cfg.autoDismiss) {
            let timeoutId = setTimeout(() => dismissToast(card), duration);
            card.addEventListener('mouseenter', () => clearTimeout(timeoutId));
            card.addEventListener('mouseleave', () => {
                timeoutId = setTimeout(() => dismissToast(card), 1500);
            });
        }
    };
</script>
