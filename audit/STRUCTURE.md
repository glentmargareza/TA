# Laporan Audit Struktur UI — Jeep Wukirsari

Dihasilkan: 2026-12-17T04:57:09.097Z | Total halaman × viewport: **108**

## Perubahan sejak baseline
- **Temuan BARU**: 23 | **TERSELESAIKAN**: 18 | **Tetap**: 297

## Agregat Situs-Wide
- **Rata-rata varian tombol/halaman**: 4.1 | **Skala radius**: 12px, pill/full, 16px, 24px, 8px
- **Container max-width**: 1280px, 672px, 576px, 768px, 1296px, 260px, 512px, 896px, 448px, 1024px, 190px, 384px, 960px, 1152px, 351px, 358.8px, 1728px
- **Ukuran H1 Publik**: desktop:52px, desktop:36px, desktop:30px, mobile:25px, mobile:28px, mobile:24px, wide:52px, wide:36px, wide:30px | **Admin**: desktop:30px, mobile:24px, mobile:20px, wide:30px
- **Aturan**: `chip/tab` (`role="tab"`, `[aria-selected]`, `.chip-tab`, toggle segmen) dihitung terpisah (maks 2 gaya, lihat `DESIGN/STYLEGUIDE.md` 5.1.1); `[role="radio"]`/`[role="gridcell"]` (kartu opsi/sel kalender) dikecualikan dari tombol aksi; `5.Rad` mengecualikan elemen dekoratif tanpa teks `<= 10px`.

