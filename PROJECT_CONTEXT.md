# PROJECT_CONTEXT.md — Jeep Wukirsari Adventure Tour

Dokumen ini merangkum arsitektur fungsional, tampilan, alur pengguna, dan catatan UI/UX aplikasi **Jeep Wukirsari Adventure Tour** berdasarkan kode sumber yang ada, untuk membantu reviewer desain eksternal memahami konteks setiap screenshot tanpa perlu membaca kode.

---

## 1. Ringkasan

**Jeep Wukirsari Adventure Tour** adalah aplikasi web pemesanan (e-booking) dan manajemen operasional wisata jeep offroad di lereng Gunung Merapi (Wukirsari, Cangkringan, Sleman, D.I. Yogyakarta). Target penggunanya adalah **wisatawan** yang ingin memesan paket tur secara mandiri serta **admin/petugas loket basecamp** Paguyuban Jeep Wukirsari. Aplikasi ini menyelesaikan masalah reservasi manual dengan menyediakan kalkulator kapasitas otomatis (maks. 4 penumpang/jeep, atau 5 jika ada anak-anak), penguncian kuota per sesi jadwal untuk mencegah *overbooking*, opsi pembayaran DP 30% maupun Lunas 100% (via Midtrans Core API dan tunai di loket), penerbitan e-tiket ber-QR Code, serta penugasan armada jeep dan pengemudi di basecamp.

---

## 2. Peran Pengguna

Berdasarkan `app/Models/User.php`, sistem autentikasi hanya memiliki dua nilai `role`, yaitu `'user'` dan `'admin'` (tidak ada akun login terpisah untuk kasir maupun driver):

| Peran | Akses & Kemampuan |
| :--- | :--- |
| **Tamu / Wisatawan (Guest)** | Melihat beranda, detail paket, ulasan, syarat & ketentuan, dan kebijakan privasi; membuat booking (`/booking`); melakukan pembayaran online atau memilih bayar tunai di basecamp; melihat e-tiket sukses; serta memindai/membuka halaman verifikasi QR publik (`/tiket/{code}`). |
| **Wisatawan Terdaftar (`role: user`)** | Semua kemampuan tamu, ditambah login/registrasi, mengelola profil & mengklaim riwayat booking guest (`/profile`), melacak tiket mandiri (`/cek-tiket`), serta menulis, mengedit, dan menghapus ulasan miliknya (`/ulasan`). |
| **Admin / Petugas Loket (`role: admin`)** | Menjalankan fungsi manajemen & kasir loket di `/admin/*`: memantau dashboard & omzet, mengelola booking (konfirmasi tunai, verifikasi/tolak pembayaran, pelunasan DP, reschedule, pembatalan), memindai QR e-tiket untuk check-in & pelunasan, menugaskan driver & armada jeep, mengelola armada & driver, CRUD paket wisata & jadwal sesi, mencatat pengeluaran operasional, melihat laporan penjualan & laba rugi (+ ekspor CSV), memoderasi ulasan, melihat log notifikasi, serta mengatur profil & konten beranda. |
| **Driver & Armada (Entitas Operasional)** | Tidak memiliki akun login. Data `Driver` dan `Jeep` dikelola oleh Admin melalui menu Monitoring Armada dan ditugaskan ke setiap booking. |

---

## 3. Stack & Lokasi File Desain

