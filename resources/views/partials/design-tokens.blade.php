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
</script>
