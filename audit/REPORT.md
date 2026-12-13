# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-12-13T04:56:35.331Z | Total halaman × viewport: **108**

## Perubahan sejak baseline
- **Temuan BARU**: 200
- **Temuan TERSELESAIKAN**: 4
- **Temuan Tetap**: 141
- Contoh baru: `desktop:01-home|req|https://example.com/gallery_test_1.jpg`, `desktop:03-booking-create-empty|contrast|div[data-slot-id="1"] > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`, `desktop:03-booking-create-empty|contrast|div[data-slot-id="1"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`
- Contoh selesai: `desktop:05-booking-payment|color|color:#00529C`, `desktop:05-booking-payment|color|borderTopColor:#00529C`, `mobile:05-booking-payment|color|color:#00529C`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `01-home` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `02-package-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 9 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 1 | 0 | 0 | 0 |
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
| `16-admin-dashboard` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 4 | 0 | 0 |
| `17-admin-bookings` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 8 | 0 | 0 | 0 |
| `19-admin-bookings-modal-assign` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 0 | 0 |
| `20-admin-bookings-modal-confirm` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 0 | 0 |
| `21-admin-scanner` | desktop | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `23-admin-armada` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `24-admin-packages` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `25-admin-schedules` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `26-admin-expenses` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 12 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `29-admin-reviews` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `30-admin-notifications` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `31-admin-settings-akun` | desktop | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | desktop | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | desktop | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | desktop | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | desktop | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `01-home` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 0 | 9 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 1 | 0 | 0 | 0 |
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
| `16-admin-dashboard` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 5 | 4 | 0 | 0 |
| `17-admin-bookings` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 7 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 8 | 0 | 0 | 0 |
| `19-admin-bookings-modal-assign` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 7 | 0 | 0 | 0 |
| `20-admin-bookings-modal-confirm` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 7 | 0 | 0 | 0 |
| `21-admin-scanner` | mobile | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 2 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 |
| `23-admin-armada` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 3 | 0 | 0 | 0 |
| `24-admin-packages` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 |
| `25-admin-schedules` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 |
| `26-admin-expenses` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 12 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 5 | 0 | 0 | 0 |
| `29-admin-reviews` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 2 | 0 | 0 | 0 |
| `30-admin-notifications` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 4 | 0 | 0 | 0 |
| `31-admin-settings-akun` | mobile | 1 | 0 | 1 | 0 | 0 | 0 | 1 | 0 | 2 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | mobile | 1 | 0 | 1 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | mobile | 1 | 0 | 1 | 0 | 0 | 0 | 2 | 0 | 1 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | mobile | 1 | 0 | 1 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | mobile | 1 | 0 | 1 | 0 | 0 | 0 | 1 | 0 | 4 | 0 | 0 | 0 |
| `01-home` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `02-package-detail` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 9 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | wide | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 1 | 0 | 0 | 0 |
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
| `16-admin-dashboard` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 4 | 0 | 0 |
| `17-admin-bookings` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 7 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `19-admin-bookings-modal-assign` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `20-admin-bookings-modal-confirm` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `21-admin-scanner` | wide | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `23-admin-armada` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 |
| `24-admin-packages` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `25-admin-schedules` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `26-admin-expenses` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 12 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 |
| `29-admin-reviews` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `30-admin-notifications` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `31-admin-settings-akun` | wide | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | wide | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | wide | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | wide | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | wide | 1 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 1. Error HTTP / Console / Request Gagal (21 temuan sampel/grup)
- `desktop/01-home` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
- `desktop/21-admin-scanner` console: Permissions policy violation: camera is not allowed in this document.
- `desktop/31-admin-settings-akun` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
- `desktop/32-admin-settings-usaha` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
- `desktop/33-admin-settings-beranda` failed: https://example.com/gallery_test_1.jpg (net::ERR_BLOCKED_BY_ORB)
### 3. Gambar Rusak (naturalWidth = 0) (15 temuan sampel/grup)
- `desktop/31-admin-settings-akun`: `https://example.com/gallery_test_1.jpg` (alt: "Galeri 1")
- `desktop/32-admin-settings-usaha`: `https://example.com/gallery_test_1.jpg` (alt: "Galeri 1")
- `desktop/33-admin-settings-beranda`: `https://example.com/gallery_test_1.jpg` (alt: "Galeri 1")
- `desktop/34-admin-settings-operasional`: `https://example.com/gallery_test_1.jpg` (alt: "Galeri 1")
- `desktop/35-admin-settings-pembayaran`: `https://example.com/gallery_test_1.jpg` (alt: "Galeri 1")
### 4. Kontras Warna (axe color-contrast) (30 temuan sampel/grup)
- `desktop/03-booking-create-empty` `div[data-slot-id="1"] > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`: Fix any of the following: Element has insufficient color contrast of 4.21 (foreground colo
- `desktop/03-booking-create-empty` `div[data-slot-id="1"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`: Fix any of the following: Element has insufficient color contrast of 2.62 (foreground colo
- `desktop/03-booking-create-empty` `div[data-slot-id="1"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-merapiText-muted`: Fix any of the following: Element has insufficient color contrast of 2.43 (foreground colo
- `desktop/03-booking-create-empty` `div[data-slot-id="2"] > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`: Fix any of the following: Element has insufficient color contrast of 4.21 (foreground colo
- `desktop/03-booking-create-empty` `div[data-slot-id="2"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`: Fix any of the following: Element has insufficient color contrast of 2.62 (foreground colo
### 7. Target Sentuh Mobile (< 40x40px) (24 temuan sampel/grup)
- `mobile/16-admin-dashboard` `a.flex.items-center` (247x36) "Manajemen Keamanan"
- `mobile/17-admin-bookings` `a.flex.items-center` (247x36) "Manajemen Keamanan"
- `mobile/18-admin-bookings-modal-detail` `a.flex.items-center` (247x36) "Manajemen Keamanan"
- `mobile/18-admin-bookings-modal-detail` `a.font-semibold.text-emerald-700` (103x32) "Buka Rute Basecamp"
- `mobile/19-admin-bookings-modal-assign` `a.flex.items-center` (247x36) "Manajemen Keamanan"
### 8. Font di Luar Token (3 temuan sampel/grup)
- `desktop/05-booking-payment`: `ui-monospace`
- `mobile/05-booking-payment`: `ui-monospace`
- `wide/05-booking-payment`: `ui-monospace`
### 9. Warna di Luar Token (Top Pemakaian) (119 temuan sampel/grup)
- `desktop/01-home` color `#3D6B49` (66x, cth: `svg`)
- `desktop/01-home` borderTopColor `#DCE6DE` (3x, cth: `div.flex.items-center`)
- `desktop/05-booking-payment` backgroundColor `#00529C` (1x, cth: `div.w-11.h-11`)
- `desktop/06-booking-success` color `#022C22` (3x, cth: `div.font-bold.text-emerald-950`)
- `desktop/09-legal-terms` color `#022C22` (2x, cth: `section.p-5.rounded-2xl`)
### 10. Karakter Terlarang di Teks UI (12 temuan sampel/grup)
- `desktop/16-admin-dashboard` `span.block.text-xs`: "Menunggu Bayar Tunai di Loket Kasir 💵"
- `desktop/16-admin-dashboard` `span.block.text-xs`: "Pemeriksaan Security Headers 👤"
- `desktop/16-admin-dashboard` `span.block.text-xs`: "Audit Dependensi Dijalankan 👤"
- `desktop/16-admin-dashboard` `span.block.text-xs`: "Penambahan Armada & Driver 👤"
- `mobile/16-admin-dashboard` `span.block.text-xs`: "Menunggu Bayar Tunai di Loket Kasir 💵"

## Agregat Situs-Wide
### a. Kontras Warna (4 pasangan unik)
- **12x** (#757b76 di atas #fcfcfa, rasio 4.21): `div[data-slot-id="1"] > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`, `div[data-slot-id="2"] > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`, `div[data-slot-id="3"] > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`
- **12x** (#97a098 di atas #fcfcfa, rasio 2.62): `div[data-slot-id="1"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`, `div[data-slot-id="2"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`, `div[data-slot-id="3"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`
- **12x** (#9da69f di atas #fcfcfa, rasio 2.43): `div[data-slot-id="1"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-merapiText-muted`, `div[data-slot-id="2"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-merapiText-muted`, `div[data-slot-id="3"] > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-merapiText-muted`
- **6x** (#68ae9a di atas #fcfcfa, rasio 2.52): `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`, `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-emerald-700`
### b. Warna di Luar Token (32 warna unik)
- `#4338CA` [semantik status]: **333x** di 15 halaman — `button.btn-icon.w-10`, `div.w-9.h-9`
- `#3D6B49` [lainnya]: **132x** di 2 halaman — `svg`
- `#FB7185` [lainnya]: **120x** di 60 halaman — `svg`
- `#EEF2FF` [semantik status]: **111x** di 15 halaman — `button.btn-icon.w-10`, `div.w-9.h-9`
- `#C7D2FE` [lainnya]: **111x** di 15 halaman — `button.btn-icon.w-10`, `div.w-9.h-9`
- `#115E59` [lainnya]: **39x** di 15 halaman — `button.btn-icon.w-10`, `span.px-2.5.py-1`, `div.w-8.h-8`
- `#022C22` [lainnya]: **36x** di 18 halaman — `div.font-bold.text-emerald-950`, `section.p-5.rounded-2xl`, `span.block.text-xs`
- `#F0FDFA` [lainnya]: **12x** di 12 halaman — `button.btn-icon.w-10`, `span.px-2.5.py-1`
- `#FCD34D` [lainnya]: **12x** di 6 halaman — `div.p-4.rounded-2xl`, `span.px-2.5.py-0.5`
- `#DCE6DE` [lainnya]: **9x** di 3 halaman — `div.flex.items-center`
- `#5EEAD4` [lainnya]: **9x** di 9 halaman — `button.btn-icon.w-10`
- `#3730A3` [lainnya]: **9x** di 3 halaman — `div.w-11.h-11`
- `#4C0519` [lainnya]: **9x** di 6 halaman — `tr.bg-rose-100/70.font-black`, `h3.font-bold.text-rose-950`
- `#2563EB` [lainnya]: **6x** di 3 halaman — `div.bg-blue-600`
- `#9333EA` [lainnya]: **6x** di 3 halaman — `div.bg-purple-600`
- `#FDE047` [semantik status]: **6x** di 3 halaman — `svg`
- `#00529C` [lainnya]: **3x** di 3 halaman — `div.w-11.h-11`
- `#FDA4AF` [lainnya]: **3x** di 3 halaman — `div.pointer-events-auto.bg-white`
- `#F87171` [semantik status]: **3x** di 3 halaman — `span.w-2.5.h-2.5`
- `#EBF7EE` [lainnya]: **3x** di 3 halaman — `div.mt-2.5.p-2.5`
- `#D1EED7` [lainnya]: **3x** di 3 halaman — `div.mt-2.5.p-2.5`
- `#020617` [lainnya]: **3x** di 3 halaman — `div.mt-4.relative`
- `#F8FAF9` [lainnya]: **3x** di 3 halaman — `div.bg-[#F8FAF9].rounded-3xl`
- `#E0E7FF` [semantik status]: **3x** di 3 halaman — `div.w-11.h-11`
- `#9A3412` [lainnya]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#FFF7ED` [semantik status]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#FED7AA` [lainnya]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#155E75` [lainnya]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#ECFEFF` [lainnya]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#A5F3FC` [lainnya]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#99F6E4` [lainnya]: **3x** di 3 halaman — `span.px-2.5.py-1`
- `#CCFBF1` [lainnya]: **3x** di 3 halaman — `div.w-8.h-8`
### c. Axe Semua Halaman (per Rule ID)
- 0 pelanggaran axe di seluruh halaman.
### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)
- `a.flex.items-center`: **20x** (rata-rata 247x36px)
- `a.font-semibold.text-emerald-700`: **1x** (rata-rata 103x32px)
- `button.absolute.top-4`: **1x** (rata-rata 32x32px)
- `button.py-2.px-4`: **1x** (rata-rata 76x32px)
- `input.rounded.text-rose-700`: **1x** (rata-rata 13x13px)
