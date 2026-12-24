<!-- Google Fonts: Plus Jakarta Sans (Body/UI), Outfit (Display/Heading), Playfair Display & Caveat (Aksen) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600;700&family=Outfit:wght@500;600;700;800&family=Playfair+Display:ital,wght@0,600;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Tailwind CSS CDN dengan Konfigurasi Token Resmi (DESIGN/STYLEGUIDE.md) -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    wukirsari: {
                        primary: '#1E3F20',    // Deep Forest Green (Tombol Utama & Brand)
                        dark: '#142B16',       // Footer & Dark Container
                        hover: '#265029',      // Hover State
                        sage: '#E8EFE9',       // Background Fitur & Pill
                        cream: '#F7F7F2',      // Warm Background Utama
                        border: '#E2EAE3',     // Soft Border
                    },
                    merapiText: {
                        primary: '#19231A',    // Judul & Teks Kontras Tinggi
                        secondary: '#526054',  // Deskripsi & Caption
                        muted: '#5C6B5F',      // Sub-label & Placeholder (WCAG AA >= 4.5:1 di White/Cream/Sage)
                    },
                    sunrise: {
                        gold: '#F59E0B',       // Aksen Bintang & Golden Hour
                        amber: '#D97706',
                    },
                },
                fontFamily: {
                    sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                    display: ['"Outfit"', '"Plus Jakarta Sans"', 'sans-serif'],
                    heading: ['"Outfit"', '"Plus Jakarta Sans"', 'sans-serif'],
                    accent: ['"Playfair Display"', 'serif'],
                    script: ['"Caveat"', 'cursive'],
                },
                borderRadius: {
                    '2xl': '1rem',
                    '3xl': '1.5rem',
                    pill: '9999px',
                },
                borderColor: {
                    DEFAULT: '#E2EAE3',
                },
                divideColor: {
                    DEFAULT: '#E2EAE3',
                },
            },
        },
    };
</script>

<!-- Global Custom CSS (Scrollbar, Utilities) -->
<link rel="stylesheet" href="{{ asset('css/custom.css') }}">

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
        height: 52px;
        font-size: 16px;
        font-weight: 600;
    }
    .btn-md {
        min-height: 44px;
        height: 44px;
        font-size: 14px;
        font-weight: 600;
    }
    .btn-sm {
        min-height: 44px;
        height: 44px;
        font-size: 14px;
        font-weight: 600;
    }
    @media (min-width: 640px) {
        .btn-sm {
            min-height: 36px;
            height: 36px;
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
        select,
        textarea {
            min-height: 44px;
            font-size: 16px !important;
        }
    }
    [role="dialog"]:not(#modalReceiptLightbox) > div {
        max-height: 90dvh;
        overflow-y: auto;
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

        // Global Escape & focus-restore for topmost open [role="dialog"]
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            var dialogs = Array.prototype.slice.call(document.querySelectorAll('[role="dialog"]:not(.hidden)'));
            if (!dialogs.length) return;
            // Confirm modal has its own handler and highest z-index
            if (dialogs.some(function (d) { return d.id === 'globalCustomConfirmModal'; })) return;
            var top = dialogs.sort(function (a, b) {
                var za = parseInt(getComputedStyle(a).zIndex, 10) || 0;
                var zb = parseInt(getComputedStyle(b).zIndex, 10) || 0;
                return zb - za;
            })[0];
            if (!top) return;
            var closeBtn = top.querySelector('[data-modal-close], button[aria-label*="Tutup" i], button[title*="Tutup" i]');
            if (closeBtn) {
                closeBtn.click();
            } else {
                top.classList.add('hidden');
            }
        });
    })();
</script>
