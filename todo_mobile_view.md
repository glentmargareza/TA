# Todo Perbaikan Tampilan Mobile (360px–390px) — Jeep Wukirsari

Status keseluruhan: Dalam pengerjaan bertahap (Gelombang 1 → 4).
Prinsip: perubahan minimal tepat sasaran (`ponytail`), patuh `DESIGN/STYLEGUIDE.md`, tidak merusak tampilan desktop atau logika bisnis.

---

## Gelombang 1 — Perbaikan Layout Rusak & Alur Booking Wisatawan

- [x] **#1 — Kontrol slider Hero terpotong di 360px & 390px (`R-03`)**
  - Target: `resources/views/home.blade.php`
  - Kriteria selesai: seluruh indikator `01`–`05` dan tombol prev/next/pause muat dan dapat diklik (44×44px) di 360px & 390px tanpa clipping `overflow-hidden`; desktop (`>=640px`) tetap 1 baris horizontal.

- [x] **#2 — Tombol CTA Hero rawan wrap/clipping vertikal di 360px (`R-03`)**
  - Target: `resources/views/home.blade.php`, `resources/views/partials/design-tokens.blade.php`
  - Kriteria selesai: tombol "Booking Sekarang" dan "Jelajahi Paket" tidak terpotong di 360px (`flex-col sm:flex-row`), `.btn-lg`/`.btn-md` memakai `min-height` (tanpa `height` kaku yang memotong teks saat zoom 200%); desktop tetap berdampingan 52px.

- [x] **#4 — Kartu sesi booking berupa `<div>` klikable + backdrop modal non-semantik (`R-32`, `R-39`)**
  - Target: `resources/views/booking/create.blade.php` (utama wisatawan), serta cek aksesibilitas backdrop modal pada `auth/profile.blade.php`, `admin/bookings.blade.php`, `admin/dashboard.blade.php`, `admin/expenses.blade.php`, `admin/reviews.blade.php`, `admin/scanner.blade.php`, `admin/schedules.blade.php`.
  - Kriteria selesai: kartu pilihan sesi di `booking/create` menggunakan `<button type="button" role="radio" aria-checked="...">` dengan atribut `disabled` native untuk sesi penuh/lewat; backdrop modal yang hanya berfungsi sebagai penutup klik luar tidak mengorbankan navigasi keyboard/Escape.

- [x] **#5 — Target sentuh `<44px` di halaman wisatawan (`R-03`)**
  - Target:
    - `resources/views/layouts/app.blade.php` (link drawer mobile & footer)
    - `resources/views/auth/verify-otp.blade.php` (kotak OTP 360px & link kembali/kirim ulang)
    - `resources/views/auth/login.blade.php` & `resources/views/auth/register.blade.php`
    - `resources/views/auth/profile.blade.php` (tombol modal edit profil)
    - `resources/views/reviews/index.blade.php` (tombol modal tulis ulasan)
    - `resources/views/packages/show.blade.php` (link & tombol modal foto)
    - `resources/views/ticket/show.blade.php`, `resources/views/booking/success.blade.php`
    - `resources/views/home.blade.php` (link ulasan), `resources/views/legal/terms.blade.php`, `resources/views/legal/privacy.blade.php`
    - `resources/views/booking/payment.blade.php` (`btnChooseOtherMethod`)
    - `resources/views/booking/create.blade.php` (link sticky bar & sel kalender `min-h-[44px]`)
    - `resources/views/vendor/pagination/tailwind.blade.php`
  - Kriteria selesai: seluruh target interaktif mobile minimal 44px tinggi (dan kotak OTP >=44px lebar di 360px); ukuran desktop tetap rapi via `sm:`.

- [x] **#9 — Kontras warna gagal WCAG AA & em dash terlarang (`R-25`, `R-02`)**
  - Target: `resources/views/booking/payment.blade.php`, `resources/views/home.blade.php`, `resources/views/auth/profile.blade.php`, `resources/views/packages/show.blade.php`, `resources/views/reviews/index.blade.php`, `resources/views/admin/scanner.blade.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/layouts/app.blade.php`
  - Kriteria selesai: 0 em dash di UI copy (`payment.blade.php:495`), badge CASH disabled `bg-slate-600`, bintang rating aktif `text-amber-700`, badge notif dashboard pakai token `sky-700`/`rose-700`/`amber-700`, teks error scanner kontras aman; tampilan desktop tetap selaras `STYLEGUIDE.md`.

---

