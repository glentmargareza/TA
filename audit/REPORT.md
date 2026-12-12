# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-12-12T15:09:53.738Z | Total halaman × viewport: **15**

## Perubahan sejak baseline
- **Temuan BARU**: 34
- **Temuan TERSELESAIKAN**: 141
- **Temuan Tetap**: 4
- Contoh baru: `desktop:03-booking-create-empty|contrast|.opacity-60 > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`, `desktop:03-booking-create-empty|contrast|.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`, `desktop:03-booking-create-empty|contrast|.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`
- Contoh selesai: `desktop:01-home|color|color:#3D6B49`, `desktop:01-home|color|borderTopColor:#DCE6DE`, `desktop:05-booking-payment|color|color:#00529C`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `03-booking-create-empty` | desktop | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | desktop | 0 | 0 | 0 | 0 | 4 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `06-booking-success` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `07-ticket-show-public` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | mobile | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | mobile | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `06-booking-success` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `07-ticket-show-public` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `03-booking-create-empty` | wide | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `04-booking-create-filled` | wide | 0 | 0 | 0 | 0 | 5 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| `05-booking-payment` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 |
| `06-booking-success` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 |
| `07-ticket-show-public` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 4. Kontras Warna (axe color-contrast) (29 temuan sampel/grup)
- `desktop/03-booking-create-empty` `.opacity-60 > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`: Fix any of the following: Element has insufficient color contrast of 4.21 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`: Fix any of the following: Element has insufficient color contrast of 2.62 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`: Fix any of the following: Element has insufficient color contrast of 2.52 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-emerald-700`: Fix any of the following: Element has insufficient color contrast of 2.52 (foreground colo
- `desktop/03-booking-create-empty` `.opacity-60 > div:nth-child(2) > .text-merapiText-muted.text-xs`: Fix any of the following: Element has insufficient color contrast of 2.43 (foreground colo
### 9. Warna di Luar Token (Top Pemakaian) (9 temuan sampel/grup)
- `desktop/05-booking-payment` backgroundColor `#00529C` (1x, cth: `div.w-11.h-11`)
- `desktop/05-booking-payment` color `#0C4A6E` (1x, cth: `p.text-xs.text-sky-900`)
- `desktop/06-booking-success` color `#022C22` (3x, cth: `div.font-bold.text-emerald-950`)
- `mobile/05-booking-payment` backgroundColor `#00529C` (1x, cth: `div.w-11.h-11`)
- `mobile/05-booking-payment` color `#0C4A6E` (1x, cth: `p.text-xs.text-sky-900`)

## Agregat Situs-Wide
### a. Kontras Warna (4 pasangan unik)
- **12x** (#68ae9a di atas #fcfcfa, rasio 2.52): `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary > .text-emerald-700`, `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .text-emerald-700`
- **6x** (#97a098 di atas #fcfcfa, rasio 2.62): `.opacity-60 > div:nth-child(2) > .gap-2.justify-between.text-xs > .font-medium.text-merapiText-secondary`
- **6x** (#9da69f di atas #fcfcfa, rasio 2.43): `.opacity-60 > div:nth-child(2) > .text-merapiText-muted.text-xs`
- **5x** (#757b76 di atas #fcfcfa, rasio 4.21): `.opacity-60 > .items-start.gap-2.justify-between > .gap-2.items-center.flex > .sm\:text-sm.font-display.text-merapiText-primary`, `.opacity-60 > .items-start.gap-2.justify-between > .gap-2.flex.items-center > .sm\:text-sm.font-display.text-merapiText-primary`
### b. Warna di Luar Token (3 warna unik)
- `#022C22` [lainnya]: **9x** di 3 halaman — `div.font-bold.text-emerald-950`
- `#00529C` [lainnya]: **3x** di 3 halaman — `div.w-11.h-11`
- `#0C4A6E` [lainnya]: **3x** di 3 halaman — `p.text-xs.text-sky-900`
### c. Axe Semua Halaman (per Rule ID)
- 0 pelanggaran axe di seluruh halaman.
### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)
- 0 target sentuh < 40x40px.
