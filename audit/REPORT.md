# Laporan Audit UI Otomatis — Jeep Wukirsari

Dihasilkan: 2026-12-31T03:49:08.742Z | Total halaman × viewport: **3** | **TERALIHKAN**: **0**

## Perubahan sejak baseline
- **Temuan BARU**: 89
- **Temuan TERSELESAIKAN**: 181
- **Temuan Tetap**: 2
- Contoh baru: `desktop:01-home|color|color:OKLCH(0.555 0.163 48.998)`, `desktop:01-home|color|color:OKLAB(0.999994 0.0000455677 0.0000200868 / 0.8)`, `desktop:01-home|color|color:OKLCH(0.765 0.177 163.223)`
- Contoh selesai: `desktop:01-home|color|color:#3D6B49`, `desktop:05-booking-payment|req|http://127.0.0.1:8000/booking/slot-availability?trip_date=2026-12-14&jeep_quantity=2`, `desktop:05-booking-payment|color|backgroundColor:#00529C`

## Ringkasan per Halaman
| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `01-home` | desktop | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 33 | 0 | 0 | 0 |
| `01-home` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 25 | 0 | 0 | 0 |
| `01-home` | wide | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 33 | 0 | 0 | 0 |

## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)
### 9. Warna di Luar Token (Top Pemakaian) (6 temuan sampel/grup)
- `desktop/01-home` color `OKLCH(0.555 0.163 48.998)` (27x, cth: `svg`)
- `desktop/01-home` color `OKLAB(0.999994 0.0000455677 0.0000200868 / 0.8)` (27x, cth: `#kontak`)
- `mobile/01-home` color `OKLCH(0.555 0.163 48.998)` (27x, cth: `svg`)
- `mobile/01-home` color `OKLAB(0.999994 0.0000455677 0.0000200868 / 0.8)` (27x, cth: `#kontak`)
- `wide/01-home` color `OKLCH(0.555 0.163 48.998)` (27x, cth: `svg`)

## Agregat Situs-Wide
### a. Kontras Warna (0 pasangan unik)
- 0 pelanggaran kontras.
### b. Warna di Luar Token (33 warna unik)
- `OKLCH(0.555 0.163 48.998)` [lainnya]: **81x** di 3 halaman — `svg`
- `OKLAB(0.999994 0.0000455677 0.0000200868 / 0.8)` [lainnya]: **81x** di 3 halaman — `#kontak`
- `OKLCH(0.765 0.177 163.223)` [lainnya]: **69x** di 3 halaman — `svg`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.75)` [lainnya]: **69x** di 3 halaman — `ul.grid.grid-cols-2`
- `OKLCH(0.845 0.143 164.978)` [lainnya]: **27x** di 3 halaman — `span.block.text-xs`
- `OKLAB(0.765 -0.169466 0.0510906 / 0.8)` [lainnya]: **24x** di 2 halaman — `div.hidden.absolute`
- `OKLAB(0.929017 -0.0108225 0.00648415 / 0.7)` [lainnya]: **24x** di 3 halaman — `div.pt-3.flex`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.95)` [lainnya]: **18x** di 3 halaman — `p.text-sm.text-white/95`
- `OKLCH(0.554 0.046 257.417)` [lainnya]: **18x** di 3 halaman — `svg`
- `#0B2012` [lainnya]: **12x** di 3 halaman — `div.bg-[#0B2012].rounded-2xl`
- `OKLAB(0.765 -0.169466 0.0510906 / 0.2)` [lainnya]: **12x** di 3 halaman — `div.bg-[#0B2012].rounded-2xl`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.1)` [lainnya]: **12x** di 3 halaman — `a.btn-icon.rounded-full`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.85)` [lainnya]: **10x** di 2 halaman — `a.desktop-nav-link.text-xs`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.9)` [lainnya]: **10x** di 2 halaman — `a.btn-sm.inline-flex`
- `OKLCH(0.432 0.095 166.913)` [lainnya]: **9x** di 3 halaman — `span.text-xs.font-medium`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.05)` [lainnya]: **9x** di 3 halaman — `a.btn-icon.rounded-full`
- `#DCE6DE` [lainnya]: **6x** di 2 halaman — `div.flex.items-center`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.2)` [lainnya]: **6x** di 2 halaman — `span.hidden.text-white/20`, `a.btn-sm.whitespace-nowrap`
- `OKLCH(0.924 0.12 95.746)` [lainnya]: **5x** di 3 halaman — `p.font-script.text-2xl`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.45)` [lainnya]: **4x** di 1 halaman — `span.hero-mobile-dot.block`
- `OKLAB(0.263342 -0.0400661 0.0270946 / 0.95)` [lainnya]: **3x** di 3 halaman — `#mainNavbar`
- `OKLAB(0.333289 -0.054162 0.0377088 / 0.6)` [lainnya]: **3x** di 3 halaman — `#mainNavbar`
- `OKLAB(0.263342 -0.040066 0.0270946 / 0.6)` [lainnya]: **3x** di 3 halaman — `a.min-h-[44px].inline-flex`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.55)` [lainnya]: **3x** di 3 halaman — `a.min-h-[44px].inline-flex`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.25)` [lainnya]: **3x** di 3 halaman — `div.hidden.ml-auto`, `#btnMobileMenuToggle`
- `OKLAB(0.378 -0.0755699 0.0147714 / 0.1)` [lainnya]: **3x** di 3 halaman — `div.relative.rounded-3xl`
- `OKLAB(0.95 -0.0497414 0.0151591 / 0.95)` [lainnya]: **3x** di 3 halaman — `span.font-script.text-2xl`
- `OKLAB(0.333289 -0.054162 0.0377088 / 0.4)` [lainnya]: **3x** di 3 halaman — `#kontak`
- `OKLAB(0.696 -0.162114 0.0511766 / 0.1)` [lainnya]: **3x** di 3 halaman — `div.inline-flex.items-center`
- `OKLAB(0.696 -0.162114 0.0511766 / 0.25)` [lainnya]: **3x** di 3 halaman — `div.inline-flex.items-center`
- `OKLAB(0.999994 0.0000455678 0.0000200868 / 0.35)` [lainnya]: **2x** di 2 halaman — `a.btn-sm.inline-flex`
- `OKLAB(0.263342 -0.040066 0.0270946 / 0.8)` [lainnya]: **2x** di 2 halaman — `div.hidden.ml-auto`
- `OKLAB(0.945151 -0.00937927 0.00549018 / 0.85)` [lainnya]: **2x** di 2 halaman — `button.gallery-thumb-desktop.group`
### c. Axe Semua Halaman (per Rule ID)
- 0 pelanggaran axe di seluruh halaman.
### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)
- 0 target sentuh < 40x40px.
### e. Pengecualian Konsol False Positive & Warna Merek
- Pesan konsol `Permissions policy` kamera pada `21-admin-scanner` di peramban headless tanpa kamera dikecualikan: **0 kasus**.
- Warna merek metode pembayaran (`#00529C` BRI, `#0369A1` DANA, `#047857` Cash) dikecualikan: **0 kasus**.
