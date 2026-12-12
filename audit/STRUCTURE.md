# Laporan Audit Struktur UI — Jeep Wukirsari

Dihasilkan: 2026-12-12T15:11:14.644Z | Total halaman × viewport: **15**

## Agregat Situs-Wide
- **Rata-rata varian tombol/halaman**: 3.9 | **Skala radius**: 12px, pill/full, 16px, 24px, 8px
- **Container max-width**: 1280px, 768px, 576px, 384px, 512px
- **Ukuran H1 Publik**: desktop:36px, mobile:28px, wide:36px | **Admin**: -
- **Aturan**: `chip/tab` (`role="tab"`, `[aria-selected]`, `.chip-tab`, toggle segmen) dihitung terpisah (maks 2 gaya, lihat `DESIGN/STYLEGUIDE.md` 5.1.1); `[role="radio"]`/`[role="gridcell"]` (kartu opsi/sel kalender) dikecualikan dari tombol aksi; `5.Rad` mengecualikan elemen dekoratif tanpa teks `<= 10px`.

## Ringkasan per Halaman (Baris Non-Nol)
| Halaman | VP | 1.Card | 2.Pri | 3.Align | 4.Btn | 5.Rad | 6.Tbl | 7.Nav | 8.Sep | 9.Dgr | 10.Grid | 11.H1 | 12.Fix | 13.Dup | 14.Wrap | 15.Ovr |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 1 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 3 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `07-ticket-show-public` | mobile | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 0 | 0 |
| `06-booking-success` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |

## Check 16: Uji Fungsional (`03`, `04`, `05`)
| Halaman | VP | Uji | Status | Alasan / Selector |
| :--- | :--- | :--- | :--- | :--- |
| `03-booking-create-empty` | desktop | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `03-booking-create-empty` | desktop | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `03-booking-create-empty` | desktop | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-13 title="Jadwal Tanggal: Minggu, 13 Desember 2026" sessions=4 sum="Minggu, 13 Desember 2026 · Sesi Pagi 1 (08:00 WIB)" (`#calGrid button[data-date="2026-12-13"]`) |
| `03-booking-create-empty` | desktop | d. WA valid → badge + centang + sejajar | **LULUS** | badge="WhatsApp Aktif" visible=true icon=true dy=0px (`#wa`) |
| `03-booking-create-empty` | desktop | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `04-booking-create-filled` | desktop | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `04-booking-create-filled` | desktop | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `04-booking-create-filled` | desktop | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-13 title="Jadwal Tanggal: Minggu, 13 Desember 2026" sessions=4 sum="Minggu, 13 Desember 2026 · Sesi Pagi 1 (08:00 WIB)" (`#calGrid button[data-date="2026-12-13"]`) |
| `04-booking-create-filled` | desktop | d. WA valid → badge + centang + sejajar | **LULUS** | badge="WhatsApp Aktif" visible=true icon=true dy=0px (`#wa`) |
| `04-booking-create-filled` | desktop | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `05-booking-payment` | desktop | 05. Tepat satu metode terpilih awal | **LULUS** | awal terpilih=1 (`#tabBtnBri,#tabBtnDana,#tabBtnCash`) |
| `05-booking-payment` | desktop | 05. Ringkasan Tagihan berubah saat metode diganti | **LULUS** | fee/total/badge berubah di setiap metode (`#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge`) |
| `03-booking-create-empty` | mobile | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `03-booking-create-empty` | mobile | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `03-booking-create-empty` | mobile | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-13 title="Jadwal Tanggal: Minggu, 13 Desember 2026" sessions=4 sum="Minggu, 13 Desember 2026 · Sesi Pagi 1 (08:00 WIB)" (`#calGrid button[data-date="2026-12-13"]`) |
| `03-booking-create-empty` | mobile | d. WA valid → badge + centang + sejajar | **LULUS** | badge="WhatsApp Aktif" visible=true icon=true dy=0px (`#wa`) |
| `03-booking-create-empty` | mobile | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `04-booking-create-filled` | mobile | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `04-booking-create-filled` | mobile | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `04-booking-create-filled` | mobile | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-13 title="Jadwal Tanggal: Minggu, 13 Desember 2026" sessions=4 sum="Minggu, 13 Desember 2026 · Sesi Pagi 1 (08:00 WIB)" (`#calGrid button[data-date="2026-12-13"]`) |
| `04-booking-create-filled` | mobile | d. WA valid → badge + centang + sejajar | **LULUS** | badge="WhatsApp Aktif" visible=true icon=true dy=0px (`#wa`) |
| `04-booking-create-filled` | mobile | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `05-booking-payment` | mobile | 05. Tepat satu metode terpilih awal | **LULUS** | awal terpilih=1 (`#tabBtnBri,#tabBtnDana,#tabBtnCash`) |
| `05-booking-payment` | mobile | 05. Ringkasan Tagihan berubah saat metode diganti | **LULUS** | fee/total/badge berubah di setiap metode (`#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge`) |
| `03-booking-create-empty` | wide | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `03-booking-create-empty` | wide | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `03-booking-create-empty` | wide | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-13 title="Jadwal Tanggal: Minggu, 13 Desember 2026" sessions=4 sum="Minggu, 13 Desember 2026 · Sesi Pagi 1 (08:00 WIB)" (`#calGrid button[data-date="2026-12-13"]`) |
| `03-booking-create-empty` | wide | d. WA valid → badge + centang + sejajar | **LULUS** | badge="WhatsApp Aktif" visible=true icon=true dy=0px (`#wa`) |
| `03-booking-create-empty` | wide | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `04-booking-create-filled` | wide | a. Kalender ≥28 sel hari terlihat | **LULUS** | 31 sel terlihat (`#calGrid`) |
| `04-booking-create-filled` | wide | b. Label toggle sinkron | **LULUS** | label="Sembunyikan Kalender" terlihat=true (`#toggleCalText`) |
| `04-booking-create-filled` | wide | c. Klik tanggal → jadwal & ringkasan update | **LULUS** | date=2026-12-13 title="Jadwal Tanggal: Minggu, 13 Desember 2026" sessions=4 sum="Minggu, 13 Desember 2026 · Sesi Pagi 1 (08:00 WIB)" (`#calGrid button[data-date="2026-12-13"]`) |
| `04-booking-create-filled` | wide | d. WA valid → badge + centang + sejajar | **LULUS** | badge="WhatsApp Aktif" visible=true icon=true dy=0px (`#wa`) |
| `04-booking-create-filled` | wide | e. Tepat satu skema terpilih | **LULUS** | terpilih=1 tipe=dp (`.po`) |
| `05-booking-payment` | wide | 05. Tepat satu metode terpilih awal | **LULUS** | awal terpilih=1 (`#tabBtnBri,#tabBtnDana,#tabBtnCash`) |
| `05-booking-payment` | wide | 05. Ringkasan Tagihan berubah saat metode diganti | **LULUS** | fee/total/badge berubah di setiap metode (`#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge`) |