- **Framework & Bahasa**: **Laravel 12** (`laravel/framework: ^12.0`), **PHP `^8.2`**, arsitektur MVC dengan **Blade** template engine.
- **Database**: **MySQL** (XAMPP, nama database di `.env.example`: `web-ta`, di `TECHSTACK.md`: `db_jeep_wukirsari`).
- **Styling & UI Library**:
  - **Tailwind CSS** — di-load via **CDN (`https://cdn.tailwindcss.com`)** dengan konfigurasi tema inline di `resources/views/layouts/app.blade.php` dan `resources/views/layouts/admin.blade.php`.
  - **Vite (`^7.0.7`) + `@tailwindcss/vite` (`^4.0.0`)** tersedia di `package.json`, namun layout utama belum memanggil `@vite(...)`.
  - **Vanilla JavaScript** untuk interaktivitas halaman (kalkulator booking, polling status pembayaran, modal, filter, tab).
  - **Chart.js** (CDN) di `admin/dashboard.blade.php` dan `admin/reports.blade.php`.
  - **html5-qrcode (`2.3.8`)** (CDN) di `admin/scanner.blade.php`.
  - **Midtrans PHP SDK** (`midtrans/midtrans-php`) untuk pembayaran Core API (VA, QRIS, e-Wallet).
- **Lokasi File CSS & Dokumentasi Design System**:
  - CSS global aktif: `public/css/custom.css` (custom scrollbar, `.no-scrollbar`, `.scrollbar-thin`, `tabular-nums`).
  - CSS & konfigurasi Tailwind Vite (tidak dipakai langsung oleh layout CDN): `resources/css/app.css` dan `tailwind.config.js`.
  - Panduan Design System resmi: `DESIGN/STYLEGUIDE.md` *(catatan: tidak ada file bernama `DESIGN_SYSTEM.md` di root; perannya diisi oleh `DESIGN/STYLEGUIDE.md` dan `docs/COMPONENTS.md`)*.

---

## 4. Inventaris Halaman

Diurutkan dari halaman yang paling sering digunakan oleh wisatawan dan operasional harian:

