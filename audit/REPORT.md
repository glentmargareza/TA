# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-12-15T05:16:36.506Z | Total halaman × viewport: **108**

## Perubahan sejak baseline
- **Temuan BARU**: 18
- **Temuan TERSELESAIKAN**: 4
- **Temuan Tetap**: 179
- Contoh baru: `desktop:01-home|req|https://example.com/gallery_test_1.jpg`, `desktop:31-admin-settings-akun|req|https://example.com/gallery_test_1.jpg`, `desktop:32-admin-settings-usaha|req|https://example.com/gallery_test_1.jpg`
- Contoh selesai: `desktop:05-booking-payment|req|http://127.0.0.1:8000/booking/slot-availability?trip_date=2026-12-14&jeep_quantity=2`, `desktop:21-admin-scanner|color|backgroundColor:#020617`, `mobile:21-admin-scanner|color|backgroundColor:#020617`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `01-home` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `02-package-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `07-ticket-show-public` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `08-reviews-index` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `09-legal-terms` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `10-legal-privacy` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `11-auth-login` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `13-auth-register` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `14-user-profile` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `15-user-cek-tiket` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `16-admin-dashboard` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `17-admin-bookings` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `19-admin-bookings-modal-assign` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `20-admin-bookings-modal-confirm` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `21-admin-scanner` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `23-admin-armada` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `24-admin-packages` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `25-admin-schedules` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `26-admin-expenses` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 12 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `29-admin-reviews` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `30-admin-notifications` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `31-admin-settings-akun` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `01-home` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `07-ticket-show-public` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `08-reviews-index` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `09-legal-terms` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `10-legal-privacy` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `11-auth-login` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `13-auth-register` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `14-user-profile` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `15-user-cek-tiket` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `16-admin-dashboard` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `17-admin-bookings` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `19-admin-bookings-modal-assign` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `20-admin-bookings-modal-confirm` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `21-admin-scanner` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `23-admin-armada` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `24-admin-packages` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `25-admin-schedules` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `26-admin-expenses` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `29-admin-reviews` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `30-admin-notifications` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `31-admin-settings-akun` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `01-home` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `02-package-detail` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `06-booking-success` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `07-ticket-show-public` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `08-reviews-index` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `09-legal-terms` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `10-legal-privacy` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `11-auth-login` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `13-auth-register` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `14-user-profile` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `15-user-cek-tiket` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `16-admin-dashboard` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `17-admin-bookings` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `19-admin-bookings-modal-assign` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `20-admin-bookings-modal-confirm` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `21-admin-scanner` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `23-admin-armada` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `24-admin-packages` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `25-admin-schedules` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `26-admin-expenses` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 12 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `29-admin-reviews` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `30-admin-notifications` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `31-admin-settings-akun` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 1. Error HTTP / Console / Request Gagal (21 temuan sampel/grup)
- `desktop/01-home` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
- `desktop/21-admin-scanner` console: Permissions policy violation: camera is not allowed in this document.
- `desktop/31-admin-settings-akun` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
- `desktop/32-admin-settings-usaha` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
- `desktop/33-admin-settings-beranda` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
### 9. Warna di Luar Token (Top Pemakaian) (105 temuan sampel/grup)
- `desktop/01-home` color `#3D6B49` (66x, cth: `svg`)
- `desktop/01-home` borderTopColor `#DCE6DE` (3x, cth: `div.flex.items-center`)
- `desktop/05-booking-payment` backgroundColor `#00529C` (1x, cth: `div.w-11.h-11`)
- `desktop/05-booking-payment` color `#0C4A6E` (1x, cth: `p.text-xs.text-sky-900`)
- `desktop/06-booking-success` color `#022C22` (3x, cth: `div.font-bold.text-emerald-950`)

## Agregat Situs-Wide
### a. Kontras Warna (0 pasangan unik)
- 0 pelanggaran kontras.
### b. Warna di Luar Token (31 warna unik)
- `#3D6B49` [lainnya]: **132x** di 2 halaman — `svg`
- `#4338CA` [semantik status]: **90x** di 15 halaman — `button.btn-icon.w-10`, `div.w-9.h-9`
- `#FB7185` [lainnya]: **80x** di 40 halaman — `svg`
- `#022C22` [lainnya]: **36x** di 18 halaman — `div.font-bold.text-emerald-950`, `section.p-5.rounded-2xl`, `span.block.text-xs`
- `#EEF2FF` [semantik status]: **30x** di 15 halaman — `button.btn-icon.w-10`, `div.w-9.h-9`
- `#C7D2FE` [lainnya]: **30x** di 15 halaman — `button.btn-icon.w-10`, `div.w-9.h-9`
- `#FCD34D` [lainnya]: **12x** di 6 halaman — `div.p-4.rounded-2xl`, `span.px-2.5.py-0.5`
- `#115E59` [lainnya]: **11x** di 5 halaman — `span.px-2.5.py-1`, `div.w-8.h-8`
- `#DCE6DE` [lainnya]: **9x** di 3 halaman — `div.flex.items-center`
- `#3730A3` [lainnya]: **9x** di 3 halaman — `div.w-11.h-11`
- `#4C0519` [lainnya]: **6x** di 3 halaman — `tr.bg-rose-100.font-black`
- `#2563EB` [lainnya]: **6x** di 3 halaman — `div.bg-blue-600`
- `#9333EA` [lainnya]: **6x** di 3 halaman — `div.bg-purple-600`
- `#FDE047` [semantik status]: **4x** di 2 halaman — `svg`
- `#00529C` [lainnya]: **3x** di 3 halaman — `div.w-11.h-11`
- `#0C4A6E` [lainnya]: **3x** di 3 halaman — `p.text-xs.text-sky-900`
- `#FDA4AF` [lainnya]: **3x** di 3 halaman — `div.pointer-events-auto.bg-white`
- `#F87171` [semantik status]: **3x** di 3 halaman — `span.w-2.5.h-2.5`
- `#EBF7EE` [lainnya]: **3x** di 3 halaman — `div.mt-2.5.p-2.5`
- `#D1EED7` [lainnya]: **3x** di 3 halaman — `div.mt-2.5.p-2.5`
- `#F8FAF9` [lainnya]: **3x** di 3 halaman — `div.bg-[#F8FAF9].rounded-3xl`
- `#E0E7FF` [semantik status]: **3x** di 3 halaman — `div.w-11.h-11`
- `#CCFBF1` [lainnya]: **3x** di 3 halaman — `div.w-8.h-8`
- `#9A3412` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#FFF7ED` [semantik status]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#FED7AA` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#155E75` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#ECFEFF` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#A5F3FC` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#F0FDFA` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
- `#99F6E4` [lainnya]: **2x** di 2 halaman — `span.px-2.5.py-1`
### c. Axe Semua Halaman (per Rule ID)
- 0 pelanggaran axe di seluruh halaman.
### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)
- 0 target sentuh < 40x40px.
