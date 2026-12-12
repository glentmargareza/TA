# Laporan Audit Struktur UI — Jeep Wukirsari

Dihasilkan: 2026-12-12T14:15:04.334Z | Total halaman × viewport: **3**

## Perubahan sejak baseline
- **Temuan BARU**: 1 | **TERSELESAIKAN**: 117 | **Tetap**: 2

## Agregat Situs-Wide
- **Rata-rata varian tombol/halaman**: 4.0 | **Skala radius**: 12px, pill/full, 16px, 24px, 8px
- **Container max-width**: 1280px, 768px
- **Ukuran H1 Publik**: desktop:36px, mobile:28px, wide:36px | **Admin**: -
- **Aturan**: `chip/tab` (`role="tab"`, `[aria-selected]`, `.chip-tab`, toggle segmen) dihitung terpisah (maks 2 gaya, lihat `DESIGN/STYLEGUIDE.md` 5.1.1); `[role="radio"]`/`[role="gridcell"]` (kartu opsi/sel kalender) dikecualikan dari tombol aksi; `5.Rad` mengecualikan elemen dekoratif tanpa teks `<= 10px`.

## Ringkasan per Halaman (Baris Non-Nol)
| Halaman | VP | 1.Card | 2.Pri | 3.Align | 4.Btn | 5.Rad | 6.Tbl | 7.Nav | 8.Sep | 9.Dgr | 10.Grid | 11.H1 | 12.Fix |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 |

## Detail Temuan Prioritas
- [S5 Grid Yatim] `desktop/03-booking-create-empty`: `#pkgs` (5 item, 3 kol)
- [S5 Grid Yatim] `wide/03-booking-create-empty`: `#pkgs` (5 item, 3 kol)