| Route / URL | Nama Halaman | Peran | Fungsi Utama | Status |
| :--- | :--- | :--- | :--- | :--- |
| `/` | Beranda (`home.blade.php`) | Publik / Wisatawan | Hero slider, value bar, katalog 5 paket wisata, section tentang kami, galeri foto, ulasan wisatawan, dan footer kontak. | Sudah jadi |
| `/packages/{slug}` | Detail Paket (`packages/show.blade.php`) | Publik / Wisatawan | Rincian rute destinasi, harga per jeep, galeri foto, syarat trip, ulasan paket, dan CTA booking. | Sudah jadi |
| `/booking` | Form Pemesanan (`booking/create.blade.php`) | Publik / Wisatawan | Pilih paket, tanggal, sesi jam, jumlah peserta (auto-hitung jumlah jeep), data pemesan, dan mode bayar (Full / DP 30%). | Sudah jadi |
| `/booking/{code}/payment` | Pembayaran (`booking/payment.blade.php`) | Publik / Wisatawan | Stepper pembayaran, rincian tagihan, pilih metode Midtrans (VA/QRIS/e-Wallet) atau Bayar Tunai di Basecamp, dan polling status otomatis. | Sudah jadi |
| `/booking/{code}/success` | E-Tiket Sukses (`booking/success.blade.php`) | Publik / Wisatawan | Boarding pass e-tiket dengan QR Code, detail jadwal/armada, tombol cetak tiket, dan konfirmasi WhatsApp. | Sudah jadi |
| `/tiket/{code}` | Verifikasi Tiket QR (`ticket/show.blade.php`) | Publik (Admin auto-redirect) | Menampilkan status tiket saat QR dipindai customer; jika dibuka oleh Admin yang login, otomatis redirect ke `/admin/scan/{code}`. | Sudah jadi |
| `/login` | Login (`auth/login.blade.php`) | Tamu | Form login tunggal untuk Wisatawan dan Admin. | Sudah jadi |
| `/register` | Daftar Akun (`auth/register.blade.php`) | Tamu | Registrasi akun wisatawan baru (`role: user`) dan klaim otomatis booking guest di session. | Sudah jadi |
| `/profile` | Profil & Riwayat (`auth/profile.blade.php`) | Wisatawan (`user`) | Edit profil, klaim kode booking guest, melihat riwayat pemesanan, dan mengelola ulasan pribadi. | Sudah jadi |
| `/cek-tiket` | Cek Tiket Mandiri (`ticket/check.blade.php`) | Wisatawan (wajib login) | Pencarian status tiket berdasarkan kode booking, QR token, atau nomor HP. | Sudah jadi |
| `/ulasan` | Semua Ulasan (`reviews/index.blade.php`) | Publik (tulis wajib login) | Daftar ulasan wisatawan dengan filter & form tambah/edit/hapus ulasan. | Sudah jadi |
| `/syarat-ketentuan`, `/kebijakan-privasi` | Legal (`legal/terms.blade.php`, `legal/privacy.blade.php`) | Publik | Halaman informasi syarat ketentuan layanan dan kebijakan privasi. | Sudah jadi |
| `/admin` | Dashboard & Omzet (`admin/dashboard.blade.php`) | Admin | KPI omzet, monitoring armada, statistik booking harian, distribusi pembayaran, grafik Chart.js, dan aksi cepat loket. | Sudah jadi |
| `/admin/bookings` | Manajemen Booking (`admin/bookings.blade.php`) | Admin | Tabel & filter booking, konfirmasi pembayaran tunai/verifikasi, pelunasan DP, penugasan driver & jeep, reschedule, pembatalan, dan detail modal. | Sudah jadi |
| `/admin/scanner` | QR Scanner E-Tiket (`admin/scanner.blade.php`) | Admin | Pemindaian QR via kamera/input manual untuk lookup tiket dan pelunasan cepat di loket basecamp. | Sudah jadi |
| `/admin/scan/{code}` | Verifikasi Tiket Loket (`admin/ticket_scan.blade.php`) | Admin | Halaman hasil scan QR untuk verifikasi & tombol pelunasan sisa tagihan DP di loket. | Sudah jadi |
| `/admin/armada` | Monitoring Armada (`admin/armada.blade.php`) | Admin | Ringkasan unit jeep (Ready/On Trip/Maintenance), tambah/hapus/ubah status jeep, serta kelola status aktif/hapus driver. | Sudah jadi |
| `/admin/paket` | Kelola Paket Wisata (`admin/packages.blade.php`) | Admin | CRUD 5 paket wisata, harga per jeep, rute destinasi, upload/kelola foto, dan toggle aktif/nonaktif. | Sudah jadi |
| `/admin/jadwal` | Kelola Jadwal Sesi (`admin/schedules.blade.php`) | Admin | CRUD slot jam operasional, kuota `max_jeeps`, dan toggle buka/tutup sesi. | Sudah jadi |
| `/admin/pengeluaran` | Pengeluaran Operasional (`admin/expenses.blade.php`) | Admin | Pencatatan, filter, edit, dan hapus biaya operasional (BBM, armada, basecamp). | Sudah jadi |
| `/admin/laporan` | Laporan & Laba Rugi (`admin/reports.blade.php`) | Admin | Tab laporan penjualan & laba rugi, filter periode, grafik Chart.js, cetak print, dan ekspor CSV. | Sudah jadi |
| `/admin/ulasan` | Manajemen Ulasan (`admin/reviews.blade.php`) | Admin | Statistik rating, filter, moderasi/hapus ulasan wisatawan. | Sudah jadi |
| `/admin/notifikasi` | Notifikasi & Aktivitas (`admin/notifications.blade.php`) | Admin | Log aktivitas sistem real-time (pembayaran, pembatalan, alokasi) dan tandai sudah dibaca. | Sudah jadi |
| `/admin/pengaturan` | Pengaturan Sistem (`admin/settings.blade.php`) | Admin | Tab Profil & Keamanan Admin, Identitas Usaha, Tampilan Beranda (hero/galeri), dan Operasional Trip. | Sudah jadi |
| `/packages`, `/paket-wisata` (`packages/index.blade.php`) | Katalog Paket (Legacy/Bypassed) | — | Route di `routes/web.php` melakukan `Route::redirect` ke `/#paket`, sehingga view `packages/index.blade.php` tidak pernah dirender. | Tidak terpakai (redirect) |
| `booking.blade.php`, `welcome.blade.php` | Sisa Template Awal | — | File sisa (27 byte dan default Laravel welcome) tanpa route aktif. | Tidak terpakai |

