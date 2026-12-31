# Laporan Audit Struktur UI — Jeep Wukirsari

Dihasilkan: 2026-12-31T03:49:20.946Z | Total halaman × viewport: **3** | **TERALIHKAN**: **0**

## Perubahan sejak baseline
- **Temuan BARU**: 1 | **TERSELESAIKAN**: 315 | **Tetap**: 0

## Agregat Situs-Wide
- **Rata-rata varian tombol/halaman**: 4.0 | **Skala radius**: pill/full, 16px, 24px, 8px, 12px
- **Container max-width**: 1280px, 672px
- **Ukuran H1 Publik**: desktop:52px, mobile:28px, wide:52px | **Admin**: -
- **Aturan**: `chip/tab` (`role="tab"`, `[aria-selected]`, `.chip-tab`, toggle segmen) dihitung terpisah (maks 2 gaya, lihat `DESIGN/STYLEGUIDE.md` 5.1.1); `[role="radio"]`/`[role="gridcell"]` dikecualikan dari tombol aksi; `5.Rad` mengecualikan elemen dekoratif tanpa teks `<= 10px`; **Check 13** mengecualikan heading daftar berulang (`.notification-title`/induk list sama); **Check 14** mengukur baris teks aktual via `Range.getClientRects()` & mengecualikan heading uppercase `<13px`; **Check 15** mengecualikan lapisan `fixed`/`sticky` non-leluhur & area luar modal terbuka (`18`–`20`).
- **Jumlah Kasus Dikecualikan**: Check 13 (daftar berulang): **12** | Check 14: **0** heading kecil + **0** sel 1-baris `Range` | Check 15: **0** `fixed`/`sticky` + **0** luar modal | Check 19 (`data-scroll`): **1** + tersembunyi visual: **1**

## Ringkasan per Halaman (Baris Non-Nol)
| Halaman | VP | 1.Card | 2.Pri | 3.Align | 4.Btn | 5.Rad | 6.Tbl | 7.Nav | 8.Sep | 9.Dgr | 10.Grid | 11.H1 | 12.Fix | 13.Dup | 14.Wrap | 15.Ovr |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `01-home` | mobile | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 0 | 0 | 0 |

## Check 16: Uji Fungsional (`03`, `04`, `05`)
| Halaman | VP | Uji | Status | Alasan / Selector |
| :--- | :--- | :--- | :--- | :--- |

- [S5 Grid Yatim] `mobile/01-home`: `ul.grid.grid-cols-2` (5 item, 2 kol)

## Check 17: Fixed/Sticky vs Kotak QR (Halaman 06, Mobile)
| Viewport | Status | Keterangan |
| :--- | :--- | :--- |
| - | **TIDAK DIUJI** | Halaman 06 tidak termasuk target audit. |

## Check 18: Animasi Centang & prefers-reduced-motion (Halaman 06)
| Reduced Motion | Status | Keterangan |
| :--- | :--- | :--- |
| - | **TIDAK DIUJI** | Halaman 06 tidak tersedia. |

## Check 19-21: Mobile Overflow, Emoji Terender, Kontrol Dashboard
- **Check 19 (Mobile overflow-x)**: 1 halaman (`01-home` (1)) | Pengecualian `data-scroll`: **1** (tabs: 0, carousel: 1, table: 0) | Pengecualian tersembunyi visual (`sr-only`/`clip-path`/off-screen): **1**
- **Check 20 (Emoji/piktograf terender)**: 0 halaman×vp (0)
- **Check 21 (Dashboard mobile kontrol keluar viewport)**: TIDAK DIUJI
- **Check 22 (Admin desktop/wide tabel terpotong)**: 0 halaman×vp
- **Check 23 (Teks UI Inggris bawaan Laravel)**: 0 halaman×vp
