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
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]):not(.sr-only):not([data-wukirsari-native]),
        select:not([data-wukirsari-native]),
        textarea {
            min-height: 44px;
            font-size: 16px !important;
        }
    }
    .wukirsari-select-wrap,
    .wukirsari-date-wrap {
        position: relative;
        max-width: 100%;
        min-width: 0;
    }
    .wukirsari-select-native,
    .wukirsari-date-native {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        pointer-events: none;
        margin: 0;
    }
    [data-wukirsari-select-trigger],
    [data-wukirsari-date-trigger] {
        min-height: 44px;
    }
    @media (min-width: 640px) {
        [data-wukirsari-select-trigger],
        [data-wukirsari-date-trigger] {
            min-height: 36px;
        }
    }
    [data-wukirsari-select-trigger][aria-expanded="true"] [data-select-chevron] {
        transform: rotate(180deg);
    }
    #wukirsariSelectPanel,
    #wukirsariDatePanel {
        position: fixed;
        z-index: 10050;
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

        function syncTableScrollHint(scroller) {
            var wrap = scroller.parentElement;
            var hint = wrap ? wrap.querySelector('[data-table-scroll-hint]') : null;
            if (!hint) return;
            var hasMoreRight = scroller.scrollWidth > scroller.clientWidth + 2
                && (scroller.scrollLeft + scroller.clientWidth) < (scroller.scrollWidth - 2);
            hint.classList.toggle('hidden', !hasMoreRight);
        }

        function bindTableScrollHints() {
            document.querySelectorAll('[data-scroll="table"]').forEach(function (scroller) {
                if (!scroller.dataset.scrollHintBound) {
                    scroller.dataset.scrollHintBound = '1';
                    scroller.addEventListener('scroll', function () {
                        syncTableScrollHint(scroller);
                    }, { passive: true });
                }
                syncTableScrollHint(scroller);
            });
        }

        bindTableScrollHints();
        window.addEventListener('resize', bindTableScrollHints, { passive: true });
        if (typeof MutationObserver !== 'undefined') {
            var hintRaf = 0;
            new MutationObserver(function () {
                if (hintRaf) return;
                hintRaf = window.requestAnimationFrame(function () {
                    hintRaf = 0;
                    bindTableScrollHints();
                });
            }).observe(document.body, { childList: true, subtree: true });
        }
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
                if (panel && panel.isConnected) {
                    panel.style.zIndex = '10050';
                    return panel;
                }
                panel = document.createElement('div');
                panel.id = PANEL_ID;
                panel.setAttribute('role', 'listbox');
                panel.style.zIndex = '10050';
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
                if (typeof window.__wukirsariCloseDatePanel === 'function') {
                    window.__wukirsariCloseDatePanel(false);
                }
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
                if (!panel || panel.classList.contains('hidden')) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                    closePanel(true);
                    return;
                }
                if (e.key === 'Tab') {
                    var focusables = Array.prototype.slice.call(panel.querySelectorAll('button:not(:disabled)'));
                    if (!focusables.length) return;
                    if (!panel.contains(document.activeElement)) {
                        e.preventDefault();
                        focusables[0].focus();
                        return;
                    }
                    var first = focusables[0];
                    var last = focusables[focusables.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            }, true);

            window.__wukirsariCloseSelectPanel = closePanel;
            window.addEventListener('resize', function () {
                if (panel && !panel.classList.contains('hidden') && activeTrigger) {
                    positionPanel(activeTrigger, panel);
                }
            });
            window.addEventListener('scroll', function (e) {
                if (!panel || panel.classList.contains('hidden') || !activeTrigger) return;
                if (panel.contains(e.target)) return;
                var r = activeTrigger.getBoundingClientRect();
                var mb = activeTrigger.closest ? activeTrigger.closest('[data-modal-body]') : null;
                var mbRect = mb ? mb.getBoundingClientRect() : null;
                if (r.width === 0 || r.height === 0 || r.bottom <= 0 || r.top >= window.innerHeight || (mbRect && (r.bottom <= mbRect.top || r.top >= mbRect.bottom))) {
                    closePanel(false);
                } else {
                    positionPanel(activeTrigger, panel);
                }
            }, true);
        })();

        // Global custom Wukirsari date picker enhancer (progressive enhancement for all <input type="date">)
        (function () {
            if (window.__wukirsariDateInit) return;
            window.__wukirsariDateInit = true;

            var inputValDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            if (inputValDesc && inputValDesc.set && !HTMLInputElement.prototype.__wukirsariDatePatched) {
                HTMLInputElement.prototype.__wukirsariDatePatched = true;
                Object.defineProperty(HTMLInputElement.prototype, 'value', {
                    configurable: true,
                    enumerable: inputValDesc.enumerable,
                    get: inputValDesc.get,
                    set: function (val) {
                        inputValDesc.set.call(this, val);
                        if (typeof this.__wukirsariDateSync === 'function') this.__wukirsariDateSync();
                    }
                });
            }

            var PANEL_ID = 'wukirsariDatePanel';
            var MONTHS_FULL = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            var MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            var DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            var WRAP_CLASSES = ['w-full', 'sm:w-auto', 'flex-1', 'sm:flex-none', 'min-w-[140px]', 'shrink-0', 'min-w-0'];
            var CAL_SVG = '<svg class="w-4 h-4 shrink-0 text-wukirsari-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>';

            var panel = null;
            var activeInput = null;
            var activeTrigger = null;
            var viewYear = new Date().getFullYear();
            var viewMonth = new Date().getMonth();
            var mode = 'days'; // 'days' | 'months'
            var uidCounter = 0;

            function pad2(n) {
                return n < 10 ? '0' + n : String(n);
            }

            function toIso(y, m, d) {
                return y + '-' + pad2(m + 1) + '-' + pad2(d);
            }

            function todayIso() {
                var now = new Date();
                return toIso(now.getFullYear(), now.getMonth(), now.getDate());
            }

            function parseIso(str) {
                if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
                var parts = str.split('-').map(Number);
                var dt = new Date(parts[0], parts[1] - 1, parts[2]);
                if (dt.getFullYear() !== parts[0] || dt.getMonth() !== parts[1] - 1 || dt.getDate() !== parts[2]) return null;
                return { y: parts[0], m: parts[1] - 1, d: parts[2], iso: str };
            }

            function formatDisplay(str) {
                var parsed = parseIso(str);
                if (!parsed) return '';
                return parsed.d + ' ' + MONTHS_SHORT[parsed.m] + ' ' + parsed.y;
            }

            function isDisabledIso(iso, minIso, maxIso) {
                if (minIso && iso < minIso) return true;
                if (maxIso && iso > maxIso) return true;
                return false;
            }

            function ensurePanel() {
                if (panel && panel.isConnected) {
                    panel.style.zIndex = '10050';
                    return panel;
                }
                panel = document.createElement('div');
                panel.id = PANEL_ID;
                panel.setAttribute('role', 'region');
                panel.setAttribute('aria-label', 'Pemilih tanggal kalender');
                panel.style.zIndex = '10050';
                panel.className = 'hidden fixed z-[10050] rounded-2xl border border-wukirsari-border bg-white p-3.5 shadow-xl select-none focus:outline-none';
                document.body.appendChild(panel);
                return panel;
            }

            function closePanel(restoreFocus) {
                if (!panel || !activeTrigger) return;
                panel.classList.add('hidden');
                panel.innerHTML = '';
                activeTrigger.setAttribute('aria-expanded', 'false');
                var triggerToFocus = restoreFocus ? activeTrigger : null;
                activeInput = null;
                activeTrigger = null;
                mode = 'days';
                if (triggerToFocus && triggerToFocus.isConnected) {
                    try { triggerToFocus.focus({ preventScroll: true }); } catch (err) { triggerToFocus.focus(); }
                }
            }

            function pickIso(isoVal) {
                if (!activeInput) return;
                var minIso = activeInput.getAttribute('min') || '';
                var maxIso = activeInput.getAttribute('max') || '';
                if (isoVal !== '' && isDisabledIso(isoVal, minIso, maxIso)) return;

                var changed = activeInput.value !== isoVal;
                activeInput.value = isoVal;
                if (changed) {
                    activeInput.dispatchEvent(new Event('input', { bubbles: true }));
                    activeInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
                closePanel(true);
            }

            function positionPanel(trigger, p) {
                var rect = trigger.getBoundingClientRect();
                var viewportW = window.innerWidth;
                var viewportH = window.innerHeight;
                var margin = 12;
                var gap = 6;
                var targetW = Math.min(312, viewportW - margin * 2);

                p.style.width = targetW + 'px';
                p.style.visibility = 'hidden';
                p.classList.remove('hidden');

                var pRect = p.getBoundingClientRect();
                var spaceBelow = viewportH - rect.bottom - margin;
                var spaceAbove = rect.top - margin;
                var openUp = spaceBelow < pRect.height + gap && spaceAbove > spaceBelow;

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

            function renderPanel(focusDateBtn) {
                if (!activeInput) return;
                var p = ensurePanel();
                p.innerHTML = '';

                var selectedIso = activeInput.value || '';
                var tIso = todayIso();
                var minIso = activeInput.getAttribute('min') || '';
                var maxIso = activeInput.getAttribute('max') || '';

                // Header Bar
                var header = document.createElement('div');
                header.className = 'flex items-center justify-between gap-1.5 mb-2.5';

                var prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.setAttribute('aria-label', mode === 'days' ? 'Bulan sebelumnya' : 'Tahun sebelumnya');
                prevBtn.className = 'min-w-[44px] min-h-[44px] sm:min-w-[34px] sm:min-h-[34px] rounded-xl border border-wukirsari-border bg-wukirsari-cream/70 hover:bg-wukirsari-sage text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors';
                prevBtn.innerHTML = '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/></svg>';
                prevBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (mode === 'days') {
                        if (viewMonth === 0) { viewMonth = 11; viewYear -= 1; } else { viewMonth -= 1; }
                    } else {
                        viewYear -= 1;
                    }
                    renderPanel(false);
                });

                var titleBtn = document.createElement('button');
                titleBtn.type = 'button';
                titleBtn.className = 'flex-1 min-h-[44px] sm:min-h-[34px] px-2.5 rounded-xl bg-wukirsari-cream/70 hover:bg-wukirsari-sage text-xs font-bold font-display text-merapiText-primary inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors';
                titleBtn.setAttribute('aria-label', mode === 'days' ? 'Pilih bulan dan tahun' : 'Kembali ke tampilan tanggal');
                titleBtn.innerHTML = '<span>' + (mode === 'days' ? (MONTHS_FULL[viewMonth] + ' ' + viewYear) : ('Tahun ' + viewYear)) + '</span>' +
                    '<svg class="w-3.5 h-3.5 shrink-0 text-merapiText-secondary transition-transform ' + (mode === 'months' ? 'rotate-180' : '') + '" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>';
                titleBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    mode = (mode === 'days') ? 'months' : 'days';
                    renderPanel(false);
                });

                var nextBtn = document.createElement('button');
                nextBtn.type = 'button';
                nextBtn.setAttribute('aria-label', mode === 'days' ? 'Bulan berikutnya' : 'Tahun berikutnya');
                nextBtn.className = 'min-w-[44px] min-h-[44px] sm:min-w-[34px] sm:min-h-[34px] rounded-xl border border-wukirsari-border bg-wukirsari-cream/70 hover:bg-wukirsari-sage text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors';
                nextBtn.innerHTML = '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>';
                nextBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (mode === 'days') {
                        if (viewMonth === 11) { viewMonth = 0; viewYear += 1; } else { viewMonth += 1; }
                    } else {
                        viewYear += 1;
                    }
                    renderPanel(false);
                });

                header.append(prevBtn, titleBtn, nextBtn);
                p.appendChild(header);

                if (mode === 'months') {
                    var monthGrid = document.createElement('div');
                    monthGrid.className = 'grid grid-cols-3 gap-1.5 py-1';
                    MONTHS_SHORT.forEach(function (mLabel, mIdx) {
                        var isCur = mIdx === viewMonth;
                        var mBtn = document.createElement('button');
                        mBtn.type = 'button';
                        mBtn.textContent = mLabel;
                        mBtn.className = 'min-h-[44px] sm:min-h-[36px] rounded-xl text-xs font-semibold transition-colors cursor-pointer ' +
                            (isCur ? 'bg-wukirsari-primary text-white font-bold shadow-2xs' : 'bg-wukirsari-cream/60 hover:bg-wukirsari-sage text-merapiText-primary');
                        mBtn.addEventListener('click', function (e) {
                            e.stopPropagation();
                            viewMonth = mIdx;
                            mode = 'days';
                            renderPanel(true);
                        });
                        monthGrid.appendChild(mBtn);
                    });
                    p.appendChild(monthGrid);
                } else {
                    // Weekdays row
                    var weekRow = document.createElement('div');
                    weekRow.className = 'grid grid-cols-7 gap-1 text-center text-[11px] font-bold pb-1.5 mb-1.5 border-b border-wukirsari-border/70';
                    DAYS_SHORT.forEach(function (dName, dIdx) {
                        var dCell = document.createElement('div');
                        dCell.textContent = dName;
                        dCell.className = dIdx === 0 ? 'text-rose-700' : (dIdx === 6 ? 'text-emerald-700' : 'text-merapiText-secondary');
                        weekRow.appendChild(dCell);
                    });
                    p.appendChild(weekRow);

                    // Days Grid
                    var daysGrid = document.createElement('div');
                    daysGrid.className = 'grid grid-cols-7 gap-1 tabular-nums';
                    daysGrid.setAttribute('role', 'grid');

                    var firstDay = new Date(viewYear, viewMonth, 1).getDay();
                    var daysCount = new Date(viewYear, viewMonth + 1, 0).getDate();

                    for (var blank = 0; blank < firstDay; blank++) {
                        daysGrid.appendChild(document.createElement('div'));
                    }

                    var focusCandidate = null;
                    for (var day = 1; day <= daysCount; day++) {
                        var iso = toIso(viewYear, viewMonth, day);
                        var disabled = isDisabledIso(iso, minIso, maxIso);
                        var isSelected = iso === selectedIso;
                        var isToday = iso === tIso;

                        var dayBtn = document.createElement('button');
                        dayBtn.type = 'button';
                        dayBtn.setAttribute('data-cal-iso', iso);
                        dayBtn.textContent = String(day);
                        dayBtn.disabled = disabled;
                        dayBtn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');

                        var cls = 'min-h-[40px] sm:min-h-[34px] rounded-xl text-xs font-semibold flex items-center justify-center transition-colors ';
                        if (disabled) {
                            cls += 'text-merapiText-muted/50 bg-wukirsari-cream/40 cursor-not-allowed';
                        } else if (isSelected) {
                            cls += 'bg-wukirsari-primary text-white font-bold shadow-2xs cursor-pointer';
                        } else if (isToday) {
                            cls += 'bg-emerald-50 text-emerald-900 font-bold ring-1 ring-inset ring-emerald-500/70 hover:bg-wukirsari-sage cursor-pointer';
                        } else {
                            cls += 'text-merapiText-primary hover:bg-wukirsari-cream cursor-pointer';
                        }
                        dayBtn.className = cls;

                        if (!disabled) {
                            if (isSelected) focusCandidate = dayBtn;
                            else if (!focusCandidate && isToday) focusCandidate = dayBtn;
                            else if (!focusCandidate) focusCandidate = dayBtn;
                        }

                        (function (targetIso) {
                            dayBtn.addEventListener('click', function (e) {
                                e.stopPropagation();
                                pickIso(targetIso);
                            });
                        })(iso);

                        daysGrid.appendChild(dayBtn);
                    }

                    daysGrid.addEventListener('keydown', function (e) {
                        var focused = document.activeElement;
                        if (!focused || !focused.hasAttribute('data-cal-iso')) return;
                        var delta = 0;
                        if (e.key === 'ArrowRight') delta = 1;
                        else if (e.key === 'ArrowLeft') delta = -1;
                        else if (e.key === 'ArrowDown') delta = 7;
                        else if (e.key === 'ArrowUp') delta = -7;
                        else return;

                        e.preventDefault();
                        var cur = parseIso(focused.getAttribute('data-cal-iso'));
                        if (!cur) return;
                        var nextDt = new Date(cur.y, cur.m, cur.d + delta);
                        var nextIso = toIso(nextDt.getFullYear(), nextDt.getMonth(), nextDt.getDate());
                        if (isDisabledIso(nextIso, minIso, maxIso)) return;
                        viewYear = nextDt.getFullYear();
                        viewMonth = nextDt.getMonth();
                        renderPanel(false);
                        var targetBtn = p.querySelector('[data-cal-iso="' + nextIso + '"]');
                        if (targetBtn && !targetBtn.disabled) targetBtn.focus();
                    });

                    p.appendChild(daysGrid);

                    if (focusDateBtn && focusCandidate) {
                        requestAnimationFrame(function () {
                            if (p && !p.classList.contains('hidden') && focusCandidate.isConnected) {
                                try { focusCandidate.focus({ preventScroll: true }); } catch (err) { focusCandidate.focus(); }
                            }
                        });
                    }
                }

                // Footer Actions
                var footer = document.createElement('div');
                footer.className = 'mt-2.5 pt-2.5 border-t border-wukirsari-border/80 flex items-center justify-between gap-2';

                if (!activeInput.required) {
                    var clearBtn = document.createElement('button');
                    clearBtn.type = 'button';
                    clearBtn.setAttribute('data-date-clear', '1');
                    clearBtn.textContent = 'Hapus';
                    clearBtn.disabled = selectedIso === '';
                    clearBtn.className = 'min-h-[44px] sm:min-h-[34px] px-3 rounded-xl border border-wukirsari-border bg-white hover:bg-rose-50 text-merapiText-secondary hover:text-rose-700 disabled:opacity-45 disabled:cursor-not-allowed text-xs font-semibold transition-colors cursor-pointer';
                    clearBtn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        pickIso('');
                    });
                    footer.appendChild(clearBtn);
                } else {
                    footer.appendChild(document.createElement('span'));
                }

                var todayDisabled = isDisabledIso(tIso, minIso, maxIso);
                var todayBtn = document.createElement('button');
                todayBtn.type = 'button';
                todayBtn.setAttribute('data-date-today', '1');
                todayBtn.textContent = 'Hari Ini';
                todayBtn.disabled = todayDisabled;
                todayBtn.className = 'min-h-[44px] sm:min-h-[34px] px-3.5 rounded-xl border border-wukirsari-border bg-wukirsari-sage hover:bg-wukirsari-primary hover:text-white text-wukirsari-primary disabled:opacity-45 disabled:cursor-not-allowed text-xs font-bold transition-colors cursor-pointer';
                todayBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    pickIso(tIso);
                });
                footer.appendChild(todayBtn);

                p.appendChild(footer);
                if (activeTrigger) positionPanel(activeTrigger, p);
            }

            function openPanel(input, trigger, shouldFocusDay) {
                if (input.disabled) return;
                var p = ensurePanel();
                if (activeInput === input && !p.classList.contains('hidden')) {
                    closePanel(true);
                    return;
                }
                closePanel(false);
                if (typeof window.__wukirsariCloseSelectPanel === 'function') {
                    window.__wukirsariCloseSelectPanel(false);
                }
                activeInput = input;
                activeTrigger = trigger;
                mode = 'days';

                var base = parseIso(input.value) || parseIso(input.getAttribute('min') || '') || parseIso(todayIso());
                if (base) {
                    viewYear = base.y;
                    viewMonth = base.m;
                }
                renderPanel(!!shouldFocusDay);
                trigger.setAttribute('aria-expanded', 'true');
            }

            function enhanceDateInput(input) {
                if (!input || input.tagName !== 'INPUT' || input.type !== 'date') return;
                if (input.hasAttribute('data-native-date') || input.hasAttribute('data-wukirsari-native')) return;
                if (input.closest('#' + PANEL_ID)) return;

                uidCounter += 1;
                var uid = 'wd-' + uidCounter;
                input.dataset.wukirsariNative = '1';
                input.dataset.wukirsariUid = uid;
                input.setAttribute('tabindex', '-1');
                input.setAttribute('aria-hidden', 'true');

                var origClasses = (input.className || '').split(/\s+/).filter(Boolean);
                var wrapExtra = [];
                var btnClasses = [];
                var hasBg = false;
                origClasses.forEach(function (cls) {
                    if (cls === 'appearance-none' || cls === 'sr-only' || cls === 'hidden') return;
                    if (cls.indexOf('bg-') === 0) hasBg = true;
                    if (WRAP_CLASSES.indexOf(cls) !== -1) {
                        wrapExtra.push(cls);
                    } else {
                        btnClasses.push(cls);
                    }
                });
                if (!hasBg) btnClasses.push('bg-white');
                if (wrapExtra.indexOf('w-full') === -1 && wrapExtra.indexOf('flex-1') === -1) {
                    wrapExtra.push('inline-block');
                }

                var wrap = document.createElement('div');
                wrap.className = 'wukirsari-date-wrap ' + wrapExtra.join(' ');
                if (input.parentNode) {
                    input.parentNode.insertBefore(wrap, input);
                }

                var trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.setAttribute('data-wukirsari-date-trigger', '1');
                trigger.setAttribute('aria-haspopup', 'true');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-controls', PANEL_ID);
                trigger.className = 'w-full inline-flex items-center justify-between gap-2 text-left cursor-pointer transition-colors tabular-nums ' + btnClasses.join(' ');

                if (input.getAttribute('aria-label')) {
                    trigger.setAttribute('aria-label', input.getAttribute('aria-label'));
                } else if (input.id) {
                    var labelEl = document.querySelector('label[for="' + CSS.escape(input.id) + '"]');
                    if (labelEl) {
                        if (!labelEl.id) labelEl.id = uid + '-lbl';
                        trigger.setAttribute('aria-labelledby', labelEl.id);
                    }
                }

                var textSpan = document.createElement('span');
                textSpan.className = 'truncate flex-1 min-w-0';
                trigger.appendChild(textSpan);

                var iconWrap = document.createElement('span');
                iconWrap.className = 'shrink-0 inline-flex items-center pointer-events-none';
                iconWrap.innerHTML = CAL_SVG;
                trigger.appendChild(iconWrap);

                input.className = 'wukirsari-date-native';
                wrap.appendChild(trigger);
                wrap.appendChild(input);

                function syncFromInput() {
                    var formatted = formatDisplay(input.value);
                    var hasVal = formatted !== '';
                    textSpan.textContent = hasVal ? formatted : 'Pilih tanggal';
                    textSpan.classList.toggle('text-merapiText-muted', !hasVal);
                    textSpan.classList.toggle('font-normal', !hasVal);
                    trigger.title = hasVal ? formatted : 'Pilih tanggal';
                    trigger.disabled = !!input.disabled;
                    if (input.checkValidity()) {
                        trigger.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/20');
                        trigger.removeAttribute('aria-invalid');
                    }
                }

                input.__wukirsariDateSync = syncFromInput;
                syncFromInput();

                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    openPanel(input, trigger, false);
                });

                trigger.addEventListener('keydown', function (e) {
                    if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openPanel(input, trigger, true);
                    }
                });

                input.addEventListener('change', syncFromInput);
                input.addEventListener('input', syncFromInput);
                input.addEventListener('invalid', function () {
                    trigger.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
                    trigger.setAttribute('aria-invalid', 'true');
                });

                if (typeof MutationObserver === 'function') {
                    var attrObserver = new MutationObserver(syncFromInput);
                    attrObserver.observe(input, { attributes: true, attributeFilter: ['disabled', 'required', 'min', 'max', 'value'] });
                }
            }

            function enhanceAllDates(root) {
                if (!root || !root.querySelectorAll) return;
                root.querySelectorAll('input[type="date"]').forEach(enhanceDateInput);
            }

            document.addEventListener('DOMContentLoaded', function () {
                enhanceAllDates(document);
                if (typeof MutationObserver === 'function' && document.body) {
                    var domObserver = new MutationObserver(function (mutations) {
                        for (var i = 0; i < mutations.length; i++) {
                            var m = mutations[i];
                            if (m.target && (m.target.id === PANEL_ID || (m.target.closest && m.target.closest('#' + PANEL_ID)))) continue;
                            m.addedNodes.forEach(function (node) {
                                if (node.nodeType !== 1) return;
                                if (node.tagName === 'INPUT' && node.type === 'date') enhanceDateInput(node);
                                else if (node.querySelectorAll) enhanceAllDates(node);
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
                    var targetInp = forId ? document.getElementById(forId) : null;
                    if (targetInp && targetInp.tagName === 'INPUT' && targetInp.type === 'date' && targetInp.hasAttribute('data-wukirsari-native')) {
                        var wrap = targetInp.closest('.wukirsari-date-wrap');
                        var btn = wrap ? wrap.querySelector('[data-wukirsari-date-trigger]') : null;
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

            document.addEventListener('keydown', function (e) {
                if (!panel || panel.classList.contains('hidden')) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                    closePanel(true);
                    return;
                }
                if (e.key === 'Tab') {
                    var focusables = Array.prototype.slice.call(panel.querySelectorAll('button:not(:disabled)'));
                    if (!focusables.length) return;
                    if (!panel.contains(document.activeElement)) {
                        e.preventDefault();
                        focusables[0].focus();
                        return;
                    }
                    var first = focusables[0];
                    var last = focusables[focusables.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            }, true);

            document.addEventListener('reset', function (e) {
                var form = e.target;
                if (!form || !form.querySelectorAll) return;
                setTimeout(function () {
                    form.querySelectorAll('input[type="date"][data-wukirsari-native]').forEach(function (inp) {
                        if (typeof inp.__wukirsariDateSync === 'function') inp.__wukirsariDateSync();
                    });
                }, 0);
            });

            window.__wukirsariCloseDatePanel = closePanel;
            window.addEventListener('resize', function () {
                if (panel && !panel.classList.contains('hidden') && activeTrigger) {
                    positionPanel(activeTrigger, panel);
                }
            });
            window.addEventListener('scroll', function (e) {
                if (!panel || panel.classList.contains('hidden') || !activeTrigger) return;
                if (panel.contains(e.target)) return;
                var r = activeTrigger.getBoundingClientRect();
                var mb = activeTrigger.closest ? activeTrigger.closest('[data-modal-body]') : null;
                var mbRect = mb ? mb.getBoundingClientRect() : null;
                if (r.width === 0 || r.height === 0 || r.bottom <= 0 || r.top >= window.innerHeight || (mbRect && (r.bottom <= mbRect.top || r.top >= mbRect.bottom))) {
                    closePanel(false);
                } else {
                    positionPanel(activeTrigger, panel);
                }
            }, true);
        })();

        // Global dialog manager: scroll-lock (stack-safe), focus capture/restore, Tab trap, Escape, & mobile keyboard scroll
        (function () {
            var dialogStack = [];
            var FOCUSABLE_SELECTOR = 'a[href], button:not(:disabled), input:not(:disabled):not([type="hidden"]):not([tabindex="-1"]), select:not(:disabled):not([tabindex="-1"]), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])';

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
                    if (document.activeElement && document.activeElement.closest && document.activeElement.closest('#wukirsariDatePanel, #wukirsariSelectPanel')) {
                        return;
                    }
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