---

## 5. Alur Utama (User Flow)

1. **Alur Booking Wisatawan**:
   1. Wisatawan memilih paket dari Beranda (`/`) atau Detail Paket (`/packages/{slug}`), lalu masuk ke `/booking`.
   2. Mengisi tanggal trip, memilih sesi jam (Sunrise Trip wajib sesi `04:30 WIB`; paket lain memakai sesi reguler `08:00`, `10:30`, `13:30`), dan memasukkan jumlah peserta.
   3. Sistem menghitung jumlah jeep minimal (`ceil(pax / 4)`, atau 1 jeep jika 5 orang dengan minimal 1 anak-anak), mengecek ketersediaan kuota slot di database (`lockForUpdate`), dan mengunci `arrival_type` ke `self_drive` (datang ke basecamp).
   4. Wisatawan memilih mode bayar (`FULL` 100% atau `DP` 30%), mengisi nama, nomor WhatsApp, dan email, lalu submit. Sistem membuat kode booking `WKR-XXXXXX` dengan batas waktu bayar (`lock_expires_at`).

2. **Alur Pembayaran**:
   1. Di `/booking/{code}/payment`, wisatawan memilih metode **Midtrans** (`bri_va`, `bca_va`, `bni_va`, `mandiri_echannel`, `qris`, `gopay`, `shopeepay`, `dana`) atau **Tunai di Basecamp**.
   2. Untuk Midtrans, frontend memanggil `POST /booking/{code}/charge`, menampilkan kode VA/QRIS, dan melakukan polling ke `/booking/{code}/status` hingga `SETTLED` (atau via webhook `POST /webhook/midtrans`), lalu redirect ke `/booking/{code}/success`.
   3. Untuk Tunai di Basecamp (`POST /booking/{code}/confirm-cash`), sistem membuat payment `CASH` berstatus `PENDING` yang harus dikonfirmasi oleh Admin di loket.
   4. Jika booking `PENDING` melewati `lock_expires_at`, status otomatis menjadi `CANCELLED` dan payment menjadi `EXPIRED`.

3. **Alur Penugasan Armada & Driver**:
   1. Saat booking lunas/DP atau saat Admin menekan aksi pelunasan (`settleDp` / `scanQrSettle`), `BookingAssignmentService::autoAssign` dapat mengalokasikan driver & jeep secara otomatis.
   2. Admin juga dapat menugaskan atau mengganti driver/jeep secara manual melalui modal di `/admin/bookings` (`POST /admin/bookings/{id}/assign`). Jika pilihan diisi `random`/kosong, sistem memilih driver aktif dengan jumlah penugasan paling sedikit dan jeep berstatus `READY`. Jika `trip_date` adalah hari ini, status jeep berubah menjadi `ON_TRIP`.

4. **Alur Check-in & Pelunasan QR di Loket**:
   1. Wisatawan menunjukkan QR Code dari halaman `/booking/{code}/success` di basecamp.
   2. Admin memindai QR lewat `/admin/scanner` atau membuka `/tiket/{code}` (otomatis redirect ke `/admin/scan/{code}`), melihat status tagihan, dan menekan tombol pelunasan sisa DP (dicatat sebagai `CASH_BASECAMP` berstatus `SETTLED`, status booking menjadi `FULL_PAID`).

5. **Alur Pembatalan & Reschedule**:
   1. Wisatawan tidak memiliki tombol batal mandiri; pembatalan dan ubah jadwal dilakukan oleh **Admin** di `/admin/bookings`.
   2. Saat Admin membatalkan (`POST /admin/bookings/{id}/cancel`), `booking_status` berubah menjadi `CANCELLED`, penugasan di `BookingAssignment` dihapus agar armada/driver bebas kembali, dan `ActivityLog` mencatat pembatalan.
   3. Untuk ubah jadwal (`POST /admin/bookings/{id}/reschedule`), Admin memilih tanggal/sesi baru setelah sistem mengecek kuota slot tujuan.

