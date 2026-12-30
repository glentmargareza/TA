<!-- Google Fonts: Plus Jakarta Sans (Body/UI), Outfit (Display/Heading), Playfair Display & Caveat (Aksen) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600;700&family=Outfit:wght@500;600;700;800&family=Playfair+Display:ital,wght@0,600;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Tailwind CSS v4 (Vite Production Build) dengan Konfigurasi Token Resmi (DESIGN/STYLEGUIDE.md) -->
@vite(['resources/css/app.css', 'resources/js/app.js'])

<style>
    body {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
    }
    .font-display, h1, h2, h3, h4, h5, h6 {
        font-family: 'Outfit', 'Plus Jakarta Sans', sans-serif;
        letter-spacing: -0.015em;
    }
    .font-accent {
        font-family: 'Playfair Display', serif;
    }
    .font-script {
        font-family: 'Caveat', cursive;
    }
    table td .font-display,
    table td.font-display {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
    }
    .btn-lg {
        min-height: 52px;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
        font-size: 16px;
        font-weight: 600;
    }
    .btn-md {
        min-height: 44px;
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
        font-size: 14px;
        font-weight: 600;
    }
    .btn-sm {
        min-height: 44px;
        font-size: 14px;
        font-weight: 600;
    }
    @media (min-width: 640px) {
        .btn-sm {
            min-height: 36px;
        }
    }
    .btn-icon {
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        font-size: 14px;
        font-weight: 600;
    }
    @media (min-width: 640px) {
        .btn-icon {
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
        }
    }
    .money {
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    a[href],
    button:not(:disabled),
    summary,
    select:not(:disabled),
    label[for],
    input[type="checkbox"]:not(:disabled),
    input[type="radio"]:not(:disabled),
    [role="button"]:not([aria-disabled="true"]),
    [role="tab"]:not([aria-disabled="true"]),
    [role="switch"]:not([aria-disabled="true"]) {
        cursor: pointer;
    }
    button:disabled,
    input:disabled,
    select:disabled,
    textarea:disabled,
    [aria-disabled="true"] {
        cursor: not-allowed;
        opacity: 0.58;
    }
    [aria-busy="true"] {
        cursor: wait;
    }
    button:active:not(:disabled),
    a[href].btn-lg:active,
    a[href].btn-md:active,
    a[href].btn-sm:active,
    a[href].btn-icon:active {
        transform: scale(0.98);
    }
    @media (prefers-reduced-motion: reduce) {
        button:active:not(:disabled),
        a[href].btn-lg:active,
        a[href].btn-md:active,
        a[href].btn-sm:active,
        a[href].btn-icon:active {
            transform: none;
        }
    }
    input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([type="file"]):not(.sr-only),
    select,
    textarea {
        border-color: #5C6B5F;
    }
    a:focus-visible,
    button:focus-visible,
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible,
    summary:focus-visible,
    [tabindex]:focus-visible,
    [role="tab"]:focus-visible,
    [role="radio"]:focus-visible,
    [role="button"]:focus-visible {
        outline: 2px solid #1E3F20;
        outline-offset: 2px;
    }
    .bg-wukirsari-dark a:focus-visible,
    .bg-wukirsari-dark button:focus-visible,
    footer a:focus-visible,
    footer button:focus-visible,
    aside#adminSidebar a:focus-visible,
    aside#adminSidebar button:focus-visible {
        outline: 2px solid #6EE7B7;
        outline-offset: 2px;
    }
    @media (prefers-reduced-motion: reduce) {
        html {
            scroll-behavior: auto !important;
        }
        .animate-pulse,
        .animate-bounce,
        .animate-ping,
        .laser-line,
        .toast-card,
        .toast-progress-bar {
            animation: none !important;
        }
        .hero-slide {
            transition: none !important;
        }
    }
    @media (max-width: 639px) {
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]):not(.sr-only),
        select:not([data-wukirsari-native]),
        textarea {
            min-height: 44px;
            font-size: 16px !important;
        }
    }
    .wukirsari-select-wrap {
        position: relative;
        max-width: 100%;
        min-width: 0;
    }
    .wukirsari-select-native {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        pointer-events: none;
        margin: 0;
    }
    [data-wukirsari-select-trigger] {
        min-height: 44px;
    }
    @media (min-width: 640px) {
        [data-wukirsari-select-trigger] {
            min-height: 36px;
        }
    }
    [data-wukirsari-select-trigger][aria-expanded="true"] [data-select-chevron] {
        transform: rotate(180deg);
    }
    @media (prefers-reduced-motion: reduce) {
        [data-select-chevron] {
            transition: none !important;
        }
    }
    html.modal-open,
    body.modal-open {
        overflow: hidden !important;
        overscroll-behavior: none;
    }
    [data-modal-card] {
        max-height: 90dvh;
    }
    [data-modal-body] {
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
    [data-modal-footer] {
        padding-bottom: max(0.875rem, env(safe-area-inset-bottom));
    }
    @media (max-width: 639px) {
        [role="dialog"]:not(#modalReceiptLightbox):not(#globalCustomConfirmModal):not([data-modal-centered]) {
            align-items: flex-end !important;
            padding: 0 !important;
        }
        [role="dialog"]:not(#modalReceiptLightbox):not(#globalCustomConfirmModal):not([data-modal-centered]) > [data-modal-card] {
            width: 100% !important;
            max-width: 100% !important;
            max-height: 90dvh !important;
            border-bottom-left-radius: 0 !important;
            border-bottom-right-radius: 0 !important;
            border-top-left-radius: 1.5rem !important;
            border-top-right-radius: 1.5rem !important;
            border-bottom-width: 0 !important;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
        }
        [role="dialog"][data-modal-centered] {
            padding: 0.75rem !important;
        }
        [role="dialog"][data-modal-centered] > [data-modal-card] {
            max-height: 90dvh !important;
        }
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-scroll="tabs"]').forEach(function (nav) {
            var active = nav.querySelector('[aria-selected="true"], [data-active-tab="true"], input:checked + span, .bg-wukirsari-primary, .bg-emerald-700, .bg-amber-600');
            if (active && typeof active.scrollIntoView === 'function') {
                active.scrollIntoView({ behavior: 'auto', inline: 'center', block: 'nearest' });
            }
        });
    });

    (function () {
        function resetSubmittedForms() {
            document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
                delete form.dataset.submitting;
                form.querySelectorAll('[data-was-disabled="0"]').forEach(function (btn) {
                    btn.disabled = false;
                    btn.removeAttribute('aria-busy');
                    btn.removeAttribute('data-was-disabled');
                    if (btn.dataset.originalHtml) {
                        btn.innerHTML = btn.dataset.originalHtml;
                        delete btn.dataset.originalHtml;
                    }
                });
            });
        }

        window.addEventListener('pageshow', resetSubmittedForms);

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            var method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET' || form.hasAttribute('data-no-submit-guard')) return;
            if (e.defaultPrevented) return;
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;

            // Defer disabling until after synchronous listeners (e.g. confirm-modal) finish
            setTimeout(function () {
                if (e.defaultPrevented || form.dataset.submitting === '1') return;
                form.dataset.submitting = '1';
                var submitter = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
                if (submitter && !submitter.disabled) {
                    submitter.dataset.wasDisabled = '0';
                    submitter.setAttribute('aria-busy', 'true');
                    if (submitter.dataset.loadingText) {
                        submitter.dataset.originalHtml = submitter.innerHTML;
                        submitter.textContent = submitter.dataset.loadingText;
                    }
                    submitter.disabled = true;
                }
            }, 0);
        });

        // Global keyboard navigation (ArrowLeft/ArrowRight/Home/End) for all [role="tablist"]
        document.addEventListener('keydown', function (e) {
            var keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
            if (keys.indexOf(e.key) === -1) return;
            var current = e.target.closest ? e.target.closest('[role="tab"]') : null;
            if (!current) return;
            var list = current.closest('[role="tablist"]');
            if (!list) return;
            var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]:not([disabled])'));
            var idx = tabs.indexOf(current);
            if (idx === -1 || tabs.length < 2) return;

            var nextIdx = idx;
            if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
            else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
            else if (e.key === 'Home') nextIdx = 0;
            else if (e.key === 'End') nextIdx = tabs.length - 1;

            e.preventDefault();
            var next = tabs[nextIdx];
            next.focus();
            if (typeof next.scrollIntoView === 'function') {
                next.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }
            if (next.tagName === 'BUTTON') {
                next.click();
            }
        });

        // Global custom Wukirsari select enhancer (progressive enhancement for all native single <select>)
        (function () {
            if (window.__wukirsariSelectInit) return;
            window.__wukirsariSelectInit = true;

            var valueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            var indexDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
            if (valueDesc && valueDesc.set && !HTMLSelectElement.prototype.__wukirsariPatched) {
                HTMLSelectElement.prototype.__wukirsariPatched = true;
                Object.defineProperty(HTMLSelectElement.prototype, 'value', {
                    configurable: true,
                    enumerable: valueDesc.enumerable,
                    get: valueDesc.get,
                    set: function (val) {
                        valueDesc.set.call(this, val);
                        if (typeof this.__wukirsariSync === 'function') this.__wukirsariSync();
                    }
                });
                if (indexDesc && indexDesc.set) {
                    Object.defineProperty(HTMLSelectElement.prototype, 'selectedIndex', {
                        configurable: true,
                        enumerable: indexDesc.enumerable,
                        get: indexDesc.get,
                        set: function (idx) {
                            indexDesc.set.call(this, idx);
                            if (typeof this.__wukirsariSync === 'function') this.__wukirsariSync();
                        }
                    });
                }
            }

            var PANEL_ID = 'wukirsariSelectPanel';
            var WRAP_CLASSES = ['w-full', 'sm:w-auto', 'sm:w-56', 'flex-1', 'sm:flex-none', 'shrink-0', 'min-w-0'];
            var CHECK_SVG = '<svg class="w-4 h-4 shrink-0 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>';
            var CHEVRON_SVG = '<svg data-select-chevron class="w-4 h-4 shrink-0 text-merapiText-secondary transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>';

            var panel = null;
            var activeSelect = null;
            var activeTrigger = null;
            var activeOptIndex = -1;
            var uidCounter = 0;

            function ensurePanel() {
                if (panel && panel.isConnected) return panel;
                panel = document.createElement('div');
                panel.id = PANEL_ID;
                panel.setAttribute('role', 'listbox');
                panel.className = 'hidden fixed z-[10050] rounded-2xl border border-wukirsari-border bg-white p-1.5 shadow-xl overflow-y-auto overscroll-contain focus:outline-none';
                document.body.appendChild(panel);
                return panel;
            }

            function closePanel(restoreFocus) {
                if (!panel || !activeTrigger) return;
                panel.classList.add('hidden');
                panel.innerHTML = '';
                activeTrigger.setAttribute('aria-expanded', 'false');
                activeTrigger.removeAttribute('aria-activedescendant');
                var triggerToFocus = restoreFocus ? activeTrigger : null;
                activeSelect = null;
                activeTrigger = null;
                activeOptIndex = -1;
                if (triggerToFocus && triggerToFocus.isConnected) {
                    try { triggerToFocus.focus({ preventScroll: true }); } catch (err) { triggerToFocus.focus(); }
                }
            }

            function getEnabledIndices(select) {
                var indices = [];
                for (var i = 0; i < select.options.length; i++) {
                    if (!select.options[i].disabled) indices.push(i);
                }
                return indices;
            }

            function setHighlightedIndex(nextIdx) {
                if (!panel || !activeTrigger) return;
                var items = panel.querySelectorAll('[role="option"]');
                items.forEach(function (item) {
                    var idx = parseInt(item.dataset.optIndex, 10);
                    var isActive = idx === nextIdx;
                    var isSelected = item.getAttribute('aria-selected') === 'true';
                    item.dataset.active = isActive ? 'true' : 'false';
                    item.classList.toggle('bg-wukirsari-cream', isActive && !isSelected);
                    item.classList.toggle('ring-1', isActive);
                    item.classList.toggle('ring-emerald-600/35', isActive);
                    if (isActive) {
                        activeOptIndex = idx;
                        activeTrigger.setAttribute('aria-activedescendant', item.id);
                        if (typeof item.scrollIntoView === 'function') {
                            item.scrollIntoView({ block: 'nearest' });
                        }
                    }
                });
            }

            function selectOptionAt(select, idx) {
                var opt = select.options[idx];
                if (!opt || opt.disabled) return;
                var changed = select.selectedIndex !== idx;
                select.selectedIndex = idx;
                if (typeof select.__wukirsariSync === 'function') select.__wukirsariSync();
                if (changed) {
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                closePanel(true);
            }

            function populatePanel(select) {
                var p = ensurePanel();
                p.innerHTML = '';
                var baseId = select.dataset.wukirsariUid || 'ws';
                for (var i = 0; i < select.options.length; i++) {
                    var opt = select.options[i];
                    var isSelected = i === select.selectedIndex;
                    var isDisabled = !!opt.disabled;

                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.id = baseId + '-opt-' + i;
                    btn.setAttribute('role', 'option');
                    btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                    if (isDisabled) {
                        btn.setAttribute('aria-disabled', 'true');
                        btn.disabled = true;
                    }
                    btn.dataset.optIndex = String(i);
                    btn.className = 'w-full min-h-[44px] sm:min-h-[36px] px-3 py-2 rounded-xl text-xs text-left flex items-center justify-between gap-2.5 transition-colors ' +
                        (isDisabled
                            ? 'text-merapiText-muted opacity-55 cursor-not-allowed'
                            : (isSelected
                                ? 'bg-emerald-50 text-emerald-900 font-semibold cursor-pointer'
                                : 'text-merapiText-primary font-medium hover:bg-wukirsari-cream cursor-pointer'));

                    var textSpan = document.createElement('span');
                    textSpan.className = 'flex-1 min-w-0 leading-snug break-words';
                    textSpan.textContent = opt.textContent || '';
                    btn.appendChild(textSpan);

                    if (isSelected && !isDisabled) {
                        var iconWrap = document.createElement('span');
                        iconWrap.className = 'shrink-0 inline-flex items-center';
                        iconWrap.innerHTML = CHECK_SVG;
                        btn.appendChild(iconWrap);
                    }

                    (function (index) {
                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            selectOptionAt(select, index);
                        });
                    })(i);

                    p.appendChild(btn);
                }

                var enabled = getEnabledIndices(select);
                var startIdx = (select.selectedIndex >= 0 && !select.options[select.selectedIndex]?.disabled)
                    ? select.selectedIndex
                    : (enabled.length ? enabled[0] : -1);
                if (startIdx >= 0) {
                    setHighlightedIndex(startIdx);
                }
            }

            function positionPanel(trigger, p) {
                var rect = trigger.getBoundingClientRect();
                var viewportW = window.innerWidth;
                var viewportH = window.innerHeight;
                var gap = 6;
                var margin = 12;

                p.style.minWidth = Math.min(Math.max(rect.width, 180), viewportW - margin * 2) + 'px';
                p.style.maxWidth = (viewportW - margin * 2) + 'px';
                p.style.maxHeight = '280px';
                p.style.visibility = 'hidden';
                p.classList.remove('hidden');

                var pRect = p.getBoundingClientRect();
                var spaceBelow = viewportH - rect.bottom - margin;
                var spaceAbove = rect.top - margin;
                var openUp = spaceBelow < Math.min(pRect.height, 190) && spaceAbove > spaceBelow;
                var maxSpace = Math.max(130, Math.min(280, (openUp ? spaceAbove : spaceBelow) - gap));

                p.style.maxHeight = maxSpace + 'px';
                pRect = p.getBoundingClientRect();

                var top = openUp
                    ? Math.max(margin, rect.top - pRect.height - gap)
                    : Math.min(viewportH - pRect.height - margin, rect.bottom + gap);

                var left = rect.left;
                if (left + pRect.width > viewportW - margin) {
                    left = viewportW - pRect.width - margin;
                }
                if (left < margin) left = margin;

                p.style.top = top + 'px';
                p.style.left = left + 'px';
                p.style.visibility = '';
            }

            function openPanel(select, trigger) {
                if (select.disabled) return;
                var p = ensurePanel();
                if (activeSelect === select && !p.classList.contains('hidden')) {
                    closePanel(true);
                    return;
                }
                closePanel(false);
                activeSelect = select;
                activeTrigger = trigger;
                populatePanel(select);
                positionPanel(trigger, p);
                trigger.setAttribute('aria-expanded', 'true');
            }

            function enhanceSelect(select) {
                if (!select || select.tagName !== 'SELECT') return;
                if (select.multiple || select.hasAttribute('data-native-select') || select.hasAttribute('data-wukirsari-native')) return;
                if (select.closest('#' + PANEL_ID)) return;

                uidCounter += 1;
                var uid = 'ws-' + uidCounter;
                select.dataset.wukirsariNative = '1';
                select.dataset.wukirsariUid = uid;
                select.setAttribute('tabindex', '-1');
                select.setAttribute('aria-hidden', 'true');

                var origClasses = (select.className || '').split(/\s+/).filter(Boolean);
                var wrapExtra = [];
                var btnClasses = [];
                origClasses.forEach(function (cls) {
                    if (cls === 'appearance-none' || cls === 'sr-only' || cls === 'hidden') return;
                    if (WRAP_CLASSES.indexOf(cls) !== -1) {
                        wrapExtra.push(cls);
                    } else {
                        btnClasses.push(cls);
                    }
                });
                if (wrapExtra.indexOf('w-full') === -1 && wrapExtra.indexOf('flex-1') === -1) {
                    wrapExtra.push('inline-block');
                }

                var wrap = document.createElement('div');
                wrap.className = 'wukirsari-select-wrap ' + wrapExtra.join(' ');
                if (select.parentNode) {
                    select.parentNode.insertBefore(wrap, select);
                }

                var trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.setAttribute('data-wukirsari-select-trigger', '1');
                trigger.setAttribute('role', 'combobox');
                trigger.setAttribute('aria-haspopup', 'listbox');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-controls', PANEL_ID);
                trigger.className = 'w-full inline-flex items-center justify-between gap-2 text-left cursor-pointer transition-colors ' + btnClasses.join(' ');

                if (select.getAttribute('aria-label')) {
                    trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
                } else if (select.id) {
                    var labelEl = document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
                    if (labelEl) {
                        if (!labelEl.id) labelEl.id = uid + '-lbl';
                        trigger.setAttribute('aria-labelledby', labelEl.id);
                    }
                }

                var labelSpan = document.createElement('span');
                labelSpan.className = 'truncate flex-1 min-w-0';
                trigger.appendChild(labelSpan);

                var chevronWrap = document.createElement('span');
                chevronWrap.className = 'shrink-0 inline-flex items-center pointer-events-none';
                chevronWrap.innerHTML = CHEVRON_SVG;
                trigger.appendChild(chevronWrap);

                select.className = 'wukirsari-select-native';
                wrap.appendChild(trigger);
                wrap.appendChild(select);

                function syncFromSelect() {
                    var opt = select.options[select.selectedIndex] || select.options[0];
                    var txt = opt ? (opt.textContent || '').trim() : '-';
                    labelSpan.textContent = txt;
                    trigger.title = txt;
                    var isPlaceholder = !!(opt && opt.disabled && opt.value === '');
                    labelSpan.classList.toggle('text-merapiText-muted', isPlaceholder);
                    trigger.disabled = !!select.disabled;
                    if (select.checkValidity()) {
                        trigger.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/20');
                        trigger.removeAttribute('aria-invalid');
                    }
                    if (activeSelect === select && panel && !panel.classList.contains('hidden')) {
                        populatePanel(select);
                    }
                }

                select.__wukirsariSync = syncFromSelect;
                syncFromSelect();

                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    openPanel(select, trigger);
                });

                trigger.addEventListener('keydown', function (e) {
                    var isOpen = activeSelect === select && panel && !panel.classList.contains('hidden');
                    if (e.key === 'Escape' && isOpen) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                        closePanel(true);
                        return;
                    }
                    if (e.key === 'Tab' && isOpen) {
                        closePanel(false);
                        return;
                    }
                    if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Home' || e.key === 'End') {
                        e.preventDefault();
                        if (!isOpen) {
                            openPanel(select, trigger);
                            return;
                        }
                        var enabled = getEnabledIndices(select);
                        if (!enabled.length) return;
                        var pos = enabled.indexOf(activeOptIndex);
                        var targetIdx = enabled[0];
                        if (e.key === 'ArrowDown') targetIdx = enabled[(pos + 1) % enabled.length];
                        else if (e.key === 'ArrowUp') targetIdx = enabled[(pos - 1 + enabled.length) % enabled.length];
                        else if (e.key === 'Home') targetIdx = enabled[0];
                        else if (e.key === 'End') targetIdx = enabled[enabled.length - 1];
                        setHighlightedIndex(targetIdx);
                        return;
                    }
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        if (!isOpen) {
                            openPanel(select, trigger);
                        } else if (activeOptIndex >= 0) {
                            selectOptionAt(select, activeOptIndex);
                        }
                    }
                });

                select.addEventListener('change', syncFromSelect);
                select.addEventListener('invalid', function () {
                    trigger.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
                    trigger.setAttribute('aria-invalid', 'true');
                });

                if (typeof MutationObserver === 'function') {
                    var optObserver = new MutationObserver(syncFromSelect);
                    optObserver.observe(select, {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['disabled', 'selected', 'label']
                    });
                }
            }

            function enhanceAll(root) {
                if (!root || !root.querySelectorAll) return;
                root.querySelectorAll('select').forEach(enhanceSelect);
            }

            document.addEventListener('DOMContentLoaded', function () {
                enhanceAll(document);
                if (typeof MutationObserver === 'function' && document.body) {
                    var domObserver = new MutationObserver(function (mutations) {
                        for (var i = 0; i < mutations.length; i++) {
                            var m = mutations[i];
                            if (m.target && (m.target.id === PANEL_ID || (m.target.closest && m.target.closest('#' + PANEL_ID)))) continue;
                            m.addedNodes.forEach(function (node) {
                                if (node.nodeType !== 1) return;
                                if (node.tagName === 'SELECT') enhanceSelect(node);
                                else if (node.querySelectorAll) enhanceAll(node);
                            });
                        }
                    });
                    domObserver.observe(document.body, { childList: true, subtree: true });
                }
            });

            document.addEventListener('click', function (e) {
                var lbl = e.target.closest ? e.target.closest('label[for]') : null;
                if (lbl) {
                    var forId = lbl.getAttribute('for');
                    var targetSel = forId ? document.getElementById(forId) : null;
                    if (targetSel && targetSel.tagName === 'SELECT' && targetSel.hasAttribute('data-wukirsari-native')) {
                        var wrap = targetSel.closest('.wukirsari-select-wrap');
                        var btn = wrap ? wrap.querySelector('[data-wukirsari-select-trigger]') : null;
                        if (btn) {
                            e.preventDefault();
                            btn.focus();
                        }
                        return;
                    }
                }
                if (panel && !panel.classList.contains('hidden')) {
                    if (!panel.contains(e.target) && (!activeTrigger || !activeTrigger.contains(e.target))) {
                        closePanel(false);
                    }
                }
            });

            document.addEventListener('reset', function (e) {
                var form = e.target;
                if (!form || !form.querySelectorAll) return;
                setTimeout(function () {
                    form.querySelectorAll('select[data-wukirsari-native]').forEach(function (sel) {
                        if (typeof sel.__wukirsariSync === 'function') sel.__wukirsariSync();
                    });
                }, 0);
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && panel && !panel.classList.contains('hidden')) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                    closePanel(true);
                }
            }, true);

            window.addEventListener('resize', function () { closePanel(false); });
            window.addEventListener('scroll', function (e) {
                if (!panel || panel.classList.contains('hidden')) return;
                if (panel.contains(e.target)) return;
                closePanel(false);
            }, true);
        })();

        // Global dialog manager: scroll-lock (stack-safe), focus capture/restore, Tab trap, Escape, & mobile keyboard scroll
        (function () {
            var dialogStack = [];
            var FOCUSABLE_SELECTOR = 'a[href], button:not(:disabled), input:not(:disabled):not([type="hidden"]), select:not(:disabled):not([tabindex="-1"]), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])';

            function isDialogVisible(el) {
                return el && !el.classList.contains('hidden');
            }

            function getVisibleDialogs() {
                return Array.prototype.slice.call(document.querySelectorAll('[role="dialog"]:not(.hidden)')).sort(function (a, b) {
                    var za = parseInt(getComputedStyle(a).zIndex, 10) || 0;
                    var zb = parseInt(getComputedStyle(b).zIndex, 10) || 0;
                    return zb - za;
                });
            }

            function getFocusable(container) {
                return Array.prototype.slice.call(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(function (el) {
                    return el.offsetParent !== null || el.getClientRects().length > 0;
                });
            }

            function syncDialogs() {
                var visible = getVisibleDialogs();
                var hasOpen = visible.length > 0;
                document.documentElement.classList.toggle('modal-open', hasOpen);
                document.body.classList.toggle('modal-open', hasOpen);

                // Remove closed dialogs from stack and restore focus to trigger when safe
                for (var i = dialogStack.length - 1; i >= 0; i--) {
                    var entry = dialogStack[i];
                    if (!entry.dialog.isConnected || !isDialogVisible(entry.dialog)) {
                        dialogStack.splice(i, 1);
                        if (entry.dialog.id !== 'globalCustomConfirmModal' && entry.trigger && entry.trigger.isConnected && typeof entry.trigger.focus === 'function') {
                            var topAfter = getVisibleDialogs()[0];
                            if (!topAfter || topAfter.contains(entry.trigger)) {
                                try { entry.trigger.focus({ preventScroll: true }); } catch (err) { entry.trigger.focus(); }
                            }
                        }
                    }
                }

                // Track newly opened dialogs
                visible.forEach(function (dlg) {
                    var alreadyTracked = dialogStack.some(function (entry) { return entry.dialog === dlg; });
                    if (!alreadyTracked) {
                        var trigger = document.activeElement && document.activeElement !== document.body ? document.activeElement : null;
                        dialogStack.push({ dialog: dlg, trigger: trigger });
                        if (dlg.id !== 'globalCustomConfirmModal') {
                            requestAnimationFrame(function () {
                                if (!isDialogVisible(dlg) || dlg.contains(document.activeElement)) return;
                                var focusables = getFocusable(dlg);
                                if (focusables.length) {
                                    try { focusables[0].focus({ preventScroll: true }); } catch (err) { focusables[0].focus(); }
                                }
                            });
                        }
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                syncDialogs();
                if (typeof MutationObserver === 'function' && document.body) {
                    var observer = new MutationObserver(function (mutations) {
                        for (var i = 0; i < mutations.length; i++) {
                            var target = mutations[i].target;
                            if (target && target.nodeType === 1 && target.getAttribute('role') === 'dialog') {
                                syncDialogs();
                                break;
                            }
                        }
                    });
                    observer.observe(document.body, { attributes: true, attributeFilter: ['class'], subtree: true });
                }
            });

            document.addEventListener('focusin', function (e) {
                if (window.innerWidth >= 640) return;
                var target = e.target;
                if (!target || !target.closest) return;
                var body = target.closest('[data-modal-body]');
                if (!body) return;
                setTimeout(function () {
                    if (document.activeElement === target && typeof target.scrollIntoView === 'function') {
                        target.scrollIntoView({ block: 'nearest', behavior: 'auto' });
                    }
                }, 140);
            });

            document.addEventListener('keydown', function (e) {
                var visible = getVisibleDialogs();
                if (!visible.length) return;
                var top = visible[0];

                if (e.key === 'Tab') {
                    var focusables = getFocusable(top);
                    if (!focusables.length) return;
                    var first = focusables[0];
                    var last = focusables[focusables.length - 1];
                    if (e.shiftKey) {
                        if (document.activeElement === first || !top.contains(document.activeElement)) {
                            e.preventDefault();
                            last.focus();
                        }
                    } else if (document.activeElement === last || !top.contains(document.activeElement)) {
                        e.preventDefault();
                        first.focus();
                    }
                    return;
                }

                if (e.key !== 'Escape') return;
                if (top.id === 'globalCustomConfirmModal') return;
                var closeBtn = top.querySelector('[data-modal-close], button[aria-label*="Tutup" i], button[title*="Tutup" i]');
                if (closeBtn) {
                    closeBtn.click();
                } else {
                    top.classList.add('hidden');
                }
            });
        })();
    })();
</script>
