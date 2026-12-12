# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-12-12T14:16:26.911Z | Total halaman × viewport: **3**

## Perubahan sejak baseline
- **Temuan BARU**: 15
- **Temuan TERSELESAIKAN**: 145
- **Temuan Tetap**: 0
- Contoh baru: `desktop:03-booking-create-empty|contrast|.opacity-60 > .items-start.gap-2.justify-between > .gap-2.flex.items-center > .sm\:text-sm.font-display.font-bold`, `desktop:03-booking-create-empty|contrast|.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`, `desktop:03-booking-create-empty|contrast|.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`
- Contoh selesai: `desktop:01-home|color|color:#3D6B49`, `desktop:01-home|color|borderTopColor:#DCE6DE`, `desktop:05-booking-payment|color|backgroundColor:#00529C`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 4. Kontras Warna (axe color-contrast) (15 temuan sampel/grup)
- `desktop/03-booking-create-empty` `.opacity-60 > .items-start.gap-2.justify-between > .gap-2.flex.items-center > .sm\:text-sm.font-display.font-bold`: Fix any of the following: Element has insufficient color contrast of 4.24 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`: Fix any of the following: Element has insufficient color contrast of 2.62 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`: Fix any of the following: Element has insufficient color contrast of 2.51 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-emerald-700`: Fix any of the following: Element has insufficient color contrast of 2.51 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .text-merapiText-muted.text-xs`: Fix any of the following: Element has insufficient color contrast of 2.43 (foreground colo

## Agregat Situs-Wide
### a. Kontras Warna (4 pasangan unik)
- **6x** (#66ab95 di atas #f8f8f3, rasio 2.51): `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`, `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-emerald-700`
- **3x** (#727871 di atas #f8f8f3, rasio 4.24): `.opacity-60 > .items-start.gap-2.justify-between > .gap-2.flex.items-center > .sm\:text-sm.font-display.font-bold`
- **3x** (#949d94 di atas #f8f8f3, rasio 2.62): `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`
- **3x** (#9aa39a di atas #f8f8f3, rasio 2.43): `.opacity-60 > div:nth-child(2) > .text-merapiText-muted.text-xs`
### b. Warna di Luar Token (0 warna unik)
### c. Axe Semua Halaman (per Rule ID)
- 0 pelanggaran axe di seluruh halaman.
### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)
- 0 target sentuh < 40x40px.