## Gelombang 2 — Ruang Layar, Form & Modal HP

- [x] **#8 — Tipe input mobile (`tel` / `inputmode="numeric"`) untuk nomor HP & nominal (`R-03`)**
  - Target: `resources/views/auth/profile.blade.php`, `resources/views/admin/armada.blade.php`, `resources/views/admin/settings.blade.php`, `resources/views/admin/expenses.blade.php`
  - Kriteria selesai: semua input telepon pakai `type="tel" inputmode="tel" autocomplete="tel"`, semua input nominal teks pakai `inputmode="numeric"`; JS formatting & desktop tetap normal.

- [x] **#10 — Tinggi modal memakai `dvh` agar tombol Simpan terjangkau saat keyboard HP muncul (`R-03`)**
  - Target: `resources/views/auth/profile.blade.php`, `resources/views/admin/bookings.blade.php`, `resources/views/admin/expenses.blade.php`, `resources/views/admin/packages.blade.php`, `resources/views/admin/security.blade.php`
  - Kriteria selesai: seluruh modal menggunakan `max-h-[90dvh]` dengan area isi scrollable dan footer tombol tetap terjangkau; desktop tidak berubah.

- [x] **#11 — Hapus `pb-20` global dari `<main>` publik; pindah ke halaman yang punya sticky bottom bar (`R-03`)**
  - Target: `resources/views/layouts/app.blade.php`, `resources/views/packages/show.blade.php`, `resources/views/booking/create.blade.php`
  - Kriteria selesai: tidak ada ruang kosong 80px di atas footer halaman tanpa sticky bar; `packages/show` & `booking/create` tetap punya padding bawah aman terhadap sticky bar + `env(safe-area-inset-bottom)`; desktop tidak berubah.

- [x] **#14 — Perbaiki `100vh` & offset header mobile di halaman Auth & Error (`R-03`)**
  - Target: `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/auth/verify-otp.blade.php`, `resources/views/errors/layout.blade.php`
  - Kriteria selesai: memakai `100dvh` dengan offset `64px` di mobile (`sm:` `80px`); desktop tetap proporsional di tengah layar.

- [x] **#15 — Padatkan tinggi minimum Hero mobile & evaluasi label tombol Menu (`R-03`)**
  - Target: `resources/views/home.blade.php`, `resources/views/layouts/app.blade.php`
  - Kriteria selesai: hero mobile `min-h-[480px] sm:min-h-[640px]` agar lebih ringkas di HP kecil; evaluasi label "Menu" pada header 360px agar tidak overflow/sesak; desktop tidak berubah.

---

## Gelombang 3 — Halaman Admin Mobile (Operasional Loket)

- [x] **#3 — Kontrol tanggal kuota Armada wrap rapi di 360px (`R-03`)**
  - Target: `resources/views/admin/armada.blade.php`
  - Kriteria selesai: wrapper memakai `flex-wrap`, input tanggal `flex-1 min-w-[140px]`, tidak overflow di 360px; desktop tetap 1 baris.

- [x] **#6 — Aksi overlay gambar bukti pengeluaran hover-only & tombol kecil Notifikasi (`R-03`)**
  - Target: `resources/views/admin/expenses.blade.php`, `resources/views/admin/notifications.blade.php`
  - Kriteria selesai: tombol "Perbesar Gambar" / "Unduh" selalu terlihat di mobile (`opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100`) dengan min-h 44px di mobile; tombol "Tandai dibaca" mobile `w-11 h-11`; desktop tetap hover reveal.

- [x] **#7 — Hilangkan tumpukan 2 sticky header di Admin Mobile (`R-03`)**
  - Target: `resources/views/components/admin/header.blade.php`, `resources/views/admin/scanner.blade.php`
  - Kriteria selesai: `<x-admin.header>` dan header `scanner` memakai `md:sticky md:top-0` (tidak sticky di `<768px`), hanya topbar mobile `h-14` yang sticky di HP; desktop tetap sticky.

- [x] **#17 — Donut chart Dashboard & bingkai QR Scanner lega di 360px (`R-03`)**
  - Target: `resources/views/admin/dashboard.blade.php`, `resources/views/admin/scanner.blade.php`
  - Kriteria selesai: donut dashboard `w-[104px] h-[104px] sm:w-[125px] sm:h-[125px]` (`flex-wrap` aman), bingkai scanner `w-56 h-56 sm:w-72 sm:h-72` dengan padding `p-3 sm:p-6`; desktop tidak berubah.

