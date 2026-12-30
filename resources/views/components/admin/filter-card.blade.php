@props([
    'action' => '',
    'method' => 'GET',
    'resetUrl' => null,
    'hasReset' => false,
    'grid' => true,
    'gridCols' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
    'actionCols' => 'flex items-end gap-3',
    'submitLabel' => 'Filter',
    'submitIcon' => null,
    'liveSearch' => true,
    'tableTarget' => null,
    'paginationTarget' => null,
    'mobileOpen' => false,
])

@php
    $queryParams = request()->except(['page', 'tab']);
    $activeFilters = array_filter($queryParams, fn($val) => $val !== null && $val !== '' && $val !== 'ALL' && $val !== 'all');
    $activeFilterCount = count($activeFilters);
    $isFiltered = $hasReset || ($resetUrl && $activeFilterCount > 0);
    $isMobileOpen = filter_var($mobileOpen, FILTER_VALIDATE_BOOLEAN);
    $isLiveSearch = filter_var($attributes->get('live-search', $liveSearch), FILTER_VALIDATE_BOOLEAN);
    $filterBodyId = 'filter-body-' . substr(md5($action . ($tableTarget ?? '') . uniqid('', true)), 0, 6);
@endphp

@once('filter-card-styles')
<style>
    @media (max-width: 639px) {
        .filter-collapse-wrap {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            visibility: hidden;
            transition: grid-template-rows 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease, visibility 0s linear 220ms;
        }
        .filter-collapse-wrap[data-open="true"] {
            grid-template-rows: 1fr;
            opacity: 1;
            visibility: visible;
            transition: grid-template-rows 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease, visibility 0s linear 0s;
        }
        .filter-collapse-wrap > .filter-collapse-inner {
            min-height: 0;
            overflow: hidden;
        }
        .filter-collapse-wrap[data-open="true"] > .filter-collapse-inner {
            padding-top: 0.75rem;
        }
    }
    [data-filter-toggle][aria-expanded="true"] [data-filter-chevron] {
        transform: rotate(180deg);
    }
    @media (prefers-reduced-motion: reduce) {
        .filter-collapse-wrap,
        .filter-collapse-wrap[data-open="true"],
        [data-filter-chevron] {
            transition: none !important;
        }
    }
</style>
@endonce