- [S5 Grid Yatim] `desktop/03-booking-create-empty`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `desktop/03-booking-create-empty`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `desktop/04-booking-create-filled`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `desktop/04-booking-create-filled`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `desktop/06-booking-success`: `div.grid.grid-cols-1` (7 item, 2 kol)
- [S5 Grid Yatim] `mobile/03-booking-create-empty`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `mobile/04-booking-create-filled`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `wide/03-booking-create-empty`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `wide/03-booking-create-empty`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `wide/04-booking-create-filled`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `wide/04-booking-create-filled`: `#calGrid` (33 item, 7 kol)
- [S5 Grid Yatim] `wide/06-booking-success`: `div.grid.grid-cols-1` (7 item, 2 kol)
- [S15 Tumpang Tindih] `mobile/03-booking-create-empty`: `span` "2 - 2.5 jam" ↔ `span.block.text-xs` "TOTAL TAGIHAN" (554px²)
- [S15 Tumpang Tindih] `mobile/04-booking-create-filled`: `p.text-[13px].text-merapiText-secondary` "Belum termasuk biaya laya" ↔ `span.block.text-xs` "TOTAL TAGIHAN" (994px²)
- [S15 Tumpang Tindih] `mobile/04-booking-create-filled`: `p.text-[13px].text-merapiText-secondary` "Belum termasuk biaya laya" ↔ `#mTotal` "Rp 1.100.000" (2097px²)
- [S15 Tumpang Tindih] `mobile/04-booking-create-filled`: `p.text-[13px].text-merapiText-secondary` "Belum termasuk biaya laya" ↔ `a.px-5.py-3` "Rincian Pembayaran" (5201px²)