## Ringkasan per Halaman (Baris Non-Nol)
| Halaman | VP | 1.Card | 2.Pri | 3.Align | 4.Btn | 5.Rad | 6.Tbl | 7.Nav | 8.Sep | 9.Dgr | 10.Grid | 11.H1 | 12.Fix | 13.Dup | 14.Wrap | 15.Ovr |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `02-package-detail` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `08-reviews-index` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | desktop | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `14-user-profile` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 6 |
| `15-user-cek-tiket` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 |
| `16-admin-dashboard` | desktop | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `17-admin-bookings` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | desktop | 0 | 0 | 0 | 4 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 20 |
| `19-admin-bookings-modal-assign` | desktop | 0 | 0 | 0 | 2 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 10 |
| `20-admin-bookings-modal-confirm` | desktop | 0 | 0 | 0 | 3 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `21-admin-scanner` | desktop | 0 | 1 | 0 | 5 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 |
| `22-admin-ticket-scan` | desktop | 0 | 0 | 0 | 4 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 | 0 | 1 | 1 |
| `23-admin-armada` | desktop | 23 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `24-admin-packages` | desktop | 0 | 0 | 0 | 2 | 0 | 1 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `25-admin-schedules` | desktop | 0 | 0 | 0 | 2 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `26-admin-expenses` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 |
| `27-admin-reports-penjualan` | desktop | 0 | 0 | 0 | 0 | 0 | 4 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | desktop | 0 | 0 | 0 | 3 | 0 | 3 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 48 | 0 |
| `29-admin-reviews` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `30-admin-notifications` | desktop | 0 | 0 | 0 | 5 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 |
| `31-admin-settings-akun` | desktop | 0 | 0 | 0 | 2 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 |
| `02-package-detail-ketentuan` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 1 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 4 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 1 |
| `14-user-profile` | mobile | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 12 |
| `16-admin-dashboard` | mobile | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `17-admin-bookings` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | mobile | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 1 | 20 |
| `19-admin-bookings-modal-assign` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 19 |
| `20-admin-bookings-modal-confirm` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `21-admin-scanner` | mobile | 0 | 1 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 |
| `22-admin-ticket-scan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 2 | 0 |
| `23-admin-armada` | mobile | 23 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `24-admin-packages` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `25-admin-schedules` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `26-admin-expenses` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | mobile | 0 | 0 | 0 | 1 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 23 | 0 |
| `29-admin-reviews` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `30-admin-notifications` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 3 | 0 | 0 |
| `31-admin-settings-akun` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `02-package-detail` | wide | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `02-package-detail-ketentuan` | wide | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `06-booking-success` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `08-reviews-index` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `12-auth-login-error` | wide | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `14-user-profile` | wide | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 6 |
| `15-user-cek-tiket` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 |
| `16-admin-dashboard` | wide | 0 | 0 | 0 | 1 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `17-admin-bookings` | wide | 0 | 0 | 0 | 3 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `18-admin-bookings-modal-detail` | wide | 0 | 0 | 0 | 4 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 20 |
| `19-admin-bookings-modal-assign` | wide | 0 | 0 | 0 | 2 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 20 |
| `20-admin-bookings-modal-confirm` | wide | 0 | 0 | 0 | 3 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `21-admin-scanner` | wide | 0 | 1 | 0 | 5 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 |
| `22-admin-ticket-scan` | wide | 0 | 0 | 0 | 4 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 | 0 | 1 | 1 |
| `23-admin-armada` | wide | 23 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `24-admin-packages` | wide | 0 | 0 | 0 | 2 | 0 | 2 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `25-admin-schedules` | wide | 0 | 0 | 0 | 2 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `26-admin-expenses` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `27-admin-reports-penjualan` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `28-admin-reports-laba-rugi` | wide | 0 | 0 | 0 | 3 | 0 | 3 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 48 | 0 |
| `29-admin-reviews` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `30-admin-notifications` | wide | 0 | 0 | 0 | 5 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 0 |
| `31-admin-settings-akun` | wide | 0 | 0 | 0 | 2 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `32-admin-settings-usaha` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `33-admin-settings-beranda` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `34-admin-settings-operasional` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `35-admin-settings-pembayaran` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

## Check 16: Uji Fungsional (`03`, `04`, `05`)
| Halaman | VP | Uji | Status | Alasan / Selector |
| :--- | :--- | :--- | :--- | :--- |
| `03-booking-create-empty` | desktop | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `03-booking-create-empty` | desktop | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `03-booking-create-empty` | desktop | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-18 title="Jadwal Tanggal: Jumat, 18 Desember 2026" sessions=4 sum="Jumat, 18 Desember 2026 · Sesi Siang / Sore (13:30 WIB)" (`#calGrid button[data-date="2026-12-18"]`) |
| `03-booking-create-empty` | desktop | d. WA valid → badge + centang + sejajar | **GAGAL** | badge="Format nomor valid" visible=true icon=true dy=0px (`#wa`) |
| `03-booking-create-empty` | desktop | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `04-booking-create-filled` | desktop | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `04-booking-create-filled` | desktop | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `04-booking-create-filled` | desktop | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-18 title="Jadwal Tanggal: Jumat, 18 Desember 2026" sessions=4 sum="Jumat, 18 Desember 2026 · Sesi Siang / Sore (13:30 WIB)" (`#calGrid button[data-date="2026-12-18"]`) |
| `04-booking-create-filled` | desktop | d. WA valid → badge + centang + sejajar | **GAGAL** | badge="Format nomor valid" visible=true icon=true dy=0px (`#wa`) |
| `04-booking-create-filled` | desktop | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `05-booking-payment` | desktop | 05. Tepat satu metode terpilih awal | **LULUS** | awal terpilih=1 (`#tabBtnBri,#tabBtnDana,#tabBtnCash`) |
| `05-booking-payment` | desktop | 05. Ringkasan Tagihan berubah saat metode diganti | **LULUS** | fee/total/badge berubah di setiap metode (`#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge`) |
| `03-booking-create-empty` | mobile | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `03-booking-create-empty` | mobile | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `03-booking-create-empty` | mobile | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-18 title="Jadwal Tanggal: Jumat, 18 Desember 2026" sessions=4 sum="Jumat, 18 Desember 2026 · Sesi Siang / Sore (13:30 WIB)" (`#calGrid button[data-date="2026-12-18"]`) |
| `03-booking-create-empty` | mobile | d. WA valid → badge + centang + sejajar | **GAGAL** | badge="Format nomor valid" visible=true icon=true dy=0px (`#wa`) |
| `03-booking-create-empty` | mobile | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `04-booking-create-filled` | mobile | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `04-booking-create-filled` | mobile | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `04-booking-create-filled` | mobile | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-18 title="Jadwal Tanggal: Jumat, 18 Desember 2026" sessions=4 sum="Jumat, 18 Desember 2026 · Sesi Siang / Sore (13:30 WIB)" (`#calGrid button[data-date="2026-12-18"]`) |
| `04-booking-create-filled` | mobile | d. WA valid → badge + centang + sejajar | **GAGAL** | badge="Format nomor valid" visible=true icon=true dy=0px (`#wa`) |
| `04-booking-create-filled` | mobile | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `05-booking-payment` | mobile | 05. Tepat satu metode terpilih awal | **LULUS** | awal terpilih=1 (`#tabBtnBri,#tabBtnDana,#tabBtnCash`) |
| `05-booking-payment` | mobile | 05. Ringkasan Tagihan berubah saat metode diganti | **LULUS** | fee/total/badge berubah di setiap metode (`#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge`) |
| `03-booking-create-empty` | wide | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `03-booking-create-empty` | wide | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `03-booking-create-empty` | wide | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-18 title="Jadwal Tanggal: Jumat, 18 Desember 2026" sessions=4 sum="Jumat, 18 Desember 2026 · Sesi Siang / Sore (13:30 WIB)" (`#calGrid button[data-date="2026-12-18"]`) |
| `03-booking-create-empty` | wide | d. WA valid → badge + centang + sejajar | **GAGAL** | badge="Format nomor valid" visible=true icon=true dy=0px (`#wa`) |
| `03-booking-create-empty` | wide | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `04-booking-create-filled` | wide | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `04-booking-create-filled` | wide | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `04-booking-create-filled` | wide | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-18 title="Jadwal Tanggal: Jumat, 18 Desember 2026" sessions=4 sum="Jumat, 18 Desember 2026 · Sesi Siang / Sore (13:30 WIB)" (`#calGrid button[data-date="2026-12-18"]`) |
| `04-booking-create-filled` | wide | d. WA valid → badge + centang + sejajar | **GAGAL** | badge="Format nomor valid" visible=true icon=true dy=0px (`#wa`) |
| `04-booking-create-filled` | wide | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `05-booking-payment` | wide | 05. Tepat satu metode terpilih awal | **LULUS** | awal terpilih=1 (`#tabBtnBri,#tabBtnDana,#tabBtnCash`) |
| `05-booking-payment` | wide | 05. Ringkasan Tagihan berubah saat metode diganti | **LULUS** | fee/total/badge berubah di setiap metode (`#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge`) |