<div {{ $attributes->except(['live-search', 'table-target', 'pagination-target', 'mobile-open'])->merge(['class' => 'bg-white rounded-3xl border border-wukirsari-border/80 shadow-xs p-3.5 sm:p-5 mb-5 sm:mb-6 filter-card-web']) }} data-filter-card="true">
    <div class="sm:hidden flex items-center justify-between gap-2">
        <button type="button"
                data-filter-toggle="true"
                data-has-active="{{ $isFiltered ? 'true' : 'false' }}"
                aria-expanded="{{ $isMobileOpen ? 'true' : 'false' }}"
                aria-controls="{{ $filterBodyId }}"
                class="btn-sm flex-1 min-w-0 px-3.5 rounded-xl border inline-flex items-center justify-between gap-2 cursor-pointer transition-colors {{ $isFiltered ? 'border-wukirsari-primary/40 bg-wukirsari-sage/45 hover:bg-wukirsari-sage text-merapiText-primary' : 'border-wukirsari-border bg-wukirsari-cream/70 hover:bg-wukirsari-sage text-merapiText-primary' }}">
            <span class="inline-flex items-center gap-2 min-w-0">
                <x-icon name="search" class="w-4 h-4 shrink-0 text-wukirsari-primary" />
                <span data-toggle-label class="truncate">{{ $isMobileOpen ? 'Tutup Filter' : 'Filter Data' }}</span>
                <span data-filter-count class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-wukirsari-primary text-white text-xs font-bold leading-none tabular-nums {{ $activeFilterCount > 0 ? '' : 'hidden' }}">{{ $activeFilterCount }}</span>
            </span>
            <x-icon name="chevron-down" data-filter-chevron="true" class="w-4 h-4 shrink-0 text-merapiText-secondary transition-transform duration-200" />
        </button>
        @if($resetUrl)
            <a href="{{ $resetUrl }}"
               data-role="clear-filter-mobile"
               aria-label="Reset filter"
               class="btn-sm shrink-0 px-3.5 rounded-xl border border-wukirsari-border bg-white hover:bg-rose-50 text-merapiText-secondary hover:text-rose-700 inline-flex items-center justify-center gap-1 whitespace-nowrap transition-colors {{ $isFiltered ? '' : 'hidden' }}">
                <x-icon name="x-mark" class="w-3.5 h-3.5 shrink-0" />
                <span>Reset</span>
            </a>
        @endif
    </div>

    <form id="{{ $filterBodyId }}"
          data-filter-form="true"
          data-open="{{ $isMobileOpen ? 'true' : 'false' }}"
          method="{{ strtoupper($method) === 'POST' ? 'POST' : 'GET' }}"
          action="{{ $action }}"
          @if($isLiveSearch)
              data-live-filter="true"
              data-reset-url="{{ $resetUrl }}"
              @if($tableTarget) data-table-target="{{ $tableTarget }}" @endif
              @if($paginationTarget) data-pagination-target="{{ $paginationTarget }}" @endif
          @endif
          class="filter-collapse-wrap sm:block sm:mt-0">
        <div class="filter-collapse-inner space-y-4">
        @if(strtoupper($method) === 'POST')
            @csrf
        @endif

        @if(isset($header))
            {{ $header }}
        @endif

        @if($grid)
            <div class="grid {{ $gridCols }} gap-3">
                {{ $slot }}

                @if(!isset($actions))
                <div class="{{ $actionCols }}">
                    <button type="submit" class="btn-sm flex-1 px-3.5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white transition-colors shadow-xs hover:shadow active:scale-95 cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-icon :name="$submitIcon ?? 'search'" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $submitLabel }}</span>
                    </button>
                    @if($resetUrl)
                        <a href="{{ $resetUrl }}"
                           data-role="clear-filter"
                           class="btn-sm px-3.5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-secondary hover:text-rose-700 transition-colors inline-flex items-center justify-center gap-1 whitespace-nowrap shadow-2xs {{ $isFiltered ? '' : 'hidden' }}"
                           title="Reset seluruh filter">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
                @else
                    {{ $actions }}
                @endif
            </div>
        @else
            <div class="flex flex-wrap items-center gap-3 min-w-0">
                {{ $slot }}

                @if(!isset($actions))
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="submit" class="btn-sm flex-1 sm:flex-none px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white transition-colors shadow-xs hover:shadow active:scale-95 cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-icon :name="$submitIcon ?? 'search'" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $submitLabel }}</span>
                    </button>
                    @if($resetUrl)
                        <a href="{{ $resetUrl }}"
                           data-role="clear-filter"
                           class="btn-sm px-3.5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-secondary hover:text-rose-700 transition-colors inline-flex items-center justify-center gap-1 whitespace-nowrap shadow-2xs {{ $isFiltered ? '' : 'hidden' }}"
                           title="Reset pencarian">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
                @else
                    {{ $actions }}
                @endif
            </div>
        @endif
        </div>
    </form>
</div>

@once('filter-card-toggle-script')
<script>
(function() {
    'use strict';

    document.addEventListener('click', function(e) {
        var toggleBtn = e.target.closest('[data-filter-toggle="true"]');
        if (!toggleBtn) return;

        var card = toggleBtn.closest('[data-filter-card="true"]');
        var targetId = toggleBtn.getAttribute('aria-controls');
        var form = targetId ? document.getElementById(targetId) : (card ? card.querySelector('form[data-filter-form="true"]') : null);
        if (!form) return;

        var isCurrentlyOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
        var nextOpen = !isCurrentlyOpen;

        form.setAttribute('data-open', nextOpen ? 'true' : 'false');
        toggleBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');

        var labelEl = toggleBtn.querySelector('[data-toggle-label]');
        if (labelEl) {
            labelEl.textContent = nextOpen ? 'Tutup Filter' : 'Filter Data';
        }
    });
})();
</script>
@endonce