---

## Gelombang 4 — Optimasi Kuota & Polesan (`unslop` + `ponytail`)

- [x] **#12 — Audit & hapus aset gambar tak terpakai (`public/images/*.jpg`, 1,64 MB) (`R-40`)**
  - Target: `public/images/jeep-thumb.jpg`, `public/images/merapi-bg.jpg` (grep seluruh repo terlebih dulu!)
  - Kriteria selesai: pastikan 0 referensi aktif di kode/DB/docs sebelum menghapus; dokumentasikan jika ada referensi yang menahan penghapusan.

- [x] **#13 — Hapus duplikasi `public/css/custom.css` & ringankan SVG dekoratif inline (`R-40`, Ponytail)**
  - Target: `resources/views/partials/design-tokens.blade.php`, `public/css/custom.css`, `resources/views/home.blade.php`
  - Kriteria selesai: grep seluruh repo untuk `custom.css` sebelum hapus `<link>`/file; pindahkan SVG pakis & eucalyptus besar dari HTML `home.blade.php` ke file statis `public/img/` yang dimuat dengan `loading="lazy"` (`hidden md:block`) tanpa mengubah tampilan desktop.

- [x] **#16 — Konsistensi token `sky-*`, fallback `prefers-reduced-motion`, & rapikan `tracked-caps-label` (`R-06`, `R-19`, `R-29`)**
  - Target: `resources/views/admin/bookings.blade.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/admin/scanner.blade.php`, `resources/views/auth/profile.blade.php`, `resources/views/components/toast.blade.php`, `resources/views/booking/success.blade.php`, `resources/views/ticket/check.blade.php`
  - Kriteria selesai: `blue-*` diganti `sky-*`, seluruh animasi punya fallback `prefers-reduced-motion: reduce`, label uppercase berlebih di kartu tiket dirapikan untuk keterbacaan HP.

- [x] **#18 — Seragamkan tautan Google Maps Basecamp** (`https://maps.app.goo.gl/4JDthdZY315Qpf6D6`)
  - Target: `resources/views/layouts/app.blade.php`, `resources/views/booking/success.blade.php`, `resources/views/ticket/show.blade.php`
  - Kriteria selesai: cek seluruh referensi `maps.app.goo.gl` di repo/docs/settings dan satukan ke satu sumber/konstanta resmi (catat bila ada dua URL berbeda yang perlu konfirmasi akhir user).

- [x] **#19 — Turunkan `font-black`, ganti `overflow-hidden` di `stat-card`, dan rapikan glow scanner (`R-06`, `R-12`, `R-03`)**
  - Target: `resources/views/ticket/show.blade.php`, `resources/views/admin/scanner.blade.php`, `resources/views/components/stat-card.blade.php`, `resources/css/app.css`
  - Kriteria selesai: badge status `ticket/show` memakai `font-bold`/`font-extrabold`, `stat-card` memakai `overflow-x-clip`, glow scanner diperhalus, transisi sidebar desktop dirapikan bila aman; desktop tetap rapi.

---

## Log Perubahan & Verifikasi

### Gelombang 1 (Selesai)
- **File diubah:** `home.blade.php`, `partials/design-tokens.blade.php`, `layouts/app.blade.php`, `booking/create.blade.php`, `booking/payment.blade.php`, `booking/success.blade.php`, `auth/verify-otp.blade.php`, `auth/login.blade.php`, `auth/register.blade.php`, `auth/profile.blade.php`, `reviews/index.blade.php`, `packages/show.blade.php`, `ticket/show.blade.php`, `legal/terms.blade.php`, `legal/privacy.blade.php`, `vendor/pagination/tailwind.blade.php`, `admin/scanner.blade.php`, `admin/dashboard.blade.php`.
- **Catatan #4:** Kartu sesi `booking/create` diubah ke `<button type="button" role="radio" aria-checked="...">` dengan `disabled` native + `role="radiogroup"`. Backdrop overlay modal tetap `<div>` karena membungkus elemen interaktif (tidak valid jadi `<button>`), Escape global & tombol tutup tetap aktif.
### Gelombang 2 (Selesai)
- **File diubah:** `auth/profile.blade.php`, `auth/login.blade.php`, `auth/register.blade.php`, `auth/verify-otp.blade.php`, `errors/layout.blade.php`, `layouts/app.blade.php`, `packages/show.blade.php`, `home.blade.php`, `booking/create.blade.php`, `admin/armada.blade.php`, `admin/settings.blade.php`, `admin/expenses.blade.php`, `admin/bookings.blade.php`, `admin/dashboard.blade.php`, `admin/packages.blade.php`, `admin/security.blade.php`, `tests/Feature/BookingPaymentTest.php`.
- **Perbaikan test terkait Gelombang 1:** Memperbarui assertion `BookingPaymentTest.php:1202` dari em dash (`—`) menjadi `:` sesuai perbaikan `R-02`.
- **Catatan #15:** Label `Menu` pada tombol hamburger tampil pada `min-[420px]:inline` agar header 360px tidak sesak/overflow bersama logo + tombol Booking.
### Gelombang 3 (Selesai)
- **File diubah:** `admin/armada.blade.php`, `admin/expenses.blade.php`, `admin/notifications.blade.php`, `components/admin/header.blade.php`, `admin/scanner.blade.php`, `admin/dashboard.blade.php`.
- **Verifikasi:** `php artisan view:cache && php artisan view:clear` **PASS**, `npm run build` **PASS** (16.61s).

