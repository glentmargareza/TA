# Laporan Audit Struktur UI — Jeep Wukirsari

Dihasilkan: 2026-12-05T05:47:32.282Z | Total halaman × viewport: **72**

## Agregat Situs-Wide
- **Rata-rata varian tombol/halaman**: 4.2 | **Skala radius**: 12px, pill/full, 16px, 24px, 8px
- **Container max-width**: 1280px, 672px, 576px, 1296px, 1152px, 768px, 384px, 512px, 896px, 448px, 1024px, 190px, 960px, 351px, 358.8px
- **Ukuran H1 Publik**: desktop:52px, desktop:36px, desktop:30px, mobile:25px, mobile:28px, mobile:24px | **Admin**: desktop:30px, mobile:24px
- **Aturan**: `chip/tab` (`role="tab"`, `[aria-selected]`, `.chip-tab`, toggle segmen) dihitung terpisah (maks 2 gaya, lihat `DESIGN/STYLEGUIDE.md` 5.1.1); `[role="radio"]`/`[role="gridcell"]` (kartu opsi/sel kalender) dikecualikan dari tombol aksi; `5.Rad` mengecualikan elemen dekoratif tanpa teks `<= 10px`.

## Ringkasan per Halaman (Baris Non-Nol)
| Halaman | VP | 1.Card | 2.Pri | 3.Align | 4.Btn | 5.Rad | 6.Tbl | 7.Nav | 8.Sep | 9.Dgr | 10.Grid | 11.H1 | 12.Fix |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `02-package-detail` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 |
| `02-package-detail-ketentuan` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 |
| `08-reviews-index` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 |
| `12-auth-login-error` | desktop | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `14-user-profile` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `16-admin-dashboard` | desktop | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `17-admin-bookings` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | desktop | 0 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 1 |
| `19-admin-bookings-modal-assign` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 1 |
| `20-admin-bookings-modal-confirm` | desktop | 0 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 1 |
| `21-admin-scanner` | desktop | 0 | 0 | 0 | 4 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 0 |
| `23-admin-armada` | desktop | 22 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `24-admin-packages` | desktop | 0 | 0 | 0 | 0 | 0 | 1 | 1 | 0 | 0 | 0 | 0 | 0 |
| `25-admin-schedules` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `26-admin-expenses` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | desktop | 0 | 0 | 0 | 0 | 0 | 2 | 1 | 0 | 0 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | desktop | 0 | 0 | 0 | 1 | 0 | 3 | 1 | 0 | 0 | 0 | 0 | 0 |
| `29-admin-reviews` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `30-admin-notifications` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `31-admin-settings-akun` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 0 |
| `34-admin-settings-operasional` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `07-ticket-show-public` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 |
| `14-user-profile` | mobile | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `16-admin-dashboard` | mobile | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 1 |
| `17-admin-bookings` | mobile | 0 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 3 |
| `18-admin-bookings-modal-detail` | mobile | 0 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 4 |
| `19-admin-bookings-modal-assign` | mobile | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 6 |
| `20-admin-bookings-modal-confirm` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 6 |
| `21-admin-scanner` | mobile | 0 | 0 | 0 | 5 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `22-admin-ticket-scan` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `23-admin-armada` | mobile | 22 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `24-admin-packages` | mobile | 0 | 0 | 0 | 2 | 0 | 1 | 1 | 0 | 0 | 0 | 0 | 2 |
| `25-admin-schedules` | mobile | 0 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `26-admin-expenses` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `27-admin-reports-penjualan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `28-admin-reports-laba-rugi` | mobile | 0 | 0 | 0 | 4 | 0 | 4 | 1 | 0 | 0 | 0 | 0 | 2 |
| `29-admin-reviews` | mobile | 0 | 0 | 0 | 0 | 0 | 3 | 1 | 0 | 0 | 0 | 0 | 2 |
| `30-admin-notifications` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `31-admin-settings-akun` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `32-admin-settings-usaha` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `33-admin-settings-beranda` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `34-admin-settings-operasional` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |
| `35-admin-settings-pembayaran` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 2 |

## Detail Temuan Prioritas
- [S1 Kartu Bersarang d=3] `desktop/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `desktop/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `desktop/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `mobile/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `mobile/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `mobile/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S4 Bahaya Salah Klik] `desktop/20-admin-bookings-modal-confirm`: `button.w-full.h-11 <-> button.min-h-10.font-display` (0px)
- [S5 Grid Yatim] `desktop/03-booking-create-empty`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `desktop/03-booking-create-empty`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `desktop/04-booking-create-filled`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `desktop/04-booking-create-filled`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `desktop/06-booking-success`: `div.grid.grid-cols-1` (7 item, 2 kol)
- [S5 Grid Yatim] `desktop/08-reviews-index`: `#reviews-grid-container` (7 item, 3 kol)
- [S5 Nav] `desktop/16-admin-dashboard`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/17-admin-bookings`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/18-admin-bookings-modal-detail`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/19-admin-bookings-modal-assign`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/20-admin-bookings-modal-confirm`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/21-admin-scanner`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/22-admin-ticket-scan`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Grid Yatim] `desktop/22-admin-ticket-scan`: `div.px-5.py-4` (5 item, 2 kol)
- [S5 Nav] `desktop/23-admin-armada`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/24-admin-packages`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/25-admin-schedules`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/26-admin-expenses`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/27-admin-reports-penjualan`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/28-admin-reports-laba-rugi`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/29-admin-reviews`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/30-admin-notifications`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/31-admin-settings-akun`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/32-admin-settings-usaha`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/33-admin-settings-beranda`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Grid Yatim] `desktop/33-admin-settings-beranda`: `div.grid.grid-cols-1` (5 item, 3 kol)
- [S5 Nav] `desktop/34-admin-settings-operasional`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `desktop/35-admin-settings-pembayaran`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Grid Yatim] `mobile/03-booking-create-empty`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `mobile/04-booking-create-filled`: `#calGrid` (33 item, 7 kol)
- [S5 Nav] `mobile/16-admin-dashboard`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/17-admin-bookings`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/18-admin-bookings-modal-detail`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/19-admin-bookings-modal-assign`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/20-admin-bookings-modal-confirm`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/21-admin-scanner`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/22-admin-ticket-scan`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/23-admin-armada`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/24-admin-packages`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/25-admin-schedules`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/26-admin-expenses`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/27-admin-reports-penjualan`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/28-admin-reports-laba-rugi`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/29-admin-reviews`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/30-admin-notifications`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/31-admin-settings-akun`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/32-admin-settings-usaha`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/33-admin-settings-beranda`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/34-admin-settings-operasional`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S5 Nav] `mobile/35-admin-settings-pembayaran`: `a.flex.flex-col` 113px vs median 44px ("JEEP WUKIRSARI")
- [S6 Sticky/Fixed] `desktop/02-package-detail`: Lihat Paket Lainnya di Be
- [S6 Sticky/Fixed] `desktop/02-package-detail-ketentuan`: Lihat Paket Lainnya di Be
- [S6 Sticky/Fixed] `desktop/18-admin-bookings-modal-detail`: #modalBookingDetail(97%)
- [S6 Sticky/Fixed] `desktop/19-admin-bookings-modal-assign`: #modalAssignDriver(97%)
- [S6 Sticky/Fixed] `desktop/20-admin-bookings-modal-confirm`: #globalCustomConfirmModal(100%)
- [S6 Sticky/Fixed] `mobile/03-booking-create-empty`: Pusat Bantuan
- [S6 Sticky/Fixed] `mobile/04-booking-create-filled`: Pusat Bantuan
- [S6 Sticky/Fixed] `mobile/12-auth-login-error`: Beranda, Paket Wisata, Tentang Kami
- [S6 Sticky/Fixed] `mobile/16-admin-dashboard`: #adminSidebar(100%)
- [S6 Sticky/Fixed] `mobile/17-admin-bookings`: #adminSidebar(100%), header.bg-white.border-b(17%), WKR-DM121
- [S6 Sticky/Fixed] `mobile/18-admin-bookings-modal-detail`: #adminSidebar(100%), header.bg-white.border-b(17%), #modalBookingDetail(98%), WKR-DM121
- [S6 Sticky/Fixed] `mobile/19-admin-bookings-modal-assign`: #adminSidebar(100%), header.bg-white.border-b(17%), #modalAssignDriver(98%), Ganti Driver Paguyuban, Ganti Jadwal / Reschedule, Lihat detail lengkap peme
- [S6 Sticky/Fixed] `mobile/20-admin-bookings-modal-confirm`: #adminSidebar(100%), header.bg-white.border-b(17%), #globalCustomConfirmModal(100%), Ganti Driver Paguyuban, Ganti Jadwal / Reschedule, Lihat detail lengkap peme
- [S6 Sticky/Fixed] `mobile/21-admin-scanner`: #adminSidebar(100%), header.bg-white.border-b(22%)
- [S6 Sticky/Fixed] `mobile/22-admin-ticket-scan`: #adminSidebar(100%), header.bg-white.border-b(18%)
- [S6 Sticky/Fixed] `mobile/23-admin-armada`: #adminSidebar(100%), header.bg-white.border-b(19%)
- [S6 Sticky/Fixed] `mobile/24-admin-packages`: #adminSidebar(100%), header.bg-white.border-b(18%)
- [S6 Sticky/Fixed] `mobile/25-admin-schedules`: #adminSidebar(100%), header.bg-white.border-b(23%)
- [S6 Sticky/Fixed] `mobile/26-admin-expenses`: #adminSidebar(100%), header.bg-white.border-b(29%)
- [S6 Sticky/Fixed] `mobile/27-admin-reports-penjualan`: #adminSidebar(100%), header.bg-white.border-b(19%)
- ...dan 8 temuan detail lainnya (lihat `audit/structure.json`).