---

## 6. Komponen UI yang Dipakai Ulang

| Komponen | Lokasi File | Fungsi & Penggunaan |
| :--- | :--- | :--- |
| **Layout Publik (Navbar + Footer + Mobile CTA)** | `resources/views/layouts/app.blade.php` | Kerangka seluruh halaman wisatawan: sticky navbar responsif, menu profil/auth, footer gelap `#142B16`, dan toast. |
| **Layout Admin** | `resources/views/layouts/admin.blade.php` | Kerangka 12 halaman admin: memuat Tailwind CDN, `custom.css`, sidebar, area konten utama, confirm modal, dan toast. |
| **Sidebar Admin & Topbar Mobile** | `resources/views/admin/partials/sidebar.blade.php` | Navigasi vertikal gelap (`from-[#143B1E] to-[#07180B]`), drawer mobile, badge jumlah notifikasi, profil admin, dan tombol logout. |
| **Modal Konfirmasi Global** | `resources/views/admin/partials/confirm-modal.blade.php` | Dialog konfirmasi seragam untuk aksi destruktif/penting (hapus, batal, logout). |
| **Header Halaman Admin** | `resources/views/components/admin/header.blade.php` | Banner judul, subjudul, badge, dan slot tombol aksi di kanan atas (dipakai di 11 dari 12 halaman admin). |
| **Filter Card** | `resources/views/components/admin/filter-card.blade.php` & `resources/views/components/card-filter.blade.php` | Kartu form pencarian & filter dengan opsi *live search* dan tombol reset (dipakai di admin & halaman `/ulasan`). |
| **Tabel Admin** | `resources/views/components/admin/table.blade.php` | Wrapper tabel standar admin *(tersedia di folder komponen, namun belum dipakai oleh view mana pun)*. |
| **Stat Card (KPI)** | `resources/views/components/stat-card.blade.php` | Kartu metrik angka (`tabular-nums`), unit, subteks, dan ikon squircle (dipakai di Armada, Paket, Jadwal, Pengeluaran, Ulasan). |
| **Badge Status** | `resources/views/components/badge.blade.php` | Pill badge berwarna semantik untuk status booking (`FULL_PAID`, `DP_PAID`, `PENDING`, `WAITING_CONFIRMATION`, `COMPLETED`, `CANCELLED`) dan armada (`READY`, `ON_TRIP`, `MAINTENANCE`, `ACTIVE`, `INACTIVE`). |
| **Tombol Aksi Tabel** | `resources/views/components/action-button.blade.php` | Tombol ikon tonal lembut untuk aksi tabel (`view`, `edit`, `delete`, `cancel`, `print`, `settle`, `assign`, `cash`, `toggle`, dll.). |
| **Ikon SVG** | `resources/views/components/icon.blade.php` | Kumpulan ikon SVG inline terpusat (`pencil`, `eye`, `trash`, `plus`, `check`, `x-mark`, `printer`, `search`, `whatsapp`, `star`, dll.). |
| **Toast, Alert, & Empty State** | `resources/views/components/toast.blade.php`, `alert.blade.php`, `empty-state.blade.php` | Notifikasi pop-up melayang, banner alert inline, dan tampilan data kosong. |

---

## 7. Ringkasan Design System

Diambil dari `DESIGN/STYLEGUIDE.md`, `tailwind.config.js`, `layouts/app.blade.php`, dan `layouts/admin.blade.php`:

