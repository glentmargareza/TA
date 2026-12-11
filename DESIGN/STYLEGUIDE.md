# Design System & UI/UX Style Guide (DESIGN/STYLEGUIDE.md)
## Proyek: Platform Pemesanan Jeep Wukirsari Adventure Tour (Lereng Merapi)

> **Dokumen Resmi Panduan Desain Antarmuka (UI/UX)**: Dokumen ini disusun berdasarkan referensi desain resmi visual web *Jeep Wukirsari Adventure Tour*. Seluruh pengembang dan AI Agent **WAJIB** menerapkan palet warna, tipografi, tata letak (*layout*), dan gaya komponen sesuai spesifikasi di bawah ini.

---

## 1. Filosofi Desain & Karakter Visual

* **Tema Visual**: *Lush Nature, Mountain Adventure, Eco-Tourism Elegance, & Premium Outdoor*.
* **Karakter Tone**: Menghadirkan kesejukan lereng Gunung Merapi di kawasan Wukirsari/Cangkringan dengan perpaduan **Deep Pine Forest Green** (hijau hutan pinus), **Sage Cream Canvas** (krem lembut alami), dan **Golden Sunrise Glow** (aksen matahari fajar).
* **Prinsip Tampilan**: Bersih (*clean*), luas (*spacious*), fotografi alam beresolusi tinggi, kartu membulat modern (*soft rounded corners*), serta mudah dioperasikan di layar ponsel (*Mobile-First*) maupun desktop.

---

## 2. Palet Warna Resmi (Official Color Palette)

```
+-----------------------------------------------------------------------------------------+
|                    PALET WARNA RESMI JEEP WUKIRSARI ADVENTURE TOUR                     |
+-----------------------------------------------------------------------------------------+
| [Deep Forest Green]       #1E3F20 (rgb 30, 63, 32)   -> Warna Brand Utama, Tombol CTA   |
| [Forest Dark / Footer]    #142B16 (rgb 20, 43, 22)   -> Background Footer & Dark Banner |
| [Forest Hover]            #265029 (rgb 38, 80, 41)   -> Interaksi Hover Tombol Primary  |
| [Sage Tint / Soft Light]  #E8EFE9 (rgb 232, 239, 233)-> Background Fitur Bar & Badges  |
| [Warm Cream Canvas]       #F7F7F2 (rgb 247, 247, 242)-> Background Halaman Utama       |
| [Pure White Surface]      #FFFFFF                    -> Latar Kartu Paket, Testimoni    |
| [Deep Charcoal Text]      #19231A (rgb 25, 35, 26)   -> Teks Judul (Heading H1/H2/H3)   |
| [Muted Forest Gray]       #526054 (rgb 82, 96, 84)   -> Teks Deskripsi & Metadata       |
| [Sunrise Gold / Stars]    #F59E0B / #EAB308          -> Bintang Testimoni & Aksen Fajar |
| [Border Soft Sage]        #E2EAE3 (rgb 226, 234, 227)-> Garis Pemisah & Border Kartu    |
+-----------------------------------------------------------------------------------------+
```

### Konfigurasi Tailwind CSS (`tailwind.config.ts`)
```typescript
// tailwind.config.ts
export default {
  theme: {
    extend: {
      colors: {
        wukirsari: {
          primary: '#1E3F20',    // Deep Forest Green (Tombol Utama & Brand)
          dark: '#142B16',       // Footer & Dark Container
          hover: '#265029',      // Hover State
          sage: '#E8EFE9',       // Background Fitur & Pill
          cream: '#F7F7F2',      // Warm Background Utama
          border: '#E2EAE3',     // Soft Border
        },
        merapiText: {
          primary: '#19231A',    // Judul & Teks Kontras Tinggi
          secondary: '#526054',  // Deskripsi & Caption
          muted: '#5C6B5F',      // Sub-label & Placeholder (WCAG AA >= 4.5:1 di White/Cream/Sage)
        },
        sunrise: {
          gold: '#F59E0B',       // Aksen Bintang & Golden Hour
          amber: '#D97706',
        }
      },
      borderRadius: {
        '2xl': '1rem',
        '3xl': '1.5rem',
        'pill': '9999px',
      }
    }
  }
}
```

