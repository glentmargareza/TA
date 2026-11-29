# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-11-29T09:52:26.095Z | Total halaman × viewport: **72**

## Perubahan sejak baseline
- **Temuan BARU**: 161
- **Temuan TERSELESAIKAN**: 828
- **Temuan Tetap**: 549
- Contoh baru: `desktop:02-package-detail-ketentuan|axe:heading-order|.font-accent:nth-child(2)`, `desktop:02-package-detail-ketentuan|hjump|h2 -> h4 (h4.text-xl.font-extrabold)`, `desktop:03-booking-create-empty|contrast|.text-rose-500`
- Contoh selesai: `desktop:01-home|axe:heading-order|.first\:lg\:pl-0 > .min-w-0 > .text-\[\#142B16\].leading-tight.sm\:text-base`, `desktop:01-home|axe:heading-order|.sm\:p-5.pt-5.sm\:pt-7:nth-child(1) > .w-full > .min-h-\[2\.5rem\].sm\:min-h-\[3rem\].mb-1 > .leading-tight.sm\:text-base`, `desktop:01-home|smallText|span.block.text-[9px]`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `01-home` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 0 | 0 |
| `02-package-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 9 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 5 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `05-booking-payment` | desktop | 0 | 0 | 0 | 0 | 2 | 1 | 0 | 0 | 5 | 0 | 1 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 6 | 1 | 0 | 0 | 3 | 0 | 1 | 0 |
| `07-ticket-show-public` | desktop | 0 | 0 | 0 | 0 | 10 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `08-reviews-index` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 1 |
| `09-legal-terms` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `10-legal-privacy` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `11-auth-login` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `12-auth-login-error` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `13-auth-register` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `14-user-profile` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `15-user-cek-tiket` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 1 |
| `16-admin-dashboard` | desktop | 0 | 0 | 0 | 0 | 14 | 1 | 0 | 0 | 10 | 0 | 1 | 0 |
| `17-admin-bookings` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 10 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | desktop | 0 | 0 | 0 | 0 | 15 | 2 | 0 | 0 | 10 | 0 | 1 | 0 |
| `19-admin-bookings-modal-assign` | desktop | 0 | 0 | 0 | 0 | 2 | 2 | 0 | 0 | 10 | 0 | 1 | 0 |
| `20-admin-bookings-modal-confirm` | desktop | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 10 | 0 | 1 | 0 |
| `21-admin-scanner` | desktop | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | desktop | 0 | 0 | 0 | 0 | 13 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `23-admin-armada` | desktop | 0 | 0 | 0 | 0 | 45 | 2 | 0 | 0 | 4 | 0 | 1 | 0 |
| `24-admin-packages` | desktop | 0 | 0 | 0 | 0 | 3 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `25-admin-schedules` | desktop | 0 | 0 | 0 | 0 | 7 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `26-admin-expenses` | desktop | 0 | 0 | 0 | 0 | 24 | 0 | 0 | 0 | 10 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | desktop | 0 | 0 | 0 | 0 | 25 | 3 | 0 | 0 | 6 | 0 | 1 | 0 |
| `28-admin-reports-laba-rugi` | desktop | 0 | 0 | 0 | 0 | 6 | 1 | 0 | 0 | 6 | 0 | 1 | 0 |
| `29-admin-reviews` | desktop | 0 | 0 | 0 | 0 | 26 | 1 | 0 | 0 | 3 | 0 | 1 | 0 |
| `30-admin-notifications` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 5 | 0 | 1 | 0 |
| `31-admin-settings-akun` | desktop | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 3 | 0 | 1 | 0 |
| `32-admin-settings-usaha` | desktop | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 0 | 2 | 0 | 1 | 0 |
| `33-admin-settings-beranda` | desktop | 0 | 0 | 0 | 0 | 4 | 4 | 0 | 0 | 2 | 0 | 2 | 0 |
| `34-admin-settings-operasional` | desktop | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 2 | 0 | 1 | 0 |
| `35-admin-settings-pembayaran` | desktop | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 5 | 0 | 1 | 0 |
| `01-home` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 22 | 0 | 6 | 0 | 0 | 0 |
| `02-package-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 20 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 20 | 0 | 1 | 0 | 1 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 0 | 9 | 1 | 45 | 0 | 1 | 0 | 1 | 0 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 0 | 9 | 1 | 45 | 0 | 1 | 0 | 1 | 0 |
| `05-booking-payment` | mobile | 0 | 0 | 0 | 0 | 2 | 1 | 10 | 0 | 5 | 0 | 1 | 0 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 0 | 6 | 1 | 11 | 0 | 3 | 0 | 1 | 0 |
| `07-ticket-show-public` | mobile | 0 | 0 | 0 | 0 | 10 | 1 | 13 | 0 | 2 | 0 | 1 | 0 |
| `08-reviews-index` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 20 | 0 | 1 | 0 | 1 | 1 |
| `09-legal-terms` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 11 | 0 | 2 | 0 | 0 | 0 |
| `10-legal-privacy` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 11 | 0 | 2 | 0 | 0 | 0 |
| `11-auth-login` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 15 | 0 | 1 | 0 | 1 | 0 |
| `12-auth-login-error` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 17 | 0 | 2 | 0 | 1 | 0 |
| `13-auth-register` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 18 | 0 | 1 | 0 | 1 | 0 |
| `14-user-profile` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 19 | 0 | 1 | 0 | 1 | 0 |
| `15-user-cek-tiket` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 13 | 0 | 1 | 0 | 1 | 1 |
| `16-admin-dashboard` | mobile | 0 | 0 | 0 | 0 | 9 | 1 | 29 | 0 | 10 | 0 | 1 | 0 |
| `17-admin-bookings` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 35 | 0 | 10 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | mobile | 0 | 0 | 0 | 0 | 12 | 2 | 42 | 0 | 10 | 0 | 1 | 0 |
| `19-admin-bookings-modal-assign` | mobile | 0 | 0 | 0 | 0 | 2 | 2 | 39 | 0 | 10 | 0 | 1 | 0 |
| `20-admin-bookings-modal-confirm` | mobile | 0 | 0 | 0 | 0 | 0 | 2 | 37 | 0 | 10 | 0 | 1 | 0 |
| `21-admin-scanner` | mobile | 0 | 0 | 0 | 0 | 2 | 0 | 22 | 0 | 3 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | mobile | 0 | 0 | 0 | 0 | 13 | 0 | 16 | 0 | 2 | 0 | 0 | 0 |
| `23-admin-armada` | mobile | 0 | 0 | 0 | 0 | 45 | 2 | 19 | 0 | 4 | 0 | 1 | 0 |
| `24-admin-packages` | mobile | 0 | 0 | 0 | 0 | 3 | 1 | 20 | 0 | 2 | 0 | 1 | 0 |
| `25-admin-schedules` | mobile | 0 | 0 | 0 | 0 | 7 | 1 | 19 | 0 | 2 | 0 | 1 | 0 |
| `26-admin-expenses` | mobile | 0 | 0 | 0 | 0 | 16 | 0 | 20 | 0 | 10 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | mobile | 0 | 0 | 0 | 0 | 40 | 3 | 22 | 0 | 5 | 0 | 1 | 0 |
| `28-admin-reports-laba-rugi` | mobile | 0 | 0 | 0 | 0 | 29 | 1 | 23 | 0 | 6 | 0 | 1 | 0 |
| `29-admin-reviews` | mobile | 0 | 0 | 0 | 0 | 12 | 1 | 22 | 0 | 3 | 0 | 1 | 0 |
| `30-admin-notifications` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 44 | 0 | 5 | 0 | 1 | 0 |
| `31-admin-settings-akun` | mobile | 0 | 0 | 0 | 0 | 0 | 5 | 30 | 0 | 3 | 0 | 1 | 0 |
| `32-admin-settings-usaha` | mobile | 0 | 0 | 0 | 0 | 0 | 7 | 27 | 0 | 2 | 0 | 1 | 0 |
| `33-admin-settings-beranda` | mobile | 0 | 0 | 0 | 0 | 4 | 4 | 35 | 0 | 2 | 0 | 2 | 0 |
| `34-admin-settings-operasional` | mobile | 0 | 0 | 0 | 0 | 0 | 3 | 23 | 0 | 2 | 0 | 1 | 0 |
| `35-admin-settings-pembayaran` | mobile | 0 | 0 | 0 | 0 | 0 | 4 | 29 | 0 | 5 | 0 | 1 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 4. Kontras Warna (axe color-contrast) (156 temuan sampel/grup)
- `desktop/03-booking-create-empty` `.text-rose-500`: Fix any of the following: Element has insufficient color contrast of 3.53 (foreground colo
- `desktop/03-booking-create-empty` `.border-slate-200\/60.flex-wrap.pt-2 > .text-slate-400`: Fix any of the following: Element has insufficient color contrast of 2.47 (foreground colo
- `desktop/03-booking-create-empty` `.bg-slate-50\/50 > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`: Fix any of the following: Element has insufficient color contrast of 3.16 (foreground colo
- `desktop/03-booking-create-empty` `.bg-slate-50\/50 > div:nth-child(2) > .gap-2.justify-between.items-center > .text-slate-600.font-medium`: Fix any of the following: Element has insufficient color contrast of 2.3 (foreground color
- `desktop/03-booking-create-empty` `.bg-slate-50\/50 > div:nth-child(2) > .gap-2.justify-between.items-center > .text-slate-600.font-medium > .text-emerald-700`: Fix any of the following: Element has insufficient color contrast of 2.14 (foreground colo
### 5. Aksesibilitas Axe Lainnya (92 temuan sampel/grup)
- `desktop/02-package-detail-ketentuan` [heading-order] `.font-accent:nth-child(2)`
- `desktop/03-booking-create-empty` [heading-order] `#detDateTitle`
- `desktop/04-booking-create-filled` [heading-order] `#detDateTitle`
- `desktop/05-booking-payment` [heading-order] `#panelBri > .pb-3.border-b.justify-between > h3`
- `desktop/06-booking-success` [heading-order] `.lg\:col-span-3 > h4`
### 7. Target Sentuh Mobile (< 40x40px) (180 temuan sampel/grup)
- `mobile/01-home` `a.py-2.5.px-3` (140x38) "Lihat Detail"
- `mobile/01-home` `a.py-2.5.px-3` (140x38) "Booking Sekarang"
- `mobile/01-home` `a.py-2.5.px-3` (140x38) "Lihat Detail"
- `mobile/01-home` `a.py-2.5.px-3` (140x38) "Booking Sekarang"
- `mobile/01-home` `a.py-2.5.px-3` (140x38) "Lihat Detail"
### 9. Warna di Luar Token (Top Pemakaian) (126 temuan sampel/grup)
- `desktop/01-home` borderTopColor `#E5E7EB` (675x, cth: `div.max-w-7xl.mx-auto`)
- `desktop/01-home` color `#3D6B49` (66x, cth: `svg`)
- `desktop/02-package-detail` borderTopColor `#E5E7EB` (352x, cth: `div.max-w-7xl.mx-auto`)
- `desktop/02-package-detail-ketentuan` borderTopColor `#E5E7EB` (347x, cth: `div.max-w-7xl.mx-auto`)
- `desktop/03-booking-create-empty` borderTopColor `#E5E7EB` (330x, cth: `div.max-w-7xl.mx-auto`)
### 11. Struktur Heading (H1 != 1 atau Loncatan) (58 temuan sampel/grup)
- `desktop/02-package-detail-ketentuan`: h2 -> h4 (h4.text-xl.font-extrabold)
- `desktop/03-booking-create-empty`: h2 -> h4 (#detDateTitle)
- `desktop/04-booking-create-filled`: h2 -> h4 (#detDateTitle)
- `desktop/05-booking-payment`: h1 -> h3 (h3.text-base.font-bold)
- `desktop/06-booking-success`: h2 -> h4 (h4.text-white.font-bold)
### 12. Elemen Kosong (4 temuan sampel/grup)
- `desktop/08-reviews-index` [empty-pill] `input.w-full.px-3.5`
- `desktop/15-user-cek-tiket` [empty-pill] `input.w-full.px-4`
- `mobile/08-reviews-index` [empty-pill] `input.w-full.px-3.5`
- `mobile/15-user-cek-tiket` [empty-pill] `input.w-full.px-4`

### Rincian Pelanggaran Axe Halaman Pengaturan Admin
- `desktop/31-admin-settings-akun`: heading-order: 1, label: 4
- `desktop/32-admin-settings-usaha`: heading-order: 1, label: 6
- `desktop/33-admin-settings-beranda`: heading-order: 2, label: 2
- `desktop/34-admin-settings-operasional`: heading-order: 1, label: 2
- `desktop/35-admin-settings-pembayaran`: heading-order: 1, label: 3
- `mobile/31-admin-settings-akun`: heading-order: 1, label: 4
- `mobile/32-admin-settings-usaha`: heading-order: 1, label: 6
- `mobile/33-admin-settings-beranda`: heading-order: 2, label: 2
- `mobile/34-admin-settings-operasional`: heading-order: 1, label: 2
- `mobile/35-admin-settings-pembayaran`: heading-order: 1, label: 3
