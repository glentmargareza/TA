@props([
    'align' => 'right', // 'right' | 'left'
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center ' . ($align === 'left' ? 'justify-start' : 'justify-end') . ' gap-2 whitespace-nowrap']) }}>
    {{ $slot }}

    @if(isset($more) && trim((string) $more) !== '')
        <div class="relative inline-flex" data-action-menu>
            <button type="button"
                    data-action-menu-trigger
                    aria-haspopup="menu"
                    aria-expanded="false"
                    aria-label="Aksi lainnya"
                    title="Aksi lainnya"
                    class="btn-icon p-1.5 rounded-xl border border-wukirsari-border bg-white text-merapiText-secondary hover:bg-wukirsari-sage hover:text-merapiText-primary shadow-2xs transition-colors cursor-pointer inline-flex items-center justify-center shrink-0">
                <x-icon name="dots-vertical" class="w-4 h-4 shrink-0" />
            </button>
            <div data-action-menu-panel
                 role="menu"
                 class="hidden fixed z-[9990] min-w-[200px] rounded-2xl border border-wukirsari-border bg-white p-1.5 shadow-xl text-left">
                {{ $more }}
            </div>
        </div>
    @endif
</div>

@if(isset($more) && trim((string) $more) !== '')
@once('admin-action-menu-script')
<script>
(function () {
    'use strict';

    let openPanel = null;
    let openTrigger = null;

    function closeMenu() {
        if (openPanel) openPanel.classList.add('hidden');
        if (openTrigger) openTrigger.setAttribute('aria-expanded', 'false');
        openPanel = null;
        openTrigger = null;
    }

    function positionMenu(trigger, panel) {
        const rect = trigger.getBoundingClientRect();
        panel.style.visibility = 'hidden';
        panel.classList.remove('hidden');
        const panelRect = panel.getBoundingClientRect();
        const gap = 6;
        let top = rect.bottom + gap;
        if (top + panelRect.height > window.innerHeight - 8) {
            top = Math.max(8, rect.top - panelRect.height - gap);
        }
        let left = rect.right - panelRect.width;
        if (left < 8) left = 8;
        if (left + panelRect.width > window.innerWidth - 8) {
            left = window.innerWidth - panelRect.width - 8;
        }
        panel.style.top = top + 'px';
        panel.style.left = left + 'px';
        panel.style.visibility = '';
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-action-menu-trigger]');
        if (trigger) {
            e.preventDefault();
            e.stopPropagation();
            const wrap = trigger.closest('[data-action-menu]');
            const panel = wrap ? wrap.querySelector('[data-action-menu-panel]') : null;
            if (!panel) return;
            const isSame = openPanel === panel;
            closeMenu();
            if (!isSame) {
                positionMenu(trigger, panel);
                trigger.setAttribute('aria-expanded', 'true');
                openPanel = panel;
                openTrigger = trigger;
            }
            return;
        }
        if (openPanel && !openPanel.contains(e.target)) {
            closeMenu();
        } else if (openPanel && e.target.closest('[data-action-menu-panel] button, [data-action-menu-panel] a')) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && openPanel) {
            const trigger = openTrigger;
            closeMenu();
            if (trigger) trigger.focus();
        }
    });

    window.addEventListener('resize', closeMenu);
    window.addEventListener('scroll', closeMenu, true);
})();
</script>
@endonce
@endif