### Token Status Semantik (Semantic Status Palette)
Untuk badge status, notifikasi, alert, dan indikator operasional admin:
- **`success`** (`emerald-*`): Lunas, Aktif, Selesai terverifikasi (`bg-emerald-50`/`100`, `text-emerald-700`/`800`, `border-emerald-200`).
- **`warning`** (`amber-*`): DP Terbayar, Peringatan, Menunggu Konfirmasi (`bg-amber-50`/`100`, `text-amber-700`/`800`, `border-amber-200`).
- **`danger`** (`rose-*`): Dibatalkan, Error, Aksi Destruktif (`bg-rose-50`/`100`, `text-rose-700`/`800`, `border-rose-200`).
- **`info`** (`sky-*`): Informasi, Pembayaran Digital / Bank (`bg-sky-50`/`100`, `text-sky-700`/`800`, `border-sky-200`).
- **`neutral`** (`slate-*`): Selesai netral, Non-aktif, Metadata sekunder (`bg-slate-50`/`100`/`200`, `text-slate-600`/`700`, `border-slate-200`).

---

## 3. Tipografi & Gaya Tulisan (Typography System)

* **Font Utama (UI, Body, Buttons, Metadata)**: `Plus Jakarta Sans` atau `Inter`
* **Font Display / Heading (Judul Hero & Judul Seksi)**: `Outfit` atau `Plus Jakarta Sans` (Bobot `font-bold` / `font-extrabold`)
* **Font Aksen Halus (Sub-heading & Script/Italic Tagline)**: `Playfair Display` (Italic) atau `Caveat` untuk teks seperti *"Petualangan di Lereng Merapi"* dan *"Mengapa Memilih"*

| Level Teks | Mobile (<640px) | Desktop (>=640px) | Bobot | Warna | Karakteristik |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Hero Title (Beranda)** | `30px` | `52px` (`lg:text-[52px]`) | Extrabold (800) | `#FFFFFF` | Line-height `1.15`, text shadow halus |
| **H1 Halaman Publik Lain** | `28px` (`text-[28px]`) | `36px` (`sm:text-4xl`) | Extrabold (800) | `#19231A` | Semua halaman publik non-Beranda |
| **H1 Admin & Form (Login/Daftar)** | `24px` (`text-2xl`) | `30px` (`sm:text-[30px]`) | Extrabold (800) | `#19231A` | Header admin & kartu autentikasi |
| **Section Title** | `text-xl (24px)` | `text-3xl (32px)` | Bold (700) | `#19231A` | Margin bottom rapat |
| **Card Title** | `text-lg (18px)` | `text-xl (20px)` | SemiBold (600) | `#19231A` | Contoh: *"Adventure"*, *"Lavature"* |
| **Price Tag** | `text-base (16px)` | `text-lg (18px)` | Bold (700) | `#19231A` | Contoh: *"Rp 450.000 / Jeep"* |
| **Body / Paragraf** | `text-sm (14px)` | `text-base (15px)` | Normal (400) | `#526054` | Line-height `1.6` |
| **Metadata / Badge**| `text-xs (12px)` | `text-xs (12px)` | Medium (500) | `#526054` | Durasi jam & batas kapasitas |

---

## 4. Rincian Tata Letak & Blok Antarmuka (Layout Structure)

Berdasarkan referensi desain resmi, halaman utama tersusun dari 7 blok utama:

```
+-----------------------------------------------------------------------------------------+
| 1. NAVBAR : [Logo Jeep Wukirsari]  Beranda  Paket  Tentang  Galeri  Kontak  [Booking ->]|
+-----------------------------------------------------------------------------------------+
| 2. HERO SECTION :                                                                       |
|    - Sub-badge: "⛰️ Petualangan di Lereng Merapi"                                       |
|    - Headline: "Jelajahi Keindahan Alam Merapi Bersama Jeep Wukirsari"                  |
|    - Deskripsi & Dual CTA: [Booking Sekarang ->]  [Jelajahi Paket]                      |
|    - Slider dots (01 02 03 04 05) & Badge Lokasi "📍 Wukirsari, Sleman, Yogyakarta"     |
+-----------------------------------------------------------------------------------------+
| 3. VALUE BAR (4 Fitur): [Jeep 4x4] [Driver Berpengalaman] [Fasilitas] [Lokasi Strategis]|
+-----------------------------------------------------------------------------------------+
| 4. PAKET WISATA POPULER (3 Kartu):                                                      |
|    - [Adventure - Rp 450.000]   [Lavature - Rp 550.000]   [Sunrise Tour - Rp 700.000]   |
+-----------------------------------------------------------------------------------------+
| 5. VALUE PROPOSITION : "Mengapa Memilih Jeep Wukirsari?"                                |
|    - Kotak Hijau Kiri (Tentang Kami ->)  |  4 Kartu Fitur Kanan (Transparan, Ramah, dll)|
+-----------------------------------------------------------------------------------------+
| 6. GALERI FOTO & TESTIMONI :                                                            |
|    - Grid 5 Foto Momen Indah Panorama & Manuver Jeep                                    |
|    - Kartu Testimoni Pelanggan + 5 Bintang Emas Sunrise                                 |
+-----------------------------------------------------------------------------------------+
| 7. FOOTER HIJAU TUA : Brand, Deskripsi, Navigasi, Kontak (+62 812), dan Social Media    |
+-----------------------------------------------------------------------------------------+
```