### Gelombang 4 (Selesai)
- **File diubah / dibuat / dihapus:**
  - Dibuat: `public/img/fern-merapi.svg`, `public/img/eucalyptus-merapi.svg`
  - Dihapus (setelah grep 0 referensi aktif): `public/images/jeep-thumb.jpg` (997,6 KB), `public/images/merapi-bg.jpg` (642,7 KB), `public/css/custom.css` (duplikat `resources/css/app.css`)
  - Diubah: `home.blade.php` (`+16/-382` baris), `partials/design-tokens.blade.php`, `admin/bookings.blade.php`, `admin/dashboard.blade.php`, `admin/settings.blade.php`, `admin/scanner.blade.php`, `components/toast.blade.php`, `components/stat-card.blade.php`, `ticket/show.blade.php`, `booking/success.blade.php`, `ticket/check.blade.php`.
- **Catatan #18 (Google Maps — selesai):** seluruh referensi disatukan ke `https://maps.app.goo.gl/4JDthdZY315Qpf6D6` melalui `BasecampService::getSettings()['google_maps_url']` (`storage/app/basecamp_settings.json`, `BasecampService.php`, `AdminController.php`, `layouts/app.blade.php`, `booking/success.blade.php`, `ticket/show.blade.php`). Koordinat `DEFAULT_LAT/LNG` untuk hitungan jarak tidak diubah.
- **Verifikasi akhir:**
  - `php artisan view:cache && php artisan view:clear`: **PASS**
  - `npm run build`: **PASS** (`app-ckFjG_aQ.css` 147.63 kB / 21.83 kB gzip, 21.83s)
  - `unslop-anything` detector (`detect.js --platform web`): **229 → 212** (`em-dash: 1 → 0`, `tracked-caps-label: 77 → 65`, `glow-shadow: 3 → 1`, `reduced-motion: 5 → 4`, `heavy-weight: 10 → 9`).
  - `php artisan test --compact`: **95 passed (802 assertions)**, 1 gagal pre-existing di luar cakupan UI (`QuotaIntegrationTest::two_simultaneous_bookings_for_last_quota_only_one_succeeds:106` — pesan pending booking mencegah booking kedua dari commit `bfadcc8`).
  - **Playwright Live Check** (`360×740`, `390×844`, `1440×900`) pada 8 halaman publik (`/`, `/packages/short-trip`, `/booking`, `/login`, `/register`, `/ulasan`, `/syarat-ketentuan`, `/kebijakan-privasi`):
    - Horizontal overflow: **0** di semua halaman & viewport (`360/360`, `390/390`, `1440/1440`).
    - Tap target `<44px` visible di 360px & 390px: **0** (hanya skip-link `sr-only` `1px` saat belum fokus).
    - Hero slider controls (`#heroSlideButtons`): `anyOut=false`, `maxRight=249`, `minW=44`, `minH=44` (8 tombol muat di 360px & 390px).
    - Hero CTAs: 360px `328×52` (tumpuk penuh), 390px `358×52`, 1440px `229×52` & `161×52` (sejajar).
    - Booking session radios: `4` `<button role="radio">` terdeteksi live.
    - SVG dekoratif `fern-merapi.svg` & `eucalyptus-merapi.svg`: tidak diunduh di mobile (`nw:0`), termuat penuh di desktop (`complete:true`).
    - `pageerror` / request gagal (`>=400`): **0**.
