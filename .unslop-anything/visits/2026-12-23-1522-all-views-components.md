# Dr. Unslopovich's diagnosis

Verdict: The brand palette is strong on paper, yet the live Blade templates still ship an invisible unread dot, hardcoded profit-allocation bars, a confirm modal that hijacks Enter, and 32px modal close buttons.
Stack: Laravel 12 MVC, Blade templates, Tailwind CSS CDN (`partials/design-tokens.blade.php`), vanilla JS (web app + public marketing site)
Reviewed: Code-only review (profile: Web app with source) of all `resources/views/` pages, modals/popups, actions, notifications, layouts, badges, and all 13 files in `resources/views/components/` (50 files scanned by detector, 296 raw hits, 0 unreadable, 0 skipped).
Score: 13/24 Admitted  Task path 2 · Truth 2 · Native fit ~3 · States ~2 · Access ~2 · Specificity 2
Performance: Not profiled. Static leads: `toastProgressBar` (`components/toast.blade.php:117`) and `scanLaser` (`admin/scanner.blade.php:6`) animate layout properties (`width` and `top`) instead of `transform`; `cdn.tailwindcss.com` is still used at runtime (`partials/design-tokens.blade.php:7`).

## Critical
- `resources/views/admin/notifications.blade.php:197` Unread notification dot has class `wukirsari-primary` (missing `bg-` prefix), so the unread indicator is invisible -> change to `bg-wukirsari-primary` (and ensure unread state is not conveyed by dot alone; bold title already helps).
- `resources/views/admin/reports.blade.php:596-607` "Visualisasi Alokasi Biaya & Margin Laba" bar and legend hardcode `45% / 20% / 10% / 7% / 18%` right below real `Rp {{ number_format($grossIncome) }}` -> compute percentages from actual expense categories and net profit, or remove the static bar until real breakdown data is wired.
- `resources/views/admin/partials/confirm-modal.blade.php:217-225` Global `keydown` listener intercepts `Enter` anywhere in the page while the modal is open and calls `btnSubmit.click()`, even when focus is on **Batal** or **Tutup (X)** — causing accidental destructive submissions -> only confirm when `Enter` is not pressed on a button/link, or rely on native button activation / `<dialog>`.
- `resources/views/admin/partials/confirm-modal.blade.php:147` `btnSubmit.className = ...` overwrites `btn-sm` and `inline-flex items-center justify-center` from line 50, changing button height and alignment vs **Batal** when opened -> toggle only color classes with `classList`, preserving `btn-sm`.
- `resources/views/admin/packages.blade.php:271,279` Modal `modalCreatePackage` sets `aria-labelledby="modalCreatePkgTitle"`, but the `<h2>` on line 279 has no `id="modalCreatePkgTitle"` -> add the matching `id`.
- `resources/views/admin/armada.blade.php:214`, `resources/views/admin/expenses.blade.php:413,513,633`, `resources/views/admin/packages.blade.php:283,385`, `resources/views/admin/schedules.blade.php:211,266` Modal close buttons are `w-8 h-8` (32×32px), below the 44×44px mobile touch target required by `DESIGN/STYLEGUIDE.md` and `AGENT.md` -> use `.btn-icon`.
- `resources/views/admin/bookings.blade.php:25,813`, `admin/expenses.blade.php:72`, `admin/packages.blade.php:293,297,304,308,312,344,351,356,447`, `admin/reviews.blade.php:50,217`, `admin/schedules.blade.php:220` (15 hits) Form `<label>` elements lack `for` matching input `id` -> pair every `<label for="...">` with an `id="..."` on its control so screen readers and label clicks work.