- [S1 Kartu Bersarang d=3] `desktop/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `desktop/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `desktop/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `mobile/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `mobile/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `mobile/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `wide/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `wide/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S1 Kartu Bersarang d=3] `wide/23-admin-armada`: `div.bg-white.rounded-2xl > div.bg-[#F8FAF9].rounded-3xl > div.flex.items-center`
- [S2 Tombol Primer Ganda=2] `desktop/21-admin-scanner`: `#btnStartScan` "Mulai Kamera Scanner", `#btnManualSubmit` "Periksa Data E-Tiket"
- ...dan 244 temuan detail lainnya (lihat `audit/structure.json`).

## Check 17: Fixed/Sticky vs Kotak QR (Halaman 06, Mobile)
| Viewport | Status | Keterangan |
| :--- | :--- | :--- |
| mobile-360 | **LULUS** | tidak ada elemen fixed/sticky beririsan dengan kotak QR (`img[alt^="QR Code Tiket"]`) |
| mobile-390 | **LULUS** | tidak ada elemen fixed/sticky beririsan dengan kotak QR (`img[alt^="QR Code Tiket"]`) |

## Check 18: Animasi Centang & prefers-reduced-motion (Halaman 06)
| Reduced Motion | Status | Keterangan |
| :--- | :--- | :--- |
| `no-preference` | **LULUS** | animationName="checkmarkWrapperReveal, checkmarkGlowPulse" aktif (`.checkmark-wrapper`) |
| `reduce` | **LULUS** | animationName=none (animasi dimatikan) (`.checkmark-wrapper`) |

## Check 19-21: Mobile Overflow, Emoji Terender, Kontrol Dashboard
- **Check 19 (Mobile overflow-x)**: 1 halaman (`16-admin-dashboard` (2)) | Pengecualian `data-scroll`: **11** (tabs: 8, carousel: 1, table: 2)
- **Check 20 (Emoji/piktograf terender)**: 0 halaman×vp (0)
- **Check 21 (Dashboard mobile kontrol keluar viewport)**: 0
- **Check 22 (Admin desktop/wide tabel terpotong)**: 0 halaman×vp
- **Check 23 (Teks UI Inggris bawaan Laravel)**: 0 halaman×vp