@if($isLiveSearch)
@once('card-filter-live-search')
<script>
(function() {
    'use strict';

    var debounceTimer = null;
    var abortController = null;

    function getFormQueryString(form) {
        var formData = new FormData(form);
        var params = new URLSearchParams();
        for (var pair of formData.entries()) {
            var key = pair[0];
            var val = pair[1];
            if (key === '_token' || key === '_method') continue;
            if (typeof val === 'string' && val.trim() !== '' && val.trim() !== 'ALL' && val.trim() !== 'all') {
                params.append(key, val.trim());
            }
        }
        return params.toString();
    }

    function countActiveFilters(form) {
        var count = 0;
        var inputs = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
        inputs.forEach(function(input) {
            if (input.disabled) return;
            if (input.type === 'radio') {
                if (input.checked) {
                    var radioVal = (input.value || '').trim();
                    if (radioVal !== '' && radioVal !== 'ALL' && radioVal !== 'all') {
                        count++;
                    }
                }
                return;
            }
            if (input.type === 'checkbox') {
                if (input.checked) count++;
                return;
            }
            if (input.closest('.hidden')) return;

            var val = (input.value || '').trim();
            if (val === '' || val === 'ALL' || val === 'all') return;
            if (input.tagName === 'SELECT' && (input.name === 'sort_by' || input.name === 'sort_order') && input.selectedIndex === 0) {
                return;
            }
            count++;
        });
        return count;
    }

    function updateClearButtonState(form) {
        var activeCount = countActiveFilters(form);
        var hasValue = activeCount > 0;
        var clearBtn = form.querySelector('[data-role="clear-filter"]');
        if (clearBtn) {
            clearBtn.classList.toggle('hidden', !hasValue);
        }

        var card = form.closest('[data-filter-card="true"]');
        if (!card) return;

        var mobileResetBtn = card.querySelector('[data-role="clear-filter-mobile"]');
        if (mobileResetBtn) {
            mobileResetBtn.classList.toggle('hidden', !hasValue);
        }

        var countBadge = card.querySelector('[data-filter-count]');
        if (countBadge) {
            countBadge.textContent = String(activeCount);
            countBadge.classList.toggle('hidden', !hasValue);
        }

        var toggleBtn = card.querySelector('[data-filter-toggle="true"]');
        if (toggleBtn) {
            toggleBtn.setAttribute('data-has-active', hasValue ? 'true' : 'false');
            toggleBtn.classList.toggle('border-wukirsari-primary/40', hasValue);
            toggleBtn.classList.toggle('bg-wukirsari-sage/45', hasValue);
            toggleBtn.classList.toggle('border-wukirsari-border', !hasValue);
            toggleBtn.classList.toggle('bg-wukirsari-cream/70', !hasValue);
        }
    }

    function resolveTableContainer(form, rootDoc) {
        var root = rootDoc || document;
        var customSel = form ? form.dataset.tableTarget : null;
        if (customSel && customSel.trim() !== '') {
            var el = root.querySelector(customSel);
            if (el) return el;
        }

        // 1. Element with explicit data-table-container or class table-custom-container
        var explicit = root.querySelector('[data-table-container], .table-custom-container');
        if (explicit) return explicit;

        // 2. Element sibling following the filter card
        var card = form ? (form.closest('[data-filter-card], .filter-card-web') || form.parentElement) : null;
        if (card) {
            var next = card.nextElementSibling;
            while (next) {
                if (next.querySelector('table') || next.tagName === 'TABLE') {
                    return next;
                }
                next = next.nextElementSibling;
            }
        }

        // 3. Fallback: find any table and its outer card
        var anyTable = root.querySelector('main table, #print-area table, table');
        if (anyTable) {
            return anyTable.closest('.rounded-2xl, .rounded-3xl, .shadow-xs, .shadow-2xs, .overflow-hidden') || anyTable.parentElement;
        }

        return null;
    }

    function resolvePaginationContainer(form, rootDoc, tableContainer) {
        var root = rootDoc || document;
        var customSel = form ? form.dataset.paginationTarget : null;
        if (customSel && customSel.trim() !== '') {
            var el = root.querySelector(customSel);
            if (el) return el;
        }

        var explicit = root.querySelector('[data-pagination-container], .pagination-container');
        if (explicit) return explicit;

        if (tableContainer && tableContainer.nextElementSibling) {
            var next = tableContainer.nextElementSibling;
            if (next.matches && (next.matches('.pagination-container, nav[role="navigation"]') || next.querySelector('nav[role="navigation"], .pagination'))) {
                return next;
            }
        }

        var nav = root.querySelector('nav[role="navigation"], .pagination');
        if (nav) return nav.parentElement;

        return null;
    }

    function fetchFilteredData(form, targetUrl, pushState) {
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        var tableContainer = resolveTableContainer(form, document);
        var pagContainer = resolvePaginationContainer(form, document, tableContainer);

        if (tableContainer) {
            tableContainer.classList.add('opacity-50', 'pointer-events-none', 'transition-opacity', 'duration-150');
        }

        fetch(targetUrl, {
            signal: abortController.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text();
        })
        .then(function(html) {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');

            var newTable = resolveTableContainer(form, doc);
            var newPag = resolvePaginationContainer(form, doc, newTable);

            if (newTable && tableContainer) {
                tableContainer.innerHTML = newTable.innerHTML;
            }

            if (pagContainer && newPag && pagContainer !== tableContainer && !tableContainer.contains(pagContainer)) {
                if (newPag.innerHTML.trim() !== '') {
                    pagContainer.innerHTML = newPag.innerHTML;
                    pagContainer.classList.remove('hidden');
                } else {
                    pagContainer.innerHTML = '';
                    pagContainer.classList.add('hidden');
                }
            }

            var summarySelectors = ['[data-summary-badge]', '.filter-summary-badge', '[data-filter-summary]'];
            summarySelectors.forEach(function(sel) {
                var oldEls = document.querySelectorAll(sel);
                var newEls = doc.querySelectorAll(sel);
                if (oldEls.length && newEls.length) {
                    oldEls.forEach(function(el, i) {
                        if (newEls[i]) el.innerHTML = newEls[i].innerHTML;
                    });
                }
            });

            var oldBar = form.querySelector('.filter-actions-bar');
            var newBar = doc.querySelector('.filter-actions-bar');
            if (oldBar && newBar) {
                oldBar.innerHTML = newBar.innerHTML;
            }

            if (pushState !== false) {
                window.history.replaceState({ liveSearchUrl: targetUrl }, '', targetUrl);
            }

            var errNotice = form.querySelector('[data-filter-error]');
            if (errNotice) errNotice.remove();

            if (typeof window.setupConfirmInterceptors === 'function') {
                window.setupConfirmInterceptors();
            }
            document.dispatchEvent(new CustomEvent('live-filter:updated', { detail: { url: targetUrl } }));
        })
        .catch(function(err) {
            if (err.name !== 'AbortError') {
                console.error('Live filter error:', err);
                if (typeof window.showToast === 'function') {
                    window.showToast('Gagal memuat hasil filter. Periksa koneksi lalu coba lagi.', 'error');
                }
                var existingErr = form.querySelector('[data-filter-error]');
                if (!existingErr) {
                    var errEl = document.createElement('div');
                    errEl.setAttribute('data-filter-error', 'true');
                    errEl.setAttribute('role', 'alert');
                    errEl.className = 'p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold';
                    errEl.textContent = 'Gagal memuat data filter. Silakan klik tombol Filter atau muat ulang halaman.';
                    form.appendChild(errEl);
                }
            }
        })
        .finally(function() {
            if (tableContainer) {
                tableContainer.classList.remove('opacity-50', 'pointer-events-none');
            }
        });
    }

    function triggerSearch(form, immediate) {
        clearTimeout(debounceTimer);
        updateClearButtonState(form);

        var action = form.getAttribute('action') || window.location.pathname;
        var qs = getFormQueryString(form);
        var url = action + (qs ? ('?' + qs) : '');

        if (immediate) {
            fetchFilteredData(form, url, true);
        } else {
            debounceTimer = setTimeout(function() {
                fetchFilteredData(form, url, true);
            }, 300);
        }
    }

    // Input event (debounced for text search)
    document.addEventListener('input', function(e) {
        var form = e.target.closest('form[data-live-filter="true"]');
        if (!form) return;
        triggerSearch(form, false);
    });

    // Change event (immediate for select, date, radio, checkbox)
    document.addEventListener('change', function(e) {
        var form = e.target.closest('form[data-live-filter="true"]');
        if (!form) return;
        if (e.target.tagName === 'SELECT' || e.target.type === 'checkbox' || e.target.type === 'radio' || e.target.type === 'date') {
            triggerSearch(form, true);
        }
    });

    // Submit event (prevent full page reload)
    document.addEventListener('submit', function(e) {
        var form = e.target.closest('form[data-live-filter="true"]');
        if (!form) return;
        e.preventDefault();
        triggerSearch(form, true);
    });

    // Clear / Reset button click (desktop inside form + mobile header)
    document.addEventListener('click', function(e) {
        var clearBtn = e.target.closest('[data-role="clear-filter"], [data-role="clear-filter-mobile"]');
        if (!clearBtn) return;

        var card = clearBtn.closest('[data-filter-card="true"]');
        var form = clearBtn.closest('form[data-live-filter="true"]')
            || (card ? card.querySelector('form[data-live-filter="true"]') : null);
        if (!form) return;

        e.preventDefault();
        form.querySelectorAll('input:not([type="hidden"]), textarea').forEach(function(el) {
            if (el.type === 'checkbox' || el.type === 'radio') {
                el.checked = false;
            } else {
                el.value = '';
            }
        });
        form.querySelectorAll('select').forEach(function(el) {
            el.selectedIndex = 0;
            el.dispatchEvent(new Event('change', { bubbles: false }));
        });
        var defaultRadio = form.querySelector('input[type="radio"][value=""]');
        if (defaultRadio) {
            defaultRadio.checked = true;
        }

        updateClearButtonState(form);
        var resetUrl = form.dataset.resetUrl || form.getAttribute('action') || window.location.pathname;
        fetchFilteredData(form, resetUrl, true);
    });

    // Pagination link clicks (smooth AJAX paging)
    document.addEventListener('click', function(e) {
        var pageLink = e.target.closest('nav[role="navigation"] a, .pagination a, .pagination-container a');
        if (!pageLink || !pageLink.href) return;
        if (pageLink.origin !== window.location.origin) return;
        if (pageLink.pathname !== window.location.pathname) return;
        if (pageLink.closest('#adminSidebar, header, footer')) return;

        var form = document.querySelector('form[data-live-filter="true"]');
        if (!form) return;

        e.preventDefault();
        fetchFilteredData(form, pageLink.href, true);
    });

    // Browser back / forward buttons
    window.addEventListener('popstate', function() {
        var form = document.querySelector('form[data-live-filter="true"]');
        if (!form) return;
        fetchFilteredData(form, window.location.href, false);
    });
})();
</script>
@endonce
@endif