## Noticeable
- `resources/views/components/toast.blade.php:20,25,28,36,46,84,148` Wrong icons (`warning` uses `x-mark`, `info` uses `eye` even though `components/icon.blade.php` has `'info'`), error toasts use `role="status"` instead of `role="alert"`, error/validation toasts auto-dismiss after 3.8s, and comments still reference `POS-Apotek` (also `layouts/admin.blade.php:30`) -> use proper warning/info icons, `role="alert"` for errors, keep error toasts visible until dismissed (or much longer), and clean leftover comments.
- `resources/views/components/alert.blade.php:18-19,25,40` Same icon bug (`warning` -> `x-mark`, `info` -> `eye`), missing `role="alert"`/`role="status"`, and brittle `this.closest('[class*="rounded-2xl"]').remove()` close handler -> fix icons, add semantic `role`, and use `data-alert-root`.
- `resources/views/components/badge.blade.php:13,15` Off-palette colors: `COMPLETED` uses `purple-*` and `ON_TRIP` uses `blue-*` instead of `DESIGN/STYLEGUIDE.md` semantic tokens (`slate-*` / `sky-*`) -> map to `slate-*` / `sky-*`. Same off-palette `purple-*`/`indigo-*` appears in `admin/expenses.blade.php:243`, `admin/notifications.blade.php:49`, `admin/packages.blade.php:195`, `admin/reports.blade.php:598,605`, and `admin/security.blade.php:457`, plus `blue-*` in `admin/partials/confirm-modal.blade.php:28,159`.
- `resources/views/components/stat-card.blade.php:46,55,73,75,86` Inconsistent card radius between delta (`rounded-2xl`) and non-delta (`rounded-3xl`) branches, duplicate Tailwind classes (`text-xs sm:text-xs`, `text-xs text-xs`), and `transition-all` on static `<div>` cards; delta badge (`+15%`) lacks a built-in comparison period label unless caller supplies `subtext` -> unify radius/classes and drop `transition-all`.
- `resources/views/components/stepper.blade.php:9-47` Active step has no `aria-current="step"` -> add `aria-current="step"` on the current step.
- `resources/views/admin/partials/confirm-modal.blade.php` & other modals (`admin/armada.blade.php:199`, `admin/bookings.blade.php:631,700`, `admin/expenses.blade.php:400`, `admin/reviews.blade.php:191`) Missing `aria-labelledby` on several dialogs and no focus move/trap/restore when opening/closing `confirm-modal` -> add `aria-labelledby` everywhere and manage focus properly (or migrate to `<dialog>`).
- `resources/views/components/toast.blade.php:117` & `resources/views/admin/scanner.blade.php:6` `@keyframes toastProgressBar` animates `width` and `scanLaser` animates `top` -> switch to `transform: scaleX()` / `transform: translateY()` with `transform-origin`.
- `resources/views/admin/settings.blade.php:299` Leftover HTML entity em dash `&mdash;` in `Slide 01 &mdash; Background Utama Beranda` (contrary to `anti-slop/followup-001` claim of 0 em dashes) -> replace with `-` or `:`.
- `resources/views/admin/notifications.blade.php:176` Notification row is a clickable `<div>` with `onclick` + `onkeydown` instead of semantic link/button inside -> keep link semantic or wrap primary action in `<a href>` / `<button>`.
- `resources/views/booking/payment.blade.php:138` `focus:outline-none` on `#paymentMethodGroup` -> rely on global `:focus-visible` rule from `design-tokens.blade.php`.
- `resources/views/home.blade.php:53` Gradient text (`text-transparent bg-clip-text bg-gradient-to-r`) on the hero `<h1>` -> use crisp solid white (or subtle gold accent if desired).
- Detector systemic tells across views: `tracked-caps-label` (91 hits across 22 files, notably `admin/reports.blade.php` 16, `booking/success.blade.php` 13, `admin/bookings.blade.php` 10, `admin/scanner.blade.php` 9, `components/toast.blade.php` 3, `components/admin/header.blade.php` 1), `transition-all` (32 hits across 32 files including `components/action-button.blade.php:84` and `components/admin/filter-card.blade.php:46,67`), `heavy-weight` `font-black` (13 hits across 13 files including `components/admin/header.blade.php:12`, `admin/partials/sidebar.blade.php:10`, `admin/partials/confirm-modal.blade.php:36`, conflicting with `STYLEGUIDE.md` 800 `font-extrabold`), `glow-shadow` (12 hits in `toast.blade.php`, `scanner.blade.php`, `home.blade.php`), and `hover-scale` (18 hits across 5 files).

