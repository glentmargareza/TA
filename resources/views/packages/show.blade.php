@extends('layouts.app')

@section('title', 'Paket ' . $package->name . ' | Jeep Wukirsari Adventure Tour')

@section('content')
<div class="bg-wukirsari-cream min-h-screen pt-8 pb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        
        <!-- Tombol Kembali -->
        <div>
            <a href="{{ route('home') }}#paket" class="btn-sm inline-flex items-center gap-2 px-5 rounded-full bg-white border border-wukirsari-border text-merapiText-primary hover:text-wukirsari-primary hover:border-wukirsari-primary shadow-xs hover:shadow-md transition-all group">
                <x-icon name="arrow-left" class="w-4 h-4 text-wukirsari-primary group-hover:-translate-x-1 transition-transform shrink-0" />
                <span>Kembali ke Beranda</span>
            </a>
        </div>

        @if(auth()->check() && auth()->user()->role === 'admin')
        <!-- Admin Bar Pemberitahuan & Tombol Aksi Cepat -->
        <div class="p-4 px-5 rounded-3xl bg-wukirsari-sage/70 border border-wukirsari-border shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3.5">
            <div class="text-xs sm:text-sm text-merapiText-primary font-medium">
                <span class="font-bold text-wukirsari-primary">Akses Admin:</span> Anda dapat mengubah <strong>Foto Utama (Hero)</strong> dan <strong>4 Foto Galeri Destinasi</strong> untuk paket ini.
            </div>
            <button type="button" onclick="openPackagePhotosModal()" class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-wukirsari-primary hover:bg-wukirsari-hover text-white font-bold text-xs shadow-xs hover:shadow-md transition-all cursor-pointer">
                <x-icon name="photo" class="w-4 h-4 shrink-0" />
                <span>Kelola Foto Paket</span>
            </button>
        </div>
        @endif

        <!-- Layout 2 Kolom Desktop (>=1024px): Konten Kiri + Kartu Ringkasan Sticky Kanan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- KOLOM KIRI: Galeri, Judul, Fasilitas, Itinerary -->
            <div class="lg:col-span-8 space-y-8 min-w-0">

                <!-- Hero Image & Thumbnail Gallery -->
                <div>
                    <div class="relative aspect-[16/9] sm:aspect-[21/10] rounded-2xl overflow-hidden bg-wukirsari-dark shadow-md">
                        <img id="main-hero-image" src="{{ $package->cover_image }}" width="1200" height="600" fetchpriority="high" alt="{{ $package->name }}" class="w-full h-full object-cover transition-opacity duration-300">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>

                        @if($package->category_badge)
                        <span class="absolute top-4 left-4 px-4 py-1.5 rounded-full bg-wukirsari-primary text-white text-xs font-bold shadow-lg">
                            {{ $package->category_badge }}
                        </span>
                        @endif

                        @if(auth()->check() && auth()->user()->role === 'admin')
                        <div class="absolute top-4 right-4 z-20">
                            <button type="button" onclick="openPackagePhotosModal('cover')" class="min-h-[44px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-wukirsari-cream text-merapiText-primary font-bold text-xs shadow-lg border border-wukirsari-border transition-all hover:scale-105 cursor-pointer">
                                <x-icon name="photo" class="w-4 h-4 text-wukirsari-primary shrink-0" />
                                <span>Ubah Foto Paket</span>
                                <span class="px-1.5 py-0.5 rounded-lg bg-wukirsari-sage text-wukirsari-primary text-xs font-extrabold uppercase">Admin</span>
                            </button>
                        </div>
                        @endif
                    </div>

                    @php
                        $gallery = $package->effective_gallery;
                    @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-4 mt-3 sm:mt-4">
                        @foreach($gallery as $index => $imgUrl)
                        <div class="relative group">
                            <button type="button" data-src="{{ $imgUrl }}" aria-label="Lihat foto {{ $index + 1 }}" onclick="selectGalleryImage(this)" class="gallery-thumb w-full min-h-[44px] relative aspect-[16/10] rounded-xl overflow-hidden border-2 transition-all block cursor-pointer {{ $index === 0 ? 'border-wukirsari-primary ring-2 ring-wukirsari-primary/30' : 'border-transparent opacity-75 hover:opacity-100 hover:border-wukirsari-border' }}">
                                <img src="{{ $imgUrl }}" width="240" height="150" loading="lazy" alt="Galeri {{ $package->name }} {{ $index + 1 }}" class="w-full h-full object-cover">
                            </button>
                            @if(auth()->check() && auth()->user()->role === 'admin')
                            <button type="button" onclick="openPackagePhotosModal('gallery_{{ $index }}')" title="Ganti Foto Galeri {{ $index + 1 }}" aria-label="Ganti foto galeri {{ $index + 1 }}" class="btn-icon absolute top-1.5 right-1.5 z-10 rounded-lg bg-white/95 hover:bg-white text-wukirsari-primary shadow-md inline-flex items-center justify-center opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 transition-opacity border border-wukirsari-border cursor-pointer">
                                <x-icon name="pencil" class="w-3.5 h-3.5 shrink-0" />
                            </button>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Judul Paket, Metadata & Deskripsi (langsung di atas latar cream) -->
                <div class="space-y-3 pb-6 border-b border-wukirsari-border">
                    <h1 class="text-[28px] sm:text-4xl font-extrabold text-merapiText-primary font-display">
                        {{ $package->name }}
                    </h1>

                    @php
                        $metaItems = [
                            ['icon' => 'clock', 'label' => $package->effective_duration_text],
                            ['icon' => 'users', 'label' => 'Max 4 orang'],
                        ];
                    @endphp
                    <div class="flex flex-wrap items-center gap-3 text-xs sm:text-sm text-merapiText-secondary tabular-nums">
                        @foreach($metaItems as $mItem)
                            <div class="flex items-center gap-1.5">
                                <x-icon :name="$mItem['icon']" class="w-4 h-4 text-wukirsari-primary shrink-0" />
                                <span class="font-semibold text-merapiText-primary">{{ $mItem['label'] }}</span>
                            </div>
                            @if(!$loop->last)
                            <span class="text-wukirsari-border" aria-hidden="true">•</span>
                            @endif
                        @endforeach
                    </div>

                    @if($package->description)
                    <p class="text-sm sm:text-base text-merapiText-secondary leading-relaxed pt-1">
                        {{ $package->description }}
                    </p>
                    @endif
                </div>

                <!-- CARD: FASILITAS YANG DIDAPAT -->
                <div class="p-6 sm:p-8 rounded-3xl bg-white border border-wukirsari-border shadow-xs space-y-4">
                    <div class="flex items-center gap-2 text-wukirsari-primary">
                        <svg class="w-5 h-5 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display">
                            Fasilitas yang Didapat
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-xs sm:text-sm text-merapiText-primary">
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Jeep 4x4 Prima</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Musholla Nyaman</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Driver Profesional</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Toilet Bersih</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">BBM (Bahan Bakar Minyak)</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Parkir Luas Basecamp</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Tiket Masuk</span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="font-medium">Ruang Tunggu Basecamp Santai</span>
                        </div>
                    </div>
                </div>

                <!-- TABS INTERAKTIF: ITINERARY | KETENTUAN -->
                <div class="pt-2">
                    
                    <!-- Tab Headers -->
                    <div role="tablist" aria-label="Detail paket" data-scroll="tabs" class="flex items-center gap-2 border-b border-wukirsari-border pb-3 overflow-x-auto no-scrollbar whitespace-nowrap" id="tab-nav">
                        <button type="button" role="tab" id="pkg-tab-itinerary" aria-selected="true" tabindex="0" onclick="switchTab('itinerary', this)" class="tab-btn min-h-[44px] sm:min-h-[38px] px-5 rounded-xl text-xs sm:text-sm font-semibold bg-wukirsari-primary text-white transition-all shadow-xs tabular-nums">
                            Itinerary ({{ count($package->routes_array) }} Destinasi)
                        </button>
                        <button type="button" role="tab" id="pkg-tab-ketentuan" aria-selected="false" tabindex="-1" onclick="switchTab('ketentuan', this)" class="tab-btn min-h-[44px] sm:min-h-[38px] px-5 rounded-xl text-xs sm:text-sm font-semibold text-merapiText-secondary hover:text-wukirsari-primary hover:bg-wukirsari-sage/50 transition-all">
                            Ketentuan
                        </button>
                    </div>

                    <!-- Tab Contents -->
                    <div class="pt-6">
                        
                        <!-- TAB: ITINERARY / SELURUH RUTE DESTINASI -->
                        <div id="tab-content-itinerary" class="tab-pane space-y-6">
                            <div class="relative pl-8 space-y-6 before:absolute before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-wukirsari-border">
                                @foreach($package->routes_array as $idx => $routeItem)
                                <div class="relative">
                                    <div class="absolute -left-8 top-0.5 w-6 h-6 rounded-full bg-wukirsari-primary text-white text-xs font-bold flex items-center justify-center ring-4 ring-wukirsari-cream shadow-xs tabular-nums">
                                        {{ $idx + 1 }}
                                    </div>
                                    <div class="space-y-1">
                                        <h3 class="text-base font-semibold text-merapiText-primary font-display">
                                            {{ $routeItem }}
                                        </h3>
                                        <p class="text-sm text-merapiText-secondary leading-relaxed">
                                            @if(str_contains(strtolower($routeItem), 'manuver air'))
                                            Atraksi basah-basahan memacu adrenalin dengan manuver melintasi aliran air yang seru.
                                            @elseif(str_contains(strtolower($routeItem), 'kampung hilang'))
                                            Saksi bisu pemukiman warga lereng Merapi yang tertimbun material erupsi vulkanik.
                                            @elseif(str_contains(strtolower($routeItem), 'kali gendol'))
                                            Menyusuri bantaran aliran sungai lahar dingin dengan bebatuan besar dan pasir Merapi.
                                            @elseif(str_contains(strtolower($routeItem), 'lorong oksigen'))
                                            Kawasan kanopi pohon hijau nan asri dengan udara pegunungan yang sangat segar dan sejuk.
                                            @elseif(str_contains(strtolower($routeItem), 'sokario'))
                                            Landmark gerbang batuan vulkanik legendaris lereng Merapi yang sangat estetik untuk berfoto.
                                            @elseif(str_contains(strtolower($routeItem), 'bunker'))
                                            Spot bunker perlindungan bersejarah Kaliadem dengan panorama megah puncak Gunung Merapi.
                                            @elseif(str_contains(strtolower($routeItem), 'volcano'))
                                            Taman edukasi dan panorama terbuka batuan vulkanik lahar dingin lereng Merapi.
                                            @elseif(str_contains(strtolower($routeItem), 'selo maruto'))
                                            Spot batu bertumpuk eksotis dengan pemandangan lembah hijau yang memanjakan mata.
                                            @else
                                            Eksplorasi keindahan panorama alam lereng Gunung Merapi dengan spot foto menawan.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- TAB 3: KETENTUAN -->
                        <div id="tab-content-ketentuan" class="tab-pane hidden space-y-4">
                            <ul class="list-disc pl-5 space-y-3.5 text-sm leading-relaxed text-merapiText-secondary marker:text-wukirsari-primary">
                                <li>
                                    <strong class="font-semibold text-merapiText-primary">Kapasitas Penumpang</strong>: 1 armada Jeep maksimal diisi oleh 4 orang penumpang demi kenyamanan dan keselamatan perjalanan.
                                </li>
                                <li>
                                    <strong class="font-semibold text-merapiText-primary">Waktu Kedatangan</strong>: Harap tiba di Basecamp Jeep Wukirsari minimal 15–30 menit sebelum jadwal sesi trip dimulai untuk verifikasi e-tiket.
                                </li>
                                <li>
                                    <strong class="font-semibold text-merapiText-primary">Pakaian & Perlengkapan</strong>: Disarankan mengenakan pakaian nyaman, alas kaki outdoor, kacamata, dan membawa baju ganti jika mengikuti sesi Manuver Air.
                                </li>
                                <li>
                                    <strong class="font-semibold text-merapiText-primary">Pembayaran & Reschedule</strong>: Pembayaran dapat dilakukan secara Uang Muka (DP 30%) atau Lunas 100%. Reschedule dapat dikoordinasikan minimal H-1 sebelum keberangkatan.
                                </li>
                                <li>
                                    <strong class="font-semibold text-merapiText-primary">Kondisi Cuaca</strong>: Perjalanan tetap aman dipandu driver berpengalaman; rute dapat disesuaikan demi keselamatan jika terjadi cuaca ekstrem.
                                </li>
                            </ul>
                        </div>

                    </div>
                </div>

                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-wukirsari-primary to-wukirsari-dark text-white p-6 sm:p-8 shadow-md">
                    <div class="relative z-10 space-y-1 text-center sm:text-left">
                        <span class="text-xs font-accent italic text-wukirsari-sage">Petualangan Lereng Merapi</span>
                        <p class="text-xl sm:text-2xl font-extrabold font-accent italic text-white">
                            "Jelajahi keindahan alam bersama kami, Jeep Wukirsari!"
                        </p>
                        <p class="text-xs sm:text-sm text-white/85">
                            Dapatkan garansi pelayanan ramah, driver andal, dan armada 4x4 terbaik di lereng Merapi.
                        </p>
                    </div>
                </div>

            </div>

            <!-- KOLOM KANAN: Kartu Ringkasan Sticky (Desktop >=1024px) -->
            <aside class="hidden lg:block lg:col-span-4 lg:sticky lg:top-24">
                <div class="bg-white rounded-3xl border border-wukirsari-border p-6 shadow-sm space-y-5">
                    @if($package->category_badge)
                    <span class="inline-block px-3 py-1 rounded-full bg-wukirsari-sage text-wukirsari-primary text-xs font-bold">
                        {{ $package->category_badge }}
                    </span>
                    @endif

                    <div class="space-y-1">
                        <h2 class="text-xl font-extrabold text-merapiText-primary font-display">
                            {{ $package->name }}
                        </h2>
                        <div class="flex items-baseline gap-1.5 pt-1 tabular-nums">
                            <span class="text-3xl font-extrabold text-merapiText-primary font-display">
                                {{ $package->formatted_price }}
                            </span>
                            <span class="text-sm font-medium text-merapiText-secondary">/ jeep</span>
                        </div>
                    </div>

                    <div class="py-4 border-y border-wukirsari-border space-y-2.5 text-sm text-merapiText-secondary tabular-nums">
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <x-icon name="clock" class="w-4 h-4 text-wukirsari-primary shrink-0" />
                                <span>Durasi Trip</span>
                            </span>
                            <span class="font-semibold text-merapiText-primary">{{ $package->effective_duration_text }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <x-icon name="users" class="w-4 h-4 text-wukirsari-primary shrink-0" />
                                <span>Kapasitas</span>
                            </span>
                            <span class="font-semibold text-merapiText-primary">Max 4 orang</span>
                        </div>
                    </div>

                    <a href="{{ route('booking.create', ['package' => $package->slug]) }}" class="btn-lg w-full inline-flex items-center justify-center gap-2 px-6 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-md shadow-wukirsari-primary/20 transition-all active:scale-95">
                        <span>Booking Sekarang</span>
                        <x-icon name="arrow-right" class="w-4 h-4 shrink-0" />
                    </a>
                </div>
            </aside>

        </div>

        <!-- SECTION ULASAN WISATAWAN UNTUK PAKET INI -->
        <div class="pt-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-merapiText-primary font-display">
                        Apa Kata Orang Lain Tentang {{ $package->name }}?
                    </h2>
                    <p class="text-xs sm:text-sm text-merapiText-secondary mt-1">
                        Pengalaman dan penilaian langsung dari wisatawan lain yang telah mencoba rute ini.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('reviews.index', ['package' => $package->slug]) }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-wukirsari-border hover:border-wukirsari-primary text-merapiText-primary hover:text-wukirsari-primary text-xs font-semibold shadow-xs transition-all">
                        <span>Lihat Semua Ulasan</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                    </a>
                    @guest
                    <a href="{{ route('login', ['redirect' => url()->current() . '#tulis-ulasan']) }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-wukirsari-sage text-wukirsari-primary hover:bg-wukirsari-primary hover:text-white text-xs font-bold transition-all">
                        <span>Masuk untuk Review</span>
                    </a>
                    @endguest
                </div>
            </div>

            <!-- Kartu List Review Wisatawan Lain -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($reviews as $rev)
                <div class="bg-white p-6 rounded-3xl border border-wukirsari-border shadow-xs hover:shadow-md transition-all flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2 border-b border-wukirsari-border/70 pb-3">
                            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                                <div class="w-10 h-10 rounded-lg bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-sm shrink-0 font-display">
                                    {{ strtoupper(substr($rev->user->name ?? 'W', 0, 1)) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-merapiText-primary font-display truncate" title="{{ $rev->user->name ?? 'Wisatawan' }}">
                                        {{ $rev->user->name ?? 'Wisatawan' }}
                                    </h3>
                                    <span class="text-xs text-merapiText-muted truncate block">
                                        {{ $rev->city ?: 'Wisatawan' }}
                                    </span>
                                </div>
                            </div>

                            @if(Auth::check() && (Auth::id() === $rev->user_id || Auth::user()->isAdmin()))
                            <div class="flex items-center gap-1 shrink-0">
                                <x-action-button 
                                    type="edit" 
                                    onclick="handleEditReviewClick(this)"
                                    data-id="{{ $rev->id }}"
                                    data-rating="{{ $rev->rating }}"
                                    data-city="{{ $rev->city }}"
                                    data-comment="{{ $rev->comment }}"
                                    title="Edit Ulasan" />

                                <form action="{{ route('reviews.destroy', $rev->id) }}" method="POST"
                                      data-confirm-title="Hapus Ulasan"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus ulasan ini?"
                                      data-confirm-type="danger"
                                      data-confirm-text="Ya, Hapus"
                                      data-confirm-cancel="Batal"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <x-action-button type="delete" as="submit" title="Hapus Ulasan" />
                                </form>
                            </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-1 text-amber-700" aria-label="Rating {{ $rev->rating }} dari 5 bintang">
                            @for($i = 1; $i <= 5; $i++)
                                @if($i <= $rev->rating)
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @else
                                <svg class="w-4 h-4 fill-slate-500" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endif
                            @endfor
                            <span class="text-xs font-bold text-merapiText-secondary ml-1 tabular-nums">{{ $rev->rating }}.0</span>
                        </div>

                        <p class="text-xs sm:text-sm text-merapiText-secondary italic leading-relaxed">
                            "{{ $rev->comment }}"
                        </p>
                    </div>

                    <div class="pt-2 border-t border-wukirsari-border/70 text-xs text-merapiText-muted flex items-center justify-between">
                        <span>{{ $rev->created_at->diffForHumans() }}</span>
                    </div>
                </div>
                @empty
                <div class="col-span-full bg-white p-8 rounded-3xl border border-wukirsari-border text-center space-y-3">
                    <div class="w-12 h-12 rounded-lg bg-wukirsari-cream text-wukirsari-primary flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-merapiText-primary font-display">Belum ada review khusus paket ini</h3>
                    <p class="text-xs text-merapiText-secondary max-w-md mx-auto">
                        Anda dapat melihat ratusan review wisatawan lainnya di halaman ulasan umum, atau jadilah yang pertama memberikan ulasan untuk paket ini!
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('reviews.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-wukirsari-primary text-white text-xs font-bold hover:bg-wukirsari-hover transition-all">
                            <span>Lihat Semua Review Wisatawan Lainnya</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                        </a>
                    </div>
                </div>
                @endforelse
            </div>

            <!-- Form Tulis Ulasan Jika Sedang Login -->
            @auth
            @php
                $myExistingReview = $reviews->firstWhere('user_id', Auth::id());
            @endphp
            <div id="tulis-ulasan" class="bg-white p-6 sm:p-8 rounded-3xl border border-wukirsari-border shadow-xs mt-6 space-y-4">
                <div class="flex items-center justify-between border-b border-wukirsari-border pb-3">
                    <h3 class="text-sm sm:text-base font-bold text-merapiText-primary font-display flex items-center gap-2">
                        <svg class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>{{ $myExistingReview ? 'Perbarui Ulasan Anda untuk ' . $package->name : 'Tulis Ulasan Anda untuk ' . $package->name }}</span>
                    </h3>
                    <span class="text-xs text-merapiText-muted">Sebagai: <strong class="text-wukirsari-primary">{{ Auth::user()->name }}</strong></span>
                </div>

                @if($myExistingReview)
                <div class="bg-emerald-50/80 border border-emerald-200/90 rounded-lg p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-900 tabular-nums">
                            <x-icon name="star" class="w-4 h-4 text-amber-700 shrink-0" />
                            <span>Anda telah memberi nilai: {{ $myExistingReview->rating }}.0 / 5.0</span>
                        </span>
                        <p class="text-xs text-merapiText-secondary italic line-clamp-1">"{{ $myExistingReview->comment }}"</p>
                    </div>
                    <button type="button" 
                        onclick="handleEditReviewClick(this)"
                        data-id="{{ $myExistingReview->id }}"
                        data-rating="{{ $myExistingReview->rating }}"
                        data-city="{{ $myExistingReview->city }}"
                        data-comment="{{ $myExistingReview->comment }}"
                        class="min-h-[44px] sm:min-h-0 inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-2xs shrink-0 cursor-pointer">
                        Edit Ulasan Ini
                    </button>
                </div>
                @endif

                <form action="{{ route('reviews.store') }}" method="POST" class="space-y-4" onsubmit="handlePkgReviewSubmit(event)">
                    @csrf
                    <input type="hidden" name="package_id" value="{{ $package->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Rating Bintang Interaktif -->
                        <div>
                            <label class="block text-xs font-semibold text-merapiText-primary mb-1.5">Penilaian (Bintang 1 - 5) *</label>
                            <input type="hidden" name="rating" id="pkgRatingInput" value="{{ old('rating', $myExistingReview ? $myExistingReview->rating : 5) }}">
                            
                            <div class="flex items-center gap-2">
                                <div class="flex items-center gap-0.5" id="pkgStarContainer">
                                    @for($s = 1; $s <= 5; $s++)
                                    <button type="button" onclick="setPkgRating({{ $s }})" data-star="{{ $s }}" aria-label="Beri {{ $s }} bintang" class="pkg-star-btn min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-amber-700 hover:text-amber-800 transition-colors cursor-pointer">
                                        <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </button>
                                    @endfor
                                </div>
                                <span id="pkgRatingLabel" class="text-xs font-bold text-wukirsari-primary ml-1">5 Bintang (Sangat Puas)</span>
                            </div>
                            @error('rating')
                            <p class="text-xs text-rose-700 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="pkgCityInput" class="block text-xs font-semibold text-merapiText-primary mb-1">Kota Asal (Opsional)</label>
                            <input type="text" id="pkgCityInput" name="city" value="{{ old('city', $myExistingReview ? $myExistingReview->city : '') }}" maxlength="100" placeholder="Contoh: Jakarta / Solo / Bandung" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                            @error('city')
                            <p class="text-xs text-rose-700 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="pkgCommentTextarea" class="block text-xs font-semibold text-merapiText-primary">Cerita Pengalaman Anda *</label>
                            <span id="pkgCharCounter" class="text-xs text-merapiText-muted font-display tabular-nums tracking-wide">0 / 1000</span>
                        </div>
                        <textarea name="comment" id="pkgCommentTextarea" rows="3" required minlength="3" maxlength="1000" oninput="updatePkgCharCount(this)" placeholder="Bagikan bagaimana rute, driver, dan pengalaman seru Anda pada paket ini..." class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border text-xs focus:border-wukirsari-primary">{{ old('comment', $myExistingReview ? $myExistingReview->comment : '') }}</textarea>
                        @error('comment')
                        <p class="text-xs text-rose-700 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" id="btnPkgReviewSubmit" class="min-h-[44px] px-6 py-2.5 rounded-full bg-wukirsari-primary text-white text-xs font-bold hover:bg-wukirsari-hover transition-all shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                        <span>{{ $myExistingReview ? 'Perbarui Ulasan Paket Ini' : 'Kirim Ulasan Paket Ini' }}</span>
                    </button>
                </form>

                <script>
                    const pkgRatingLabels = {
                        1: '1 Bintang (Kecewa)',
                        2: '2 Bintang (Kurang)',
                        3: '3 Bintang (Cukup)',
                        4: '4 Bintang (Puas)',
                        5: '5 Bintang (Sangat Puas)'
                    };

                    function setPkgRating(val) {
                        val = parseInt(val) || 5;
                        const input = document.getElementById('pkgRatingInput');
                        const label = document.getElementById('pkgRatingLabel');
                        if (input) input.value = val;
                        if (label) label.textContent = pkgRatingLabels[val] || (val + ' Bintang');

                        const container = document.getElementById('pkgStarContainer');
                        if (container) {
                            container.querySelectorAll('.pkg-star-btn').forEach(btn => {
                                const starVal = parseInt(btn.getAttribute('data-star')) || 1;
                                if (starVal <= val) {
                                    btn.classList.remove('text-slate-500');
                                    btn.classList.add('text-amber-700');
                                } else {
                                    btn.classList.remove('text-amber-700');
                                    btn.classList.add('text-slate-500');
                                }
                            });
                        }
                    }

                    function updatePkgCharCount(textarea) {
                        const counter = document.getElementById('pkgCharCounter');
                        if (!counter || !textarea) return;
                        const len = textarea.value.length;
                        counter.textContent = len + ' / 1000';
                        if (len > 950) {
                            counter.classList.add('text-rose-700', 'font-bold');
                        } else {
                            counter.classList.remove('text-rose-700', 'font-bold');
                        }
                    }

                    function handlePkgReviewSubmit(e) {
                        const btn = document.getElementById('btnPkgReviewSubmit');
                        if (btn) {
                            btn.disabled = true;
                            btn.classList.add('opacity-75', 'cursor-not-allowed');
                            btn.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Mengirimkan...';
                        }
                    }

                    document.addEventListener('DOMContentLoaded', function() {
                        const curRating = document.getElementById('pkgRatingInput')?.value || 5;
                        setPkgRating(curRating);
                        const textarea = document.getElementById('pkgCommentTextarea');
                        if (textarea) updatePkgCharCount(textarea);
                    });
                </script>
            </div>
            @endauth
        </div>

        <!-- REKOMENDASI PAKET LAINNYA -->
        @if(isset($otherPackages) && $otherPackages->count() > 0)
        <div class="pt-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-merapiText-primary font-display">Paket Wisata Lainnya</h2>
                </div>
                <a href="{{ route('home') }}#paket" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-wukirsari-primary hover:text-wukirsari-hover transition-colors">
                    <span>Lihat Paket Lainnya di Beranda</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($otherPackages as $other)
                <div class="bg-white rounded-3xl overflow-hidden border border-wukirsari-border shadow-xs hover:shadow-lg transition-all p-5 flex flex-col justify-between space-y-4">
                    <div class="space-y-2">
                        <div class="relative aspect-[16/10] rounded-2xl overflow-hidden bg-wukirsari-sage">
                            <img src="{{ $other->cover_image }}" width="480" height="300" loading="lazy" alt="{{ $other->name }}" class="w-full h-full object-cover">
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-wukirsari-primary text-white text-xs font-bold tabular-nums">
                                {{ $other->destinations_count }} Destinasi
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-merapiText-primary font-display mt-2">
                            {{ $other->name }}
                        </h3>
                        <div class="flex items-center gap-3 text-xs text-merapiText-secondary tabular-nums">
                            <span>{{ $other->effective_duration_text }}</span>
                            <span aria-hidden="true">•</span>
                            <span>Max 4 orang</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-wukirsari-border flex items-center justify-between">
                        <div class="flex items-baseline gap-1 tabular-nums">
                            <span class="text-base font-bold text-merapiText-primary font-display">{{ $other->formatted_price }}</span>
                            <span class="text-xs font-medium text-merapiText-secondary">/ jeep</span>
                        </div>
                        <a href="{{ route('packages.show', $other->slug) }}" class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-border hover:border-wukirsari-primary text-merapiText-primary hover:text-wukirsari-primary transition-all">
                            Detail
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</div>

<!-- STICKY BOTTOM BAR MOBILE (<1024px) -->
<div class="fixed bottom-0 inset-x-0 z-40 lg:hidden bg-white border-t border-wukirsari-border px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(0,0,0,0.08)]">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
        <div class="min-w-0 tabular-nums">
            <span class="block text-xs font-medium text-merapiText-secondary truncate">{{ $package->name }}</span>
            <div class="flex items-baseline gap-1">
                <span class="text-lg font-extrabold text-merapiText-primary font-display">{{ $package->formatted_price }}</span>
                <span class="text-xs font-medium text-merapiText-secondary">/ jeep</span>
            </div>
        </div>
        <a href="{{ route('booking.create', ['package' => $package->slug]) }}" class="btn-md shrink-0 inline-flex items-center justify-center gap-1.5 px-5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-md transition-all active:scale-95">
            <span>Booking Sekarang</span>
            <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
        </a>
    </div>
</div>

@if(auth()->check() && auth()->user()->role === 'admin')
<!-- Modal Kelola & Ubah Foto Paket (Admin) -->
<div id="modalEditPackagePhotos" role="dialog" aria-modal="true" aria-labelledby="editPkgPhotosTitle" onclick="if(event.target === this) closePackagePhotosModal()" class="fixed inset-0 z-50 bg-slate-950/75 hidden flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div id="modalEditPackagePhotosCard" data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl max-w-4xl w-full border border-wukirsari-border overflow-hidden transform transition-all duration-200 scale-95 opacity-0 flex flex-col">
        
        <div class="px-4 py-3.5 sm:px-6 sm:py-4 bg-wukirsari-cream/80 border-b border-wukirsari-border text-merapiText-primary flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-emerald-100 border border-emerald-200 flex items-center justify-center text-emerald-800 shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 id="editPkgPhotosTitle" class="text-sm sm:text-lg font-bold font-display leading-tight text-merapiText-primary truncate">Kelola Foto Paket: {{ $package->name }}</h2>
                        <span class="px-2 py-0.5 rounded-full bg-wukirsari-sage text-wukirsari-primary border border-wukirsari-border text-xs font-extrabold uppercase tracking-wider shrink-0">Admin</span>
                    </div>
                    <p class="text-xs text-merapiText-secondary mt-0.5 truncate">Ubah foto cover utama dan 4 foto thumbnail galeri paket wisata ini.</p>
                </div>
            </div>
            <button type="button" onclick="closePackagePhotosModal()" class="btn-icon rounded-xl hover:bg-wukirsari-sage text-merapiText-muted hover:text-merapiText-primary flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Tutup Modal" aria-label="Tutup Modal">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>

        <!-- Segmented Tab Header -->
        <div class="px-4 sm:px-6 pt-3 bg-wukirsari-sage/90 border-b border-wukirsari-border flex items-center gap-2 shrink-0 overflow-x-auto no-scrollbar">
            <button type="button" onclick="switchPhotoModalTab('cover')" id="tabBtnCover" class="min-h-11 sm:min-h-0 px-4 py-2.5 rounded-t-2xl font-bold text-xs sm:text-sm border-b-2 border-emerald-700 text-emerald-900 bg-white shadow-2xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>1. Foto Utama (Cover)</span>
            </button>
            <button type="button" onclick="switchPhotoModalTab('gallery')" id="tabBtnGallery" class="min-h-11 sm:min-h-0 px-4 py-2.5 rounded-t-2xl font-bold text-xs sm:text-sm border-b-2 border-transparent text-merapiText-secondary hover:text-merapiText-primary hover:bg-white/60 transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <svg class="w-4 h-4 text-merapiText-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                <span>2. Galeri Wisata (4 Foto)</span>
            </button>
        </div>

        <!-- Form Content -->
        <form id="formEditPackagePhotos" action="{{ route('admin.packages.updatePhotos', $package->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
            @csrf

            <div data-modal-body class="overflow-y-auto flex-1 min-h-0 p-4 sm:p-6 space-y-6">

            <!-- TAB 1: FOTO UTAMA (COVER) -->
            <div id="photoTabCover" class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-wukirsari-border">
                    <div>
                        <h4 class="text-sm font-extrabold text-merapiText-primary">Foto Utama (Hero Cover)</h4>
                        <p class="text-xs text-merapiText-secondary">Foto ini tampil sebagai gambar paling besar di halaman detail dan kartu paket beranda.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-xl border border-rose-200 transition-colors w-fit">
                        <input type="checkbox" name="reset_cover" value="1" id="reset_cover_cb" onchange="toggleResetCover(this)" class="rounded text-rose-700 focus:ring-rose-500">
                        <span>Kembalikan Foto Bawaan</span>
                    </label>
                </div>

                <div class="relative aspect-[16/9] sm:aspect-[21/9] rounded-2xl overflow-hidden bg-slate-900 border-2 border-wukirsari-border shadow-inner group">
                    <img id="coverModalPreview" src="{{ $package->cover_image }}" width="800" height="450" alt="Preview Cover" class="w-full h-full object-cover">
                    <div class="absolute bottom-3 left-3 bg-black/80 text-white text-xs font-semibold px-3 py-1 rounded-lg flex items-center">
                        <span id="coverPreviewLabel">Preview Foto Aktif</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-wukirsari-cream border border-wukirsari-border space-y-2">
                        <label for="cover_file_input" class="block text-xs font-bold text-merapiText-primary">
                            1. Upload File dari Perangkat (PC / HP)
                        </label>
                        <input type="file" id="cover_file_input" name="cover_image_file" accept="image/png, image/jpeg, image/jpg, image/webp" class="w-full text-xs text-merapiText-secondary file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 file:cursor-pointer cursor-pointer" onchange="previewCoverFile(this)">
                        <p class="text-xs text-merapiText-secondary">Format yang didukung: JPG, JPEG, PNG, WEBP (Maksimal 5 MB)</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-wukirsari-cream border border-wukirsari-border space-y-2">
                        <label for="cover_url_input" class="block text-xs font-bold text-merapiText-primary">
                            2. Atau Tautkan URL Gambar Online
                        </label>
                        <input type="url" id="cover_url_input" name="cover_image_url" placeholder="https://example.com/foto-paket.jpg" class="w-full px-3.5 py-2 text-xs rounded-xl border border-wukirsari-border focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white" oninput="previewCoverUrl(this.value)">
                        <p class="text-xs text-merapiText-secondary">Gunakan jika gambar tersimpan di CDN atau hosting eksternal</p>
                    </div>
                </div>
            </div>

            <!-- TAB 2: 4 FOTO GALERI -->
            <div id="photoTabGallery" class="space-y-4 hidden">
                <div class="pb-2 border-b border-wukirsari-border">
                    <h4 class="text-sm font-extrabold text-merapiText-primary">4 Foto Galeri Destinasi</h4>
                    <p class="text-xs text-merapiText-secondary">Foto-foto ini muncul pada 4 kolom thumbnail di bawah foto utama. Pengunjung dapat mengkliknya untuk melihat di foto utama.</p>
                </div>

                @php
                    $effectiveGallery = $package->effective_gallery;
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @for($i = 0; $i < 4; $i++)
                    @php
                        $curThumb = $effectiveGallery[$i] ?? asset('img/7.webp');
                    @endphp
                    <div id="gallery_card_{{ $i }}" class="p-4 rounded-2xl bg-wukirsari-cream border border-wukirsari-border space-y-3 transition-all duration-300">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-100 text-emerald-950 text-xs font-extrabold">
                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Galeri {{ $i + 1 }}</span>
                            </span>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 px-2.5 py-1 rounded-lg border border-rose-200 transition-colors">
                                <input type="checkbox" name="reset_gallery[{{ $i }}]" value="1" id="reset_gallery_cb_{{ $i }}" onchange="toggleResetGallery({{ $i }}, this)" class="rounded text-rose-700 focus:ring-rose-500">
                                <span>Reset Default</span>
                            </label>
                        </div>

                        <div class="relative aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 border border-wukirsari-border shadow-inner">
                            <img id="gallery_preview_{{ $i }}" src="{{ $curThumb }}" width="400" height="250" alt="Galeri {{ $i + 1 }}" class="w-full h-full object-cover">
                            <span id="gallery_label_{{ $i }}" class="absolute bottom-2 left-2 bg-black/80 text-white text-xs font-medium px-2 py-0.5 rounded-lg">
                                Foto Saat Ini
                            </span>
                        </div>

                        <div class="space-y-2 pt-1">
                            <div>
                                <label for="gallery_file_{{ $i }}" class="block text-xs font-bold text-merapiText-primary mb-1">Upload File Baru:</label>
                                <input type="file" id="gallery_file_{{ $i }}" name="gallery_files[{{ $i }}]" accept="image/png, image/jpeg, image/jpg, image/webp" class="w-full text-xs text-merapiText-secondary file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 file:cursor-pointer cursor-pointer" onchange="previewGalleryFile({{ $i }}, this)">
                            </div>
                            <div>
                                <label for="gallery_url_{{ $i }}" class="block text-xs font-bold text-merapiText-primary mb-1">Atau Link URL Gambar:</label>
                                <input type="url" id="gallery_url_{{ $i }}" name="gallery_urls[{{ $i }}]" placeholder="https://..." class="w-full px-3 py-1.5 text-xs rounded-xl border border-wukirsari-border focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white" oninput="previewGalleryUrl({{ $i }}, this.value)">
                            </div>
                        </div>
                    </div>
                    @endfor
                </div>
            </div>

            </div>

            <!-- Modal Footer -->
            <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-wukirsari-border bg-wukirsari-cream/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-between gap-2.5 shrink-0">
                <button type="button" onclick="closePackagePhotosModal()" class="min-h-11 inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary font-semibold text-xs sm:text-sm transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btnSubmitPhotos" class="min-h-11 inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span id="btnSubmitPhotosText">Simpan Perubahan Foto</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- JAVASCRIPT UNTUK INTERAKTIVITAS GALERI FOTO DAN TAB KONTEN -->
<script>
    @if(auth()->check() && auth()->user()->role === 'admin')
    const defaultCoverUrl = @json(asset(\App\Models\Package::getDefaultCoverForSlug($package->slug)));
    const defaultGalleryUrls = @json(array_map(fn($p) => asset($p), \App\Models\Package::getDefaultGalleryForSlug($package->slug)));
    const currentCoverUrl = @json($package->cover_image);
    const currentGalleryUrls = @json($package->effective_gallery);

    function openPackagePhotosModal(targetTab) {
        const modal = document.getElementById('modalEditPackagePhotos');
        const card = document.getElementById('modalEditPackagePhotosCard');
        if (!modal || !card) return;

        modal.classList.remove('hidden');

        requestAnimationFrame(() => {
            card.classList.remove('scale-95', 'opacity-0');
            card.classList.add('scale-100', 'opacity-100');
        });

        if (targetTab && targetTab.startsWith('gallery')) {
            switchPhotoModalTab('gallery');
            const parts = targetTab.split('_');
            if (parts.length > 1) {
                const idx = parseInt(parts[1]);
                setTimeout(() => {
                    const targetCard = document.getElementById('gallery_card_' + idx);
                    if (targetCard) {
                        targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        targetCard.classList.add('ring-4', 'ring-emerald-400');
                        setTimeout(() => targetCard.classList.remove('ring-4', 'ring-emerald-400'), 1500);
                    }
                }, 150);
            }
        } else {
            switchPhotoModalTab('cover');
        }
    }

    function closePackagePhotosModal() {
        const modal = document.getElementById('modalEditPackagePhotos');
        const card = document.getElementById('modalEditPackagePhotosCard');
        if (!modal || !card) return;

        card.classList.remove('scale-100', 'opacity-100');
        card.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 150);
    }

    function switchPhotoModalTab(tab) {
        const tabCover = document.getElementById('photoTabCover');
        const tabGallery = document.getElementById('photoTabGallery');
        const btnCover = document.getElementById('tabBtnCover');
        const btnGallery = document.getElementById('tabBtnGallery');

        if (!tabCover || !tabGallery) return;

        if (tab === 'cover') {
            tabCover.classList.remove('hidden');
            tabGallery.classList.add('hidden');

            btnCover.classList.add('border-emerald-700', 'text-emerald-900', 'bg-white', 'shadow-2xs');
            btnCover.classList.remove('border-transparent', 'text-merapiText-secondary');

            btnGallery.classList.remove('border-emerald-700', 'text-emerald-900', 'bg-white', 'shadow-2xs');
            btnGallery.classList.add('border-transparent', 'text-merapiText-secondary');
        } else {
            tabCover.classList.add('hidden');
            tabGallery.classList.remove('hidden');

            btnGallery.classList.add('border-emerald-700', 'text-emerald-900', 'bg-white', 'shadow-2xs');
            btnGallery.classList.remove('border-transparent', 'text-merapiText-secondary');

            btnCover.classList.remove('border-emerald-700', 'text-emerald-900', 'bg-white', 'shadow-2xs');
            btnCover.classList.add('border-transparent', 'text-merapiText-secondary');
        }
    }

    function previewCoverFile(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('coverModalPreview');
                const lbl = document.getElementById('coverPreviewLabel');
                if (img) img.src = e.target.result;
                if (lbl) lbl.textContent = 'File Dipilih: ' + input.files[0].name;
                const resetCb = document.getElementById('reset_cover_cb');
                if (resetCb) resetCb.checked = false;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewCoverUrl(url) {
        const fileInput = document.getElementById('cover_file_input');
        if (fileInput && fileInput.files && fileInput.files.length > 0) return;

        const img = document.getElementById('coverModalPreview');
        const lbl = document.getElementById('coverPreviewLabel');
        const resetCb = document.getElementById('reset_cover_cb');

        if (url && url.trim().length > 5) {
            if (img) img.src = url.trim();
            if (lbl) lbl.textContent = 'Preview URL Online';
            if (resetCb) resetCb.checked = false;
        } else {
            if (img) img.src = currentCoverUrl;
            if (lbl) lbl.textContent = 'Preview Foto Aktif';
        }
    }

    function toggleResetCover(cb) {
        const img = document.getElementById('coverModalPreview');
        const lbl = document.getElementById('coverPreviewLabel');
        const fileInput = document.getElementById('cover_file_input');
        const urlInput = document.getElementById('cover_url_input');

        if (cb.checked) {
            if (img) img.src = defaultCoverUrl;
            if (lbl) lbl.textContent = 'Akan di-reset ke Default';
            if (fileInput) fileInput.value = '';
            if (urlInput) urlInput.value = '';
        } else {
            if (img) img.src = currentCoverUrl;
            if (lbl) lbl.textContent = 'Preview Foto Aktif';
        }
    }

    function previewGalleryFile(idx, input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('gallery_preview_' + idx);
                const lbl = document.getElementById('gallery_label_' + idx);
                if (img) img.src = e.target.result;
                if (lbl) lbl.textContent = 'File: ' + input.files[0].name;
                const resetCb = document.getElementById('reset_gallery_cb_' + idx);
                if (resetCb) resetCb.checked = false;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewGalleryUrl(idx, url) {
        const fileInput = document.getElementById('gallery_file_' + idx);
        if (fileInput && fileInput.files && fileInput.files.length > 0) return;

        const img = document.getElementById('gallery_preview_' + idx);
        const lbl = document.getElementById('gallery_label_' + idx);
        const resetCb = document.getElementById('reset_gallery_cb_' + idx);

        if (url && url.trim().length > 5) {
            if (img) img.src = url.trim();
            if (lbl) lbl.textContent = 'URL Online';
            if (resetCb) resetCb.checked = false;
        } else {
            if (img) img.src = currentGalleryUrls[idx] || defaultGalleryUrls[idx];
            if (lbl) lbl.textContent = 'Foto Saat Ini';
        }
    }

    function toggleResetGallery(idx, cb) {
        const img = document.getElementById('gallery_preview_' + idx);
        const lbl = document.getElementById('gallery_label_' + idx);
        const fileInput = document.getElementById('gallery_file_' + idx);
        const urlInput = document.getElementById('gallery_url_' + idx);

        if (cb.checked) {
            if (img) img.src = defaultGalleryUrls[idx];
            if (lbl) lbl.textContent = 'Akan di-reset Default';
            if (fileInput) fileInput.value = '';
            if (urlInput) urlInput.value = '';
        } else {
            if (img) img.src = currentGalleryUrls[idx] || defaultGalleryUrls[idx];
            if (lbl) lbl.textContent = 'Foto Saat Ini';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('modalEditPackagePhotos');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closePackagePhotosModal();
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePackagePhotosModal();
            }
        });

        const form = document.getElementById('formEditPackagePhotos');
        if (form) {
            form.addEventListener('submit', function() {
                const btn = document.getElementById('btnSubmitPhotos');
                const txt = document.getElementById('btnSubmitPhotosText');
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-75', 'cursor-not-allowed');
                }
                if (txt) {
                    txt.textContent = 'Menyimpan Foto...';
                }
            });
        }
    });
    @endif
    function selectGalleryImage(src, buttonEl) {
        if (src instanceof HTMLElement) {
            buttonEl = src;
            src = buttonEl.getAttribute('data-src');
        }

        const heroImg = document.getElementById('main-hero-image');
        if (heroImg) {
            heroImg.style.opacity = '0.4';
            setTimeout(() => {
                heroImg.src = src;
                heroImg.style.opacity = '1';
            }, 150);
        }

        const thumbs = document.querySelectorAll('.gallery-thumb');
        thumbs.forEach(t => {
            t.classList.remove('border-wukirsari-primary', 'ring-2', 'ring-wukirsari-primary/30');
            t.classList.add('border-transparent', 'opacity-75');
        });

        buttonEl.classList.remove('border-transparent', 'opacity-75');
        buttonEl.classList.add('border-wukirsari-primary', 'ring-2', 'ring-wukirsari-primary/30');
    }

    function switchTab(tabName, buttonEl) {
        const tabButtons = document.querySelectorAll('.tab-btn');
        tabButtons.forEach(btn => {
            btn.classList.remove('bg-wukirsari-primary', 'text-white', 'shadow-xs');
            btn.classList.add('text-merapiText-secondary');
            btn.setAttribute('aria-selected', 'false');
            btn.setAttribute('tabindex', '-1');
        });

        const activeBtn = buttonEl || document.getElementById('pkg-tab-' + tabName);
        if (activeBtn) {
            activeBtn.classList.remove('text-merapiText-secondary');
            activeBtn.classList.add('bg-wukirsari-primary', 'text-white', 'shadow-xs');
            activeBtn.setAttribute('aria-selected', 'true');
            activeBtn.setAttribute('tabindex', '0');
        }

        const panes = document.querySelectorAll('.tab-pane');
        panes.forEach(p => p.classList.add('hidden'));

        const targetPane = document.getElementById('tab-content-' + tabName);
        if (targetPane) {
            targetPane.classList.remove('hidden');
        }

        if (window.history.replaceState && (tabName === 'itinerary' || tabName === 'ketentuan') && window.location.hash !== '#' + tabName) {
            window.history.replaceState(null, null, '#' + tabName);
        }
    }

    function syncPkgTabFromHash() {
        const hash = window.location.hash.replace('#', '');
        if (hash === 'itinerary' || hash === 'ketentuan') {
            switchTab(hash);
        }
    }
    document.addEventListener('DOMContentLoaded', syncPkgTabFromHash);
    window.addEventListener('hashchange', syncPkgTabFromHash);
</script>
@endsection