---

## 5. Spesifikasi Gaya Komponen (Component Styling)

### 5.1 Tombol (Button Variants & Skala Ukuran)
Skala ukuran tombol resmi (diwujudkan via `.btn-lg`, `.btn-md`, `.btn-sm`, `.btn-icon` di `partials/design-tokens`):
- **`.btn-lg`**: tinggi `52px`, `font-size: 16px`, `font-weight: 600` (Hero / CTA besar).
- **`.btn-md`**: tinggi `44px`, `font-size: 14px`, `font-weight: 600` (Standar form, modal, dan mobile).
- **`.btn-sm`**: tinggi `36px` pada `>=640px` (naik ke `44px` di mobile), `font-size: 14px`, `font-weight: 600` (Aksi sekunder/filter desktop).
- **`.btn-icon`**: ukuran `40x40px`, `font-size: 14px`, `font-weight: 600` (Tombol ikon aksi tabel / `action-button`).
- **Radius tombol**: `pill` (`rounded-full`) untuk area publik; `12px` (`rounded-xl`) untuk area admin dan form.

* **Primary Button (Hijau Hutan)**:
  - Gaya: `bg-[#1E3F20] text-white font-medium rounded-full py-2.5 px-6 hover:bg-[#265029] transition-all flex items-center gap-2 shadow-sm`
  - Contoh: Tombol *"Booking Sekarang ->"* di Navbar, Hero, dan Kartu Paket.
* **Secondary Outline Button**:
  - Gaya: `border border-[#1E3F20] text-[#1E3F20] bg-transparent font-medium rounded-full py-2.5 px-6 hover:bg-[#E8EFE9] transition-all`
  - Contoh: Tombol *"Lihat Detail ->"*.
* **Hero Glass Button**:
  - Gaya: `border border-white/60 text-white bg-black/20 backdrop-blur-sm rounded-full py-2.5 px-6 hover:bg-white/20 transition-all`
  - Contoh: Tombol *"Jelajahi Paket"*.
* **White Pill Button (Di Dalam Kotak Hijau)**:
  - Gaya: `bg-white text-[#1E3F20] font-semibold rounded-full py-2.5 px-6 hover:bg-gray-100 shadow-md`
  - Contoh: Tombol *"Tentang Kami ->"*.

#### 5.1.1 Chip & Tab (`chip/tab`)
Komponen terpisah dari tombol aksi (`button`): mencakup elemen dengan `role="tab"`, `[aria-selected]`, filter chip, dan toggle segmen kecil (mis. `#btnChartBar`, `#btnChartLine`, `#btnMetricRevenue`, `#btnMetricBookings`).
- **Ukuran**: tinggi `32px–36px` (`min-h-10` di mobile bila berfungsi sebagai target sentuh mandiri), radius `pill` (`rounded-full`) untuk chip/tab filter atau `rounded-lg` untuk toggle segmen, font `12px–14px` dengan `font-semibold`.
- **Maksimal 2 gaya (Active & Inactive)**:
  - **Active**: `bg-wukirsari-primary text-white border-wukirsari-primary` (atau `bg-white text-emerald-800 shadow-2xs` di dalam segmen).
  - **Inactive**: `bg-white text-merapiText-secondary border border-wukirsari-border hover:bg-wukirsari-cream` (atau `text-merapiText-secondary` di dalam segmen).
- **Aturan Audit**: Dalam `audit:structure`, `chip/tab` dihitung terpisah dari varian tombol (maksimal 2 gaya) agar tidak membebani kuota 4 varian tombol.

### 5.2 Kartu Paket Wisata (Package Card)
* **Wadah Kartu**:
  - Background putih murni `bg-white`, sudut membulat `rounded-2xl`, border halus `border border-[#E2EAE3]`, bayangan lembut `shadow-sm hover:shadow-md transition-shadow`.
* **Badge Kategori**:
  - Badge *"Paling Populer"*: `bg-[#1E3F20] text-white text-xs px-3 py-1 rounded-full absolute top-3 left-3`.
* **Rasio Foto**: `aspect-[16/10]` dengan sudut atas membulat `rounded-t-2xl object-cover`.
* **Metadata Baris**:
  - Menggunakan ikon SVG jam (*clock*) & orang (*users*), font teks `text-xs text-[#526054]`.