- **Palet Warna**:
  - **Publik (`DESIGN/STYLEGUIDE.md` & `layouts/app.blade.php`)**:
    - Primary Brand: `#1E3F20` (Deep Forest Green), Hover: `#265029`, Dark/Footer: `#142B16`.
    - Background Utama: `#F7F7F2` (Warm Cream Canvas), Surface Kartu: `#FFFFFF`, Sage Tint/Pill: `#E8EFE9`, Border: `#E2EAE3`.
    - Teks: Primary `#19231A`, Secondary `#526054` (di `layouts/app.blade.php` diubah ke `#374151`), Muted `#7E8E81` (di `layouts/app.blade.php` `#6B7280`).
    - Aksen: `DESIGN/STYLEGUIDE.md` menetapkan Sunrise Gold `#F59E0B` untuk bintang/fajar, namun `layouts/app.blade.php` mendefinisikan `sunrise.gold: '#E8EFE9'` dan `sunrise.amber: '#1E3F20'`.
  - **Admin (`layouts/admin.blade.php`)**:
    - Primary `#143B1E`, Dark `#0D2714`, Accent `#1E5E30`, Light `#EAF3EC`, Border `#D7E5D9`, Background Canvas `#F4F6F8` (Slate muda).
- **Tipografi**:
  - Menurut `DESIGN/STYLEGUIDE.md`: `Plus Jakarta Sans` (body/UI), `Outfit` (display/heading), `Playfair Display` & `Caveat` (aksen).
  - Implementasi aktual di `layouts/app.blade.php` & `layouts/admin.blade.php`: **`Inter`** (body/UI) dan **`Poppins`** (display/heading), ditambah `Playfair Display` & `Caveat` di area publik.
- **Skala Spacing & Radius**:
  - Spacing standar Tailwind (`p-4`–`p-8`, `gap-3`–`gap-6`).
  - Radius kartu utama: `rounded-2xl` (16px) atau `rounded-3xl` (24px); tombol CTA publik & badge: `rounded-full` (pill); tombol & input admin: `rounded-xl` (12px). `DESIGN/STYLEGUIDE.md` juga mewajibkan *Concentric Radius* ($R_{\text{inner}} = \max(0, R_{\text{outer}} - \text{padding})$) dan `tabular-nums` untuk semua angka dinamis.
- **Gaya Komponen Utama**: Kartu putih bersih dengan border halus (`border-slate-200/80` di admin, `border-[#E2EAE3]` di publik), bayangan ringan (`shadow-xs` / `shadow-sm`), dan ikonografi wajib SVG (tanpa emoji di UI).

---

## 8. Masalah UI/UX yang Terlihat dari Kode

1. **Ketidaksinkronan Design Token antara Spec & Implementasi**:
   - `DESIGN/STYLEGUIDE.md` & `tailwind.config.js` mendefinisikan font `Plus Jakarta Sans` + `Outfit` serta `sunrise.gold: #F59E0B`. Namun `layouts/app.blade.php` dan `layouts/admin.blade.php` memakai Tailwind CDN dengan font `Inter` + `Poppins`, bahkan `layouts/app.blade.php` menimpa `sunrise.gold` menjadi `#E8EFE9` (hijau sage).
   - Warna brand dan kanvas antara area publik (`#1E3F20` + `#F7F7F2`) dan admin (`#143B1E` + `#F4F6F8`) berbeda.
2. **Duplikasi Render Modal Konfirmasi di Semua Halaman Admin**:
   - `@include('admin.partials.confirm-modal')` dipanggil di `layouts/admin.blade.php` (baris 51) **dan** di `admin/partials/sidebar.blade.php` (baris 226), sehingga elemen modal konfirmasi dengan ID yang sama dirender dua kali di DOM setiap halaman admin.
3. **Inkonsistensi Header & Tabel di Panel Admin**:
   - `admin/dashboard.blade.php` adalah satu-satunya halaman admin yang tidak memakai komponen `<x-admin.header>`, melainkan banner custom `bg-[#E8EFEA]`, sehingga tinggi dan gaya header berbeda dari 11 halaman admin lainnya.
   - `components/admin/table.blade.php` sudah dibuat sebagai standar tabel, tetapi **tidak dipakai** di `admin/bookings.blade.php` maupun halaman admin lain (semua menulis markup `<table>` manual).
