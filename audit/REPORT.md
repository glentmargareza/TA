# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-11-29T10:38:01.225Z | Total halaman × viewport: **72**

## Perubahan sejak baseline
- **Temuan BARU**: 132
- **Temuan TERSELESAIKAN**: 1029
- **Temuan Tetap**: 348
- Contoh baru: `desktop:16-admin-dashboard|color|color:#022C22`, `desktop:17-admin-bookings|color|color:#FB7185`, `desktop:17-admin-bookings|color|backgroundColor:#E5E7EB`
- Contoh selesai: `desktop:01-home|axe:heading-order|.first\:lg\:pl-0 > .min-w-0 > .text-\[\#142B16\].leading-tight.sm\:text-base`, `desktop:01-home|axe:heading-order|.sm\:p-5.pt-5.sm\:pt-7:nth-child(1) > .w-full > .min-h-\[2\.5rem\].sm\:min-h-\[3rem\].mb-1 > .leading-tight.sm\:text-base`, `desktop:01-home|smallText|span.block.text-[9px]`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `01-home` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `02-package-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `05-booking-payment` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 4 | 0 | 1 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `07-ticket-show-public` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `08-reviews-index` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `09-legal-terms` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `10-legal-privacy` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `11-auth-login` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `12-auth-login-error` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `13-auth-register` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `14-user-profile` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `15-user-cek-tiket` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 0 |
| `16-admin-dashboard` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 6 | 0 | 1 | 0 |
| `17-admin-bookings` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 11 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 12 | 0 | 1 | 0 |
| `19-admin-bookings-modal-assign` | desktop | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 11 | 0 | 1 | 0 |
| `20-admin-bookings-modal-confirm` | desktop | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 11 | 0 | 1 | 0 |
| `21-admin-scanner` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `23-admin-armada` | desktop | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 4 | 0 | 1 | 0 |
| `24-admin-packages` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `25-admin-schedules` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 1 | 0 |
| `26-admin-expenses` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 13 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | desktop | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 6 | 0 | 1 | 0 |
| `28-admin-reports-laba-rugi` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 6 | 0 | 1 | 0 |
| `29-admin-reviews` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 3 | 0 | 1 | 0 |
| `30-admin-notifications` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 5 | 0 | 1 | 0 |
| `31-admin-settings-akun` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `01-home` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `02-package-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 1 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 5 | 0 | 1 | 0 | 1 | 0 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 5 | 0 | 1 | 0 | 1 | 0 |
| `05-booking-payment` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 4 | 0 | 1 | 0 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 1 | 0 | 2 | 0 | 1 | 0 |
| `07-ticket-show-public` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 3 | 0 | 1 | 0 | 1 | 0 |
| `08-reviews-index` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 4 | 0 | 1 | 0 | 1 | 0 |
| `09-legal-terms` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 2 | 0 | 0 | 0 |
| `10-legal-privacy` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 2 | 0 | 0 | 0 |
| `11-auth-login` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 4 | 0 | 1 | 0 | 1 | 0 |
| `12-auth-login-error` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 6 | 0 | 2 | 0 | 1 | 0 |
| `13-auth-register` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 7 | 0 | 1 | 0 | 1 | 0 |
| `14-user-profile` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 9 | 0 | 1 | 0 | 1 | 0 |
| `15-user-cek-tiket` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 3 | 0 | 1 | 0 | 1 | 0 |
| `16-admin-dashboard` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 15 | 0 | 6 | 0 | 1 | 0 |
| `17-admin-bookings` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 20 | 0 | 10 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 2 | 27 | 0 | 11 | 0 | 1 | 0 |
| `19-admin-bookings-modal-assign` | mobile | 0 | 0 | 0 | 0 | 0 | 2 | 24 | 0 | 10 | 0 | 1 | 0 |
| `20-admin-bookings-modal-confirm` | mobile | 0 | 0 | 0 | 0 | 0 | 2 | 22 | 0 | 10 | 0 | 1 | 0 |
| `21-admin-scanner` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 8 | 0 | 3 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 2 | 0 | 0 | 0 |
| `23-admin-armada` | mobile | 0 | 0 | 0 | 0 | 0 | 2 | 5 | 0 | 4 | 0 | 1 | 0 |
| `24-admin-packages` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 6 | 0 | 2 | 0 | 1 | 0 |
| `25-admin-schedules` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 5 | 0 | 2 | 0 | 1 | 0 |
| `26-admin-expenses` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 6 | 0 | 13 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | mobile | 0 | 0 | 0 | 0 | 0 | 3 | 7 | 0 | 5 | 0 | 1 | 0 |
| `28-admin-reports-laba-rugi` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 7 | 0 | 6 | 0 | 1 | 0 |
| `29-admin-reviews` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 2 | 0 | 3 | 0 | 1 | 0 |
| `30-admin-notifications` | mobile | 0 | 0 | 0 | 0 | 0 | 1 | 10 | 0 | 5 | 0 | 1 | 0 |
| `31-admin-settings-akun` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 16 | 0 | 3 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 13 | 0 | 2 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 21 | 0 | 2 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 9 | 0 | 2 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 15 | 0 | 5 | 0 | 0 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 5. Aksesibilitas Axe Lainnya (58 temuan sampel/grup)
- `desktop/03-booking-create-empty` [heading-order] `#detDateTitle`
- `desktop/04-booking-create-filled` [heading-order] `#detDateTitle`
- `desktop/05-booking-payment` [heading-order] `#panelBri > .pb-3.border-b.justify-between > h3`
- `desktop/06-booking-success` [heading-order] `.lg\:col-span-3 > h4`
- `desktop/07-ticket-show-public` [heading-order] `.lg\:col-span-3 > h4`
### 7. Target Sentuh Mobile (< 40x40px) (146 temuan sampel/grup)
- `mobile/02-package-detail` `a.inline-flex.items-center` (167x34) "Lihat Semua Ulasan"
- `mobile/02-package-detail` `a.inline-flex.items-center` (150x32) "Masuk untuk Review"
- `mobile/02-package-detail` `a.inline-flex.items-center` (358x16) "Lihat Paket Lainnya di Beranda"
- `mobile/02-package-detail` `a.px-4.py-2` (68x34) "Detail"
- `mobile/02-package-detail` `a.px-4.py-2` (68x34) "Detail"
### 9. Warna di Luar Token (Top Pemakaian) (124 temuan sampel/grup)
- `desktop/01-home` borderTopColor `#E5E7EB` (675x, cth: `div.max-w-7xl.mx-auto`)
- `desktop/01-home` color `#3D6B49` (66x, cth: `svg`)
- `desktop/02-package-detail` borderTopColor `#E5E7EB` (352x, cth: `div.max-w-7xl.mx-auto`)
- `desktop/02-package-detail-ketentuan` borderTopColor `#E5E7EB` (347x, cth: `div.max-w-7xl.mx-auto`)
- `desktop/03-booking-create-empty` borderTopColor `#E5E7EB` (330x, cth: `div.max-w-7xl.mx-auto`)
### 11. Struktur Heading (H1 != 1 atau Loncatan) (44 temuan sampel/grup)
- `desktop/03-booking-create-empty`: h2 -> h4 (#detDateTitle)
- `desktop/04-booking-create-filled`: h2 -> h4 (#detDateTitle)
- `desktop/05-booking-payment`: h1 -> h3 (h3.text-base.font-bold)
- `desktop/06-booking-success`: h2 -> h4 (h4.text-white.font-bold)
- `desktop/07-ticket-show-public`: h1 -> h4 (h4.text-white.font-bold)

## Agregat Situs-Wide
### a. Kontras Warna (0 pasangan unik)
- 0 pelanggaran kontras.
### b. Warna di Luar Token (37 warna unik)
- `#E5E7EB` [netral slate/gray]: **22254x** di 72 halaman — `div.max-w-7xl.mx-auto`, `div.absolute.inset-0`, `span.inline-flex.items-center`
- `#4338CA` [semantik status]: **324x** di 10 halaman — `button.w-10.h-10`, `div.w-9.h-9`
- `#EEF2FF` [semantik status]: **108x** di 10 halaman — `button.w-10.h-10`, `div.w-9.h-9`
- `#C7D2FE` [lainnya]: **108x** di 10 halaman — `button.w-10.h-10`, `div.w-9.h-9`
- `#FB7185` [lainnya]: **80x** di 40 halaman — `svg`
- `#3D6B49` [lainnya]: **66x** di 1 halaman — `svg`
- `#115E59` [lainnya]: **48x** di 12 halaman — `span.inline-flex.items-center`, `span.px-2.5.py-1`, `div.w-8.h-8`
- `#CCFBF1` [lainnya]: **42x** di 10 halaman — `span.inline-flex.items-center`, `div.w-8.h-8`
- `#374151` [netral slate/gray]: **30x** di 5 halaman — `p.text-sm.text-gray-700`
- `#6B7280` [netral slate/gray]: **30x** di 5 halaman — `span.inline-flex.items-center`
- `#D1D5DB` [netral slate/gray]: **30x** di 10 halaman — `span.inline-flex.items-center`
- `#022C22` [lainnya]: **20x** di 10 halaman — `div.font-bold.text-emerald-950`, `section.p-5.rounded-2xl`, `span.block.text-xs`
- `#00529C` [lainnya]: **10x** di 2 halaman — `div.w-11.h-11`, `span.text-xs.text-[#00529C]`, `#tabBtnBri`
- `#4C0519` [lainnya]: **10x** di 6 halaman — `#detail_remaining_box`, `tr.bg-rose-100/70.font-black`, `h3.font-bold.text-rose-950`
- `#DCE6DE` [lainnya]: **6x** di 2 halaman — `div.flex.items-center`
- `#FCD34D` [lainnya]: **6x** di 4 halaman — `div.p-4.rounded-2xl`, `span.px-2.5.py-0.5`
- `#3730A3` [lainnya]: **6x** di 2 halaman — `div.w-11.h-11`
- `#4B5563` [netral slate/gray]: **5x** di 5 halaman — `span.inline-flex.items-center`
- `#1F2937` [netral slate/gray]: **5x** di 5 halaman — `a.inline-flex.items-center`
- `#2563EB` [lainnya]: **4x** di 2 halaman — `div.bg-blue-600`
- `#9333EA` [lainnya]: **4x** di 2 halaman — `div.bg-purple-600`
- `#FDE047` [semantik status]: **4x** di 2 halaman — `svg`
- `#FDA4AF` [lainnya]: **2x** di 2 halaman — `div.pointer-events-auto.bg-white`
- `#F87171` [semantik status]: **2x** di 2 halaman — `span.w-2.5.h-2.5`
- `#EBF7EE` [lainnya]: **2x** di 2 halaman — `div.mt-2.5.p-2.5`
- `#D1EED7` [lainnya]: **2x** di 2 halaman — `div.mt-2.5.p-2.5`
- `#020617` [lainnya]: **2x** di 2 halaman — `div.mt-4.relative`
- `#F8FAF9` [lainnya]: **2x** di 2 halaman — `div.bg-[#F8FAF9].rounded-3xl`
- `#E0E7FF` [semantik status]: **2x** di 2 halaman — `div.w-11.h-11`
- `#9A3412` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#FFF7ED` [semantik status]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#FED7AA` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#155E75` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#ECFEFF` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#A5F3FC` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#F0FDFA` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#99F6E4` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
### c. Axe Halaman Pengaturan Admin (per Rule ID)
- 0 pelanggaran axe di Pengaturan admin.
### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)
- `button.font-display.tabular-nums`: **60x** (rata-rata 64x32px)
- `a.inline-flex.items-center`: **42x** (rata-rata 152x30px)
- `input.w-full.px-3.5`: **23x** (rata-rata 321x37px)
- `button.inline-flex.items-center`: **16x** (rata-rata 102x28px)
- `select.w-full.px-3`: **14x** (rata-rata 300x35px)
- `input.w-full.px-3`: **10x** (rata-rata 324x35px)
- `button.w-full.inline-flex`: **9x** (rata-rata 328x36px)
- `a.px-4.py-2`: **6x** (rata-rata 68x34px)
- `button.px-4.py-2`: **5x** (rata-rata 87x34px)
- `button.p-1.5.rounded-lg`: **5x** (rata-rata 30x30px)