* **Tombol Aksi Bawah**:
  - Split 2 kolom: `[Lihat Detail ->]` (outline) di kiri dan `[Booking Sekarang]` (solid green) di kanan.

### 5.3 Bilah Nilai Tambah (Value Highlight Bar)
* Bar horizontal berlatar `bg-[#F1F5F2]` dengan 4 item:
  - Wadah ikon: Squircle hijau muda `w-12 h-12 bg-[#E0EBE2] rounded-xl flex items-center justify-center text-[#1E3F20]`.
  - Teks judul: `text-sm font-bold text-[#19231A]`.
  - Teks subjudul: `text-xs text-[#526054]`.

### 5.4 Kartu Testimoni (Testimonial Card)
* Background putih `bg-white`, border `border-[#E2EAE3]`, padding `p-5 rounded-2xl`.
* Foto profil lingkaran `w-10 h-10 rounded-full`, nama bold, dan asal kota (contoh: *Andi Pratama - Yogyakarta*).
* Bintang penilaian: 5 bintang emas `#F59E0B`.

---

## 6. Adaptasi Responsif (Mobile-First Breakdown)

| Bagian | Tampilan Ponsel (< 768px) | Tampilan Desktop (>= 1024px) |
| :--- | :--- | :--- |
| **Navbar** | Hamburger drawer + Logo ringkas | Menu penuh horizontal + Search + CTA Booking |
| **Hero** | Banner vertikal dengan tinggi optimal, teks judul responsif `text-2xl` | Fullscreen banner sinematik dengan latar Gunung Merapi |
| **Fitur Bar** | Scroll horizontal 4 kartu atau grid 2x2 | 1 baris horizontal rapi 4 kolom |
| **Paket Wisata** | Carousel horizontal swipeable atau tumpukan vertikal | Grid 3 kolom rapi sejajar |
| **Seksi "Mengapa"** | Kotak hijau menumpuk di atas 4 kartu fitur | Grid 2 kolom seimbang (Kiri: Kotak Hijau, Kanan: 4 Kartu) |
| **Sticky Bottom Bar** | **Wajib Aktif**: Bar melayang di bawah layar HP berisi harga & tombol booking | Tersembunyi (bergantung pada tombol di dalam kartu) |

---

## 7. Aset Gambar & Ilustrasi

* **Hero Image**: Foto Jeep Willys / Toyota Land Cruiser FJ40 warna hijau tentara di jalur berbatu lereng Gunung Merapi dengan cahaya fajar (*sunrise golden hour*).
* **Watermark Ornamen**: Siluet daun tanaman herbal/pohon tropis lereng Merapi berwarna sage transparan (`opacity-10`) di latar belakang seksi *"Mengapa Memilih"*.
* **Format Gambar**: Wajib menggunakan format **WebP** dengan *responsive srcset* untuk efisiensi loading di jaringan seluler.

---

## 8. Standar Ikonografi (SVG Only — Dilarang Menggunakan Emoji)

Untuk menjaga estetika profesional, ketajaman tampilan pada layar Retina/HiDPI, dan konsistensi lintas peramban (*cross-browser consistency*):

1. **Larangan Keras Emoji**:
   - **Dilarang keras menggunakan karakter emoji** (seperti `🚙`, `🕒`, `📍`, `🛡️`, `⭐`, `💰`, dll.) sebagai pengganti ikon antarmuka (UI icons).
   - Emoji memiliki rendering berbeda di tiap sistem operasi (Windows, Android, iOS, macOS) dan rentan mengalami encoding glitch (`??`).
2. **Kewajiban Penggunaan SVG**:
   - Seluruh ikon wajib menggunakan **vektor SVG** (inline `<svg>` style Heroicons atau Lucide).
   - Penggunaan `stroke="currentColor"` dan `fill="none"` atau `fill="currentColor"` agar warna ikon dapat diatur dinamis dengan class Tailwind CSS (misal: `text-wukirsari-primary`, `text-sunrise-gold`, `text-merapiText-secondary`).
3. **Standar Ukuran Ikon**:
   - Ikon Mikro / Metadata: `w-3.5 h-3.5` atau `w-4 h-4` (durasi, kapasitas pax, pin lokasi).
   - Ikon Tombol & Navigasi: `w-4 h-4` atau `w-5 h-5` (panah CTA, search, kontak).
   - Ikon Fitur & Stat Card: `w-6 h-6` (di dalam squircle wadah `w-11 h-11` atau `w-12 h-12`).

---