4. **Inkonsistensi Visual di Halaman Publik Sekunder**:
   - `legal/terms.blade.php` (dan halaman sekunder lain) memakai palet `bg-slate-50` + `text-emerald-700` + entitas teks `&larr;` alih-alih token `wukirsari-cream` / `wukirsari-primary` dan ikon SVG sesuai `DESIGN/STYLEGUIDE.md`.
   - Navbar `layouts/app.blade.php` berubah drastis dari gelap transparan (`bg-[#0c2314]/95`) di Beranda menjadi putih (`bg-white/95`) di halaman lain, serta link "Ulasan" di navbar mengarah ke anchor `/#ulasan` padahal ada halaman khusus `/ulasan`.
5. **View Monolitik Berukuran Sangat Besar**:
   - Beberapa file view sangat padat dan mencampur HTML, CSS, serta JS inline dalam satu file (`home.blade.php` ~90 KB, `admin/dashboard.blade.php` ~90 KB, `admin/bookings.blade.php` ~87 KB, `admin/reports.blade.php` ~78 KB, `admin/settings.blade.php` ~74 KB), sehingga halaman seperti **`admin/bookings.blade.php`**, **`admin/dashboard.blade.php`**, dan **`admin/settings.blade.php`** paling rentan tidak konsisten secara spacing, modal, dan responsivitas.

---

## 9. Cara Menjalankan Aplikasi & Akun Demo

### Langkah Menjalankan Lokal (XAMPP)
1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel, lalu buat database MySQL sesuai konfigurasi `.env` (`DB_DATABASE`).
2. Masuk ke direktori proyek dan jalankan migrasi + seeder:
   ```bash
   cd C:\xampp\htdocs\WebWukirsari
   php artisan migrate:fresh --seed
   ```
3. Jalankan server Laravel:
   ```bash
   php artisan serve
   ```
4. Akses aplikasi di browser melalui `http://127.0.0.1:8000` (atau via Apache XAMPP di `http://localhost/WebWukirsari/public/`).

### Akun Demo (dari `database/seeders/DatabaseSeeder.php`)
| Peran | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin Paguyuban / Loket** | `admin@wukirsari.com` | `admin123` | Login di `/login`, otomatis diarahkan ke `/admin`. |
| **Wisatawan (User)** | `user@gmail.com` | `user123` | Akun demo wisatawan (`Budi Santoso (Wisatawan)`). |

---

## 10. Rekomendasi Urutan Halaman untuk Direview

1. **Beranda (`/`) & Detail Paket (`/packages/short-trip`)** — Menjadi wajah utama produk dan patokan penerapan `DESIGN/STYLEGUIDE.md` (warna cream/forest, tipografi, kartu paket, dan responsivitas mobile).
2. **Alur Transaksi Wisatawan: `/booking` → `/booking/{code}/payment` → `/booking/{code}/success`** — Alur inti penghasil pendapatan; paling krusial untuk mengecek kejelasan stepper, kalkulator jeep, tampilan metode pembayaran, dan keterbacaan e-tiket QR Code.
3. **Pelacakan & Verifikasi Tiket: `/tiket/{code}` & `/cek-tiket`** — Memastikan konsistensi desain e-tiket publik saat QR dipindai wisatawan di lapangan.
4. **Dashboard Admin (`/admin`) & Manajemen Booking (`/admin/bookings`)** — Dua halaman admin yang paling padat informasi dan paling sering dipakai petugas loket; penting untuk mengevaluasi perbedaan header dashboard vs halaman admin lain serta kepadatan tabel/modal di Manajemen Booking.
5. **QR Scanner (`/admin/scanner`) & Pengaturan (`/admin/pengaturan`)** — Merepresentasikan alat kerja lapangan (kamera scanner + check-in) dan halaman dengan tab terbanyak.
6. **Halaman Sekunder (`auth/login`, `auth/profile`, `reviews/index`, `legal/terms`)** — Untuk mengecek konsistensi komponen form, filter, dan penyimpangan palet warna dibanding halaman utama.