## Minor
- `resources/views/components/admin/filter-card.blade.php:46,67` Uses `rounded-xl` in grid mode vs `rounded-lg` in non-grid mode -> pick one radius consistently.
- `resources/views/components/admin/table.blade.php:61,72,79` Renders `{!! $card['title'] !!}` unescaped — ensure callers always escape user data (`e()`).
- `resources/views/admin/scanner.blade.php:390` Backdrop click closes via `<div onclick="closeModal()">` (fine for pointer backdrop if Escape/close button work, though `<dialog>` handles it natively).
- `resources/views/admin/reports.blade.php:436,531,542,553` & `legal/terms.blade.php:81` Detector `invented-stat` false-positive leads on computed percentages (`100,0%` omzet row and policy refund percentage in T&C) — safe to ignore.
- `resources/views/welcome.blade.php:134` `off-grid-spacing` in unused Laravel default `welcome.blade.php`.
- `resources/views/admin/bookings.blade.php:458` & `resources/views/admin/dashboard.blade.php:557` Duplicate `modalBookingDetail` markup in both views -> extract into a shared partial.
- `resources/views/components/toast.blade.php:11-39` Colored glow shadows (`shadow-emerald-600/15`, etc.) -> use neutral soft elevation (`shadow-lg`).
- Plus `status-dot` (40 hits in 13 files) and `icon-tile` (40 hits in 14 files) detector leads requiring screen-by-screen visual triage.

## Ask first
- `resources/views/home.blade.php:53` Removing the emerald-to-white gradient text on the hero `<h1>` changes the main headline visual styling on the homepage -> confirm if you want crisp solid `#FFFFFF`.
- `resources/views/admin/reports.blade.php:596-607` Replacing or removing the hardcoded `45%/20%/10%/7%/18%` cost allocation bar changes what financial breakdown admins see -> confirm whether real category percentages exist in the controller or if the static bar should be removed.
- `resources/views/components/badge.blade.php:13,15` Changing `COMPLETED` from `purple-*` to `slate-*` (or `emerald-*`) and `ON_TRIP` from `blue-*` to `sky-*` updates status colors across admin tables -> confirm preferred mapping.
- `resources/views/admin/partials/sidebar.blade.php`, `layouts/app.blade.php`, and modals: Converting custom modal `<div>` overlays to native `<dialog>` changes animation/backdrop behavior slightly.

## Worth keeping
- `resources/views/partials/design-tokens.blade.php`: Solid color/font tokens, global `:focus-visible` outlines (dark & light variants), `min-height: 44px` + `16px` mobile inputs, `prefers-reduced-motion` block, and `.btn-lg/.btn-md/.btn-sm/.btn-icon` scale.
- `resources/views/components/admin/filter-card.blade.php`: Live filter with debounce, `AbortController`, URL `replaceState`, `popstate` support, and visible error state (`[data-filter-error]` + toast).
- `resources/views/components/action-button.blade.php`: Centralized SVG icon action buttons with `btn-icon`, `aria-label`, and consistent semantic colors.
- `resources/views/admin/partials/sidebar.blade.php` & `layouts/admin.blade.php`: Clean skip link, consistent `h-11` nav rows, and real DB `$unreadNotificationsCount`.

## Not checked
- Running browser screenshots at 375, 768, 1280, and 1920px, dark mode, and 200% zoom (code-only review; no live dev server/browser run in this session).
- Runtime contrast, horizontal overflow, keyboard tab order, and DOM probe metrics on rendered pages.
- Performance profiling (Core Web Vitals, scroll/typing latency, modal open frame time).
- `resources/views/vendor/pagination/*` (Laravel vendor templates).
- Unused template leftovers (`welcome.blade.php`, `booking.blade.php`, `packages/index.blade.php`) beyond detector triage.