## 9. Standar Presisi Antarmuka (Concentric Radius, Optical Centre, & Tabular Digits)

Untuk menjaga kualitas visual kelas produksi dan konsistensi di seluruh pengembangan berikutnya, seluruh komponen **WAJIB** mematuhi tiga standar presisi berikut:

### 9.1 Concentric Radius (Kelengkungan Konsentris)
Sudut membulat elemen di dalam wadah ber-padding harus mengikuti rumus konsentris:

$$R_{\text{inner}} = \max(0,\; R_{\text{outer}} - \text{padding})$$

* **Panduan Cepat Tailwind**:
  - `rounded-3xl` (24px) + `p-2` (8px) → elemen dalam `rounded-2xl` (16px).
  - `rounded-3xl` (24px) + `p-3` (12px) → elemen dalam `rounded-xl` (12px).
  - `rounded-3xl` (24px) + `p-4` (16px) → elemen dalam `rounded-lg` (8px).
  - `rounded-3xl` (24px) + `p-5` (20px) → elemen dalam `rounded` (4px).
  - `rounded-3xl` (24px) + `p-6` / `p-8` (24px / 32px) → elemen dalam `rounded-xl` (12px) atau `rounded-lg` (8px) **hanya** jika kartu luar dinaikkan ke `rounded-[32px]` / `rounded-[36px]`, atau gunakan `rounded-lg` (8px) / `rounded-md` (6px) / `rounded` (4px) bila jaraknya jauh dari sudut kartu. Untuk elemen yang menempel langsung di tepi padding (`p-2`, `p-3`, `p-4`), **dilarang** memberi radius dalam sama besar atau lebih besar dari `R_outer - padding`.
  - `rounded-2xl` (16px) + `p-1` (4px) → elemen dalam `rounded-xl` (12px).
  - `rounded-2xl` (16px) + `p-2` (8px) → elemen dalam `rounded-lg` (8px).
  - `rounded-2xl` (16px) + `p-3` (12px) → elemen dalam `rounded` (4px).
  - `rounded-2xl` (16px) + `p-4`+ (≥16px) → elemen dalam `rounded-lg` (8px) hanya untuk badge/input yang terpisah dari sudut, atau naikkan wadah luar menjadi `rounded-3xl` (24px) bila membungkus kartu `rounded-xl` / `rounded-2xl`.
  - **Pengecualian**: Elemen penuh lingkaran/pil (`rounded-full`) di dalam `rounded-full` tetap konsentris, dan gambar *flush* tanpa padding (`p-0` + `rounded-t-2xl` di dalam `rounded-2xl`) tetap konsentris.

### 9.2 Optical Centre (Keseimbangan Pusat Optis)
Pusat matematis sering kali terlihat meleset secara visual pada ikon asimetris atau karakter teks:
* **Tombol Ikon Arah (Chevron / Arrow / Play)**:
  - Tombol bulat/kotak (`flex items-center justify-center`) dengan chevron kiri wajib diberi `-translate-x-px` (atau `-translate-x-0.5`), dan chevron kanan diberi `translate-x-px` (atau `translate-x-0.5`).
  - Ikon *play* segitiga wajib diberi `translate-x-0.5`.
* **Wajib SVG, Hindari Karakter Teks Sebagai Ikon**:
  - **Dilarang** memakai `&times;`, `‹`, `›`, `✓`, `+`, `−`, `&rarr;` sebagai ikon tombol tutup, stepper, atau navigasi. Gunakan `<svg>` di dalam tombol dengan `inline-flex items-center justify-center`.
* **Ketahanan Flex**:
  - Semua `<svg>` di dalam tombol/navigasi wajib memakai `shrink-0` agar tidak terkompresi saat teks panjang.

### 9.3 Tabular Digits (`tabular-nums`)
Seluruh angka dinamis, nominal, metrik, dan waktu **WAJIB** menggunakan class Tailwind `tabular-nums` (`font-variant-numeric: tabular-nums`) agar lebar setiap digit seragam dan tidak menyebabkan pergeseran tata letak (*layout jitter*):
* **Wajib `tabular-nums`**:
  - Harga & nominal mata uang (`Rp ...`), persentase (`30%`, `100%`, `1,5%`), total tagihan, sisa bayar.
  - Jam *real-time* (`#adminLiveClock`), tanggal/durasi (`06.00 – 18.00 WIB`), nomor telepon, dan kode booking.
  - Angka KPI (`<x-stat-card />`), indikator slider (`01`–`05`), badge jumlah, rating (`4.9 / 5.0`), stepper jumlah pax/jeep, sel tanggal kalender, dan seluruh `<table>` data (`<x-admin.table />`).


