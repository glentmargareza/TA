@extends('layouts.app')

@section('title', 'Jeep Wukirsari Adventure Tour | Wisata Offroad Lereng Merapi')

@section('content')

    <!-- 1. HERO SECTION (mobile: isi penuh layar pertama bersama marquee; tagline tetap Caveat, 1 baris konteks jujur) -->
    <section id="heroSection" class="relative min-h-[calc(100svh-148px)] sm:min-h-[580px] lg:min-h-[680px] lg:max-h-[780px] flex items-stretch overflow-hidden bg-wukirsari-dark">
        <!-- Hero Slider Background Images -->
        <div id="heroSliderContainer" class="absolute inset-0 z-0 overflow-hidden">
            @php
                $bg0 = $homeSettings['hero_background'] ?? null;
                $src0 = !empty($bg0) ? (str_starts_with($bg0, 'http') ? $bg0 : asset($bg0)) : asset('img/beranda.webp');

                $bg1 = $homeSettings['hero_slide_1'] ?? null;
                $src1 = !empty($bg1) ? (str_starts_with($bg1, 'http') ? $bg1 : asset($bg1)) : asset('img/sunrise_trip.webp');

                $bg2 = $homeSettings['hero_slide_2'] ?? null;
                $src2 = !empty($bg2) ? (str_starts_with($bg2, 'http') ? $bg2 : asset($bg2)) : asset('img/long_trip.webp');

                $bg3 = $homeSettings['hero_slide_3'] ?? null;
                $src3 = !empty($bg3) ? (str_starts_with($bg3, 'http') ? $bg3 : asset($bg3)) : asset('img/medium_trip_a.webp');

                $bg4 = $homeSettings['hero_slide_4'] ?? null;
                $src4 = !empty($bg4) ? (str_starts_with($bg4, 'http') ? $bg4 : asset($bg4)) : asset('img/manuver_air.webp');

                $heroLocations = [
                    $homeSettings['hero_location_0'] ?? 'Susur Kali Gendol',
                    $homeSettings['hero_location_1'] ?? 'Spot Sunrise',
                    $homeSettings['hero_location_2'] ?? 'Jalur Offroad',
                    $homeSettings['hero_location_3'] ?? 'Museum Kampung Hilang',
                    $homeSettings['hero_location_4'] ?? 'Manuver Air',
                ];
            @endphp
            <img id="heroSlide-0" src="{{ $src0 }}" width="1600" height="900" fetchpriority="high" alt="Jeep Merapi Adventure - Basecamp" class="hero-slide is-active absolute inset-0 w-full h-full object-cover object-center">
            <img id="heroSlide-1" src="{{ $src1 }}" width="1600" height="900" loading="lazy" alt="Sunrise Trip Merapi" class="hero-slide absolute inset-0 w-full h-full object-cover object-center">
            <img id="heroSlide-2" src="{{ $src2 }}" width="1600" height="900" loading="lazy" alt="Long Trip Merapi Offroad" class="hero-slide absolute inset-0 w-full h-full object-cover object-center">
            <img id="heroSlide-3" src="{{ $src3 }}" width="1600" height="900" loading="lazy" alt="Medium Trip Merapi" class="hero-slide absolute inset-0 w-full h-full object-cover object-center">
            <img id="heroSlide-4" src="{{ $src4 }}" width="1600" height="900" loading="lazy" alt="Short Trip Merapi" class="hero-slide absolute inset-0 w-full h-full object-cover object-center">
            
            <!-- Scrim terarah menjaga kontras teks WCAG AA sambil membuka area tengah-bawah untuk konvoi Jeep -->
            <div class="absolute inset-0 bg-gradient-to-b from-[#091D10]/85 via-[#091D10]/32 via-48% to-[#091D10]/65 z-10 pointer-events-none"></div>
            <div class="hidden sm:block absolute inset-0 bg-gradient-to-r from-[#091D10]/90 via-[#091D10]/45 via-55% to-transparent z-10 pointer-events-none"></div>
        </div>

        <!-- MAIN HERO CONTENT CONTAINER (Mobile: judul & CTA di atas agar konvoi Jeep terlihat utuh) -->
        <div class="relative z-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-7 sm:pt-14 pb-5 sm:pb-8 w-full flex flex-col justify-between min-h-[calc(100svh-148px)] sm:min-h-[580px] lg:min-h-[680px] lg:max-h-[780px]">
            
            <!-- Headline, Konteks Jujur & CTA Area -->
            <div class="max-w-2xl mt-0 sm:my-auto space-y-3 sm:space-y-4">
                
                <!-- Tagline (tetap memakai font Caveat / .font-script) -->
                <p class="font-script text-2xl sm:text-3xl text-amber-200 tracking-wide drop-shadow-[0_2px_6px_rgba(0,0,0,0.85)]">
                    "Petualangan di Lereng Merapi"
                </p>

                <!-- Main Headline -->
                <h1 class="text-[28px] sm:text-4xl lg:text-[52px] font-extrabold text-white font-display leading-[1.14] tracking-tight drop-shadow-[0_3px_14px_rgba(0,0,0,0.8)]">
                    {{ $homeSettings['hero_headline'] ?? 'Jelajahi Keindahan Alam Merapi Bersama Jeep Wukirsari' }}
                </h1>

                <!-- Konteks Jujur 1 Baris -->
                <p class="text-sm sm:text-base text-white/95 leading-relaxed max-w-xl drop-shadow-[0_2px_8px_rgba(0,0,0,0.85)]">
                    {{ $homeSettings['hero_subtitle'] ?? 'Susuri jalur lava Wukirsari, Cangkringan bersama pemandu lokal berpengalaman dan armada 4x4 terawat.' }}
                </p>

                <!-- Hierarki tombol: 1 CTA utama solid emas + 1 tombol sekunder tenang -->
                <div class="pt-2 sm:pt-3 flex flex-wrap items-center gap-3 sm:gap-4">
                    <a href="{{ route('booking.create') }}" class="group btn-lg inline-flex items-center justify-center gap-2 px-6 sm:px-8 rounded-full bg-sunrise-gold hover:bg-sunrise-amber text-wukirsari-dark font-bold shadow-lg shadow-black/25 transition-colors active:scale-[0.98] text-center whitespace-nowrap">
                        <span>Booking Sekarang</span>
                        <svg class="w-4 h-4 shrink-0 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>

                    <a href="#paket" class="min-h-[44px] sm:min-h-[52px] inline-flex items-center justify-center px-5 sm:px-6 rounded-full bg-wukirsari-dark/60 hover:bg-wukirsari-dark/85 text-white border border-white/55 hover:border-white text-sm sm:text-base font-semibold transition-colors active:scale-[0.98] text-center whitespace-nowrap">
                        Jelajahi Paket
                    </a>
                </div>
            </div>

            <!-- Footer Slider:
                 - Mobile: titik putih indikator murni tanpa kontrol/tombol jeda (auto-slide & swipe selalu aktif)
                 - Desktop: label rute aktif + kapsul Prev / 01 / 05 / Next tanpa tombol jeda -->
            <div class="pt-4 sm:pt-6 flex items-end justify-between gap-3 text-white z-10 w-full">
                <div id="heroMobileDots" class="flex sm:hidden items-center gap-2 pointer-events-none select-none" aria-hidden="true">
                    @foreach(['01', '02', '03', '04', '05'] as $idx => $num)
                    <span class="hero-mobile-dot block w-2.5 h-2.5 {{ $idx === 0 ? 'bg-white opacity-100 scale-115 shadow-[0_0_8px_rgba(255,255,255,0.75)]' : 'bg-white/45 opacity-70' }} rounded-full transition-[opacity,background-color,transform] duration-300"></span>
                    @endforeach
                </div>

                <p class="hidden sm:block text-xs font-medium text-white/90 tracking-wide">
                    Rute aktif: <span id="heroLocationLabel" class="font-semibold text-amber-200">{{ $heroLocations[0] }}</span>
                </p>

                <div class="hidden sm:inline-flex ml-auto items-center gap-1 rounded-full bg-wukirsari-dark/80 backdrop-blur-xs border border-white/25 p-1 text-white shadow-lg" role="group" aria-label="Kontrol slide foto hero">
                    <button type="button" onclick="prevHeroSlide()" aria-label="Slide Sebelumnya" class="btn-icon rounded-full hover:bg-white/15 inline-flex items-center justify-center transition-colors cursor-pointer">
                        <svg class="w-4 h-4 -translate-x-px shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    </button>

                    <span id="heroSlideCounter" class="px-2.5 text-xs font-bold tabular-nums tracking-wider select-none" aria-live="polite">
                        01 / 05
                    </span>

                    <button type="button" onclick="nextHeroSlide()" aria-label="Slide Selanjutnya" class="btn-icon rounded-full hover:bg-white/15 inline-flex items-center justify-center transition-colors cursor-pointer">
                        <svg class="w-4 h-4 translate-x-px shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <script>
        window.customHeroLocations = @json($heroLocations);
    </script>
    <script src="{{ asset('js/hero-slider.js') }}" defer></script>

    <!-- 2. VALUE BAR (Mobile: marquee selalu aktif tanpa tombol jeda | Desktop: 4 kolom statis asli) -->
    @php
        $valueItems = [
            [
                'title' => 'Jeep 4x4',
                'desc' => 'Segala medan',
                'svg' => '<path d="M5 10 L6.8 4.5 C7 4 7.5 3.5 8.2 3.5 L15.8 3.5 C16.5 3.5 17 4 17.2 4.5 L19 10" /><path d="M12 4 L12 10" /><rect x="3" y="10" width="18" height="7" rx="2" /><circle cx="6.5" cy="13.5" r="1.5" fill="currentColor" /><circle cx="17.5" cy="13.5" r="1.5" fill="currentColor" /><line x1="10" y1="12.5" x2="10" y2="14.5" /><line x1="12" y1="12.5" x2="12" y2="14.5" /><line x1="14" y1="12.5" x2="14" y2="14.5" /><line x1="6" y1="17" x2="18" y2="17" stroke-width="2.1" /><path d="M4 17 L4 20.5 C4 21 4.5 21.5 5 21.5 L6.5 21.5 C7 21.5 7.5 21 7.5 20.5 L7.5 17" /><path d="M16.5 17 L16.5 20.5 C16.5 21 17 21.5 17.5 21.5 L19 21.5 C19.5 21.5 20 21 20 20.5 L20 17" />',
            ],
            [
                'title' => 'Driver Handal',
                'desc' => 'Pemandu lokal',
                'svg' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><circle cx="12" cy="11" r="2.2" fill="currentColor" />',
            ],
            [
                'title' => 'Fasilitas Aman',
                'desc' => 'Standar resmi',
                'svg' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="M12 8.5v5M9.5 11h5" stroke-width="2.3" />',
            ],
            [
                'title' => 'Lokasi Strategis',
                'desc' => 'Lereng Merapi',
                'svg' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" /><circle cx="12" cy="10" r="3" fill="currentColor" />',
            ],
        ];
    @endphp
    <section aria-label="Keunggulan Jeep Wukirsari" class="value-marquee bg-wukirsari-cream py-4 lg:py-10 border-b border-wukirsari-border relative overflow-hidden">
        <!-- Mobile Marquee (selalu aktif di < 1024px: kartu pill berbingkai rapi dengan ikon sage & fade tepi lembut) -->
        <div class="lg:hidden relative overflow-hidden">
            <div class="absolute inset-y-0 left-0 w-10 bg-gradient-to-r from-wukirsari-cream via-wukirsari-cream/85 to-transparent z-10 pointer-events-none" aria-hidden="true"></div>
            <div class="absolute inset-y-0 right-0 w-10 bg-gradient-to-l from-wukirsari-cream via-wukirsari-cream/85 to-transparent z-10 pointer-events-none" aria-hidden="true"></div>

            <div class="value-marquee-track items-center" id="valueMarqueeTrack">
                <div class="flex items-center shrink-0 gap-3 pr-3">
                    @foreach($valueItems as $item)
                    <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-2xl bg-white border border-wukirsari-border shadow-2xs shrink-0 whitespace-nowrap">
                        <span class="w-9 h-9 rounded-xl bg-wukirsari-sage flex items-center justify-center shrink-0 text-wukirsari-primary">
                            <svg aria-hidden="true" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $item['svg'] !!}</svg>
                        </span>
                        <div>
                            <p class="text-xs font-extrabold text-merapiText-primary font-display leading-tight">{{ $item['title'] }}</p>
                            <p class="text-xs text-merapiText-secondary mt-0.5 leading-tight">{{ $item['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="flex items-center shrink-0 gap-3 pr-3" data-marquee-clone aria-hidden="true">
                    @foreach($valueItems as $item)
                    <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-2xl bg-white border border-wukirsari-border shadow-2xs shrink-0 whitespace-nowrap">
                        <span class="w-9 h-9 rounded-xl bg-wukirsari-sage flex items-center justify-center shrink-0 text-wukirsari-primary">
                            <svg aria-hidden="true" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $item['svg'] !!}</svg>
                        </span>
                        <div>
                            <p class="text-xs font-extrabold text-merapiText-primary font-display leading-tight">{{ $item['title'] }}</p>
                            <p class="text-xs text-merapiText-secondary mt-0.5 leading-tight">{{ $item['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Desktop Statis Asli (4 kolom + ornamen daun pakis Merapi) -->
        <div class="hidden lg:block absolute left-0 top-1/2 -translate-y-1/2 pointer-events-none opacity-65 z-0" aria-hidden="true">
            <img src="{{ asset('img/fern-merapi.svg') }}" width="180" height="129" loading="lazy" alt="" class="w-44 lg:w-48 h-auto">
        </div>
        <div class="hidden lg:block absolute right-0 top-1/2 -translate-y-1/2 pointer-events-none opacity-65 z-0 transform scale-x-[-1]" aria-hidden="true">
            <img src="{{ asset('img/fern-merapi.svg') }}" width="180" height="129" loading="lazy" alt="" class="w-44 lg:w-48 h-auto">
        </div>

        <div class="hidden lg:block max-w-7xl mx-auto px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-4 divide-x divide-[#DCE6DE] items-center">
                @foreach($valueItems as $item)
                <div class="flex items-center gap-4 px-5 xl:px-6 first:pl-0 last:pr-0">
                    <div class="w-16 h-16 rounded-2xl bg-wukirsari-sage flex items-center justify-center shrink-0 shadow-2xs">
                        <svg aria-hidden="true" class="w-8 h-8 text-[#1E3F20]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $item['svg'] !!}</svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-base font-extrabold text-merapiText-primary font-display truncate leading-tight">{{ $item['title'] }}</p>
                        <p class="text-xs text-merapiText-secondary truncate mt-1">{{ $item['desc'] }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 3. PAKET WISATA POPULER (DARI DATABASE MYSQL) -->
    <section id="paket" class="py-12 sm:py-16 lg:py-20 bg-wukirsari-cream">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 sm:mb-12 gap-4">
                <div>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-merapiText-primary font-display leading-tight">Paket Wisata Populer</h2>
                    <p class="text-merapiText-secondary text-xs sm:text-base mt-1.5 max-w-xl">Pilihan rute jelajah Merapi sesuai durasi dan medan yang Anda inginkan.</p>
                </div>
            </div>

            <div class="relative">
                <div data-scroll="carousel" class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-4 pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:overflow-visible sm:flex-wrap sm:justify-center sm:gap-6 lg:gap-8 items-stretch">
                @foreach($packages as $pkg)
                <div class="w-[85vw] sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-4rem)/3)] shrink-0 sm:shrink snap-center bg-white rounded-3xl overflow-hidden border border-wukirsari-border shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col group">
                    <div class="relative aspect-[16/10] overflow-hidden bg-wukirsari-sage">
                        <img src="{{ $pkg->cover_image }}" width="640" height="400" loading="lazy" alt="{{ $pkg->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        @if($loop->first || $pkg->category_badge)
                        <span class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full bg-wukirsari-primary text-white text-xs font-semibold shadow-md">
                            {{ $pkg->category_badge ?? 'Paling Populer' }}
                        </span>
                        @endif
                    </div>

                    <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <h3 class="text-lg sm:text-xl font-bold text-merapiText-primary font-display group-hover:text-wukirsari-primary transition-colors">
                                {{ $pkg->name }}
                            </h3>
                            <p class="text-merapiText-secondary text-xs sm:text-sm mt-1.5 line-clamp-2 leading-relaxed">
                                {{ $pkg->description }}
                            </p>
                        </div>

                        <div class="pt-3 flex items-center gap-4 text-xs text-merapiText-secondary border-t border-wukirsari-border/70 tabular-nums">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $pkg->effective_duration_text }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Max 4 orang</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-wukirsari-border space-y-3.5">
                            <div class="flex items-baseline gap-1 tabular-nums">
                                <span class="text-xl sm:text-2xl font-extrabold text-merapiText-primary font-display tabular-nums">
                                    Rp {{ number_format($pkg->price_per_jeep, 0, ',', '.') }}
                                </span>
                                <span class="text-xs text-merapiText-secondary font-medium">/ jeep</span>
                            </div>

                            <div class="flex flex-col-reverse xl:grid xl:grid-cols-2 gap-2.5">
                                <a href="{{ route('packages.show', $pkg->slug) }}" class="btn-sm inline-flex items-center justify-center px-3 rounded-full border border-wukirsari-border text-merapiText-primary hover:border-wukirsari-primary hover:text-wukirsari-primary text-center whitespace-nowrap transition-colors">
                                    Lihat Detail
                                </a>
                                <a href="{{ route('booking.create', ['package' => $pkg->slug]) }}" class="btn-sm inline-flex items-center justify-center px-3 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-center whitespace-nowrap transition-colors shadow-sm">
                                    Booking Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- 4. MENGAPA MEMILIH JEEP WUKIRSARI (PANORAMIC HERO BANNER) -->
    <section id="tentang" class="py-12 sm:py-16 lg:py-24 bg-[#F7F7F2] relative overflow-hidden select-none">
        
        <!-- Botanical Silver Dollar Eucalyptus Illustration - Left Edge -->
        <div class="hidden md:block absolute left-0 top-1/2 -translate-y-1/2 -translate-x-4 lg:translate-x-0 pointer-events-none opacity-55 lg:opacity-65 z-0" aria-hidden="true">
            <img src="{{ asset('img/eucalyptus-merapi.svg') }}" width="245" height="440" loading="lazy" alt="" class="w-44 sm:w-56 lg:w-72 xl:w-80 h-auto">
        </div>

        <!-- Botanical Silver Dollar Eucalyptus Illustration - Right Edge (Mirrored) -->
        <div class="hidden md:block absolute right-0 top-1/2 -translate-y-1/2 translate-x-4 lg:translate-x-0 pointer-events-none opacity-55 lg:opacity-65 z-0 transform scale-x-[-1]" aria-hidden="true">
            <img src="{{ asset('img/eucalyptus-merapi.svg') }}" width="245" height="440" loading="lazy" alt="" class="w-44 sm:w-56 lg:w-72 xl:w-80 h-auto">
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Unified Wide Banner Card -->
            <div class="relative rounded-3xl overflow-hidden shadow-xl border border-emerald-900/10">
                
                <!-- Background Image & Atmospheric Fog Mountain Layers -->
                <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
                    <!-- Base Deep Green to Mountain Sage Gradient -->
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0F291B] via-[#18422A] to-[#4F7860]"></div>
                    
                    <!-- Real Mountain Landscape Image blended on the right -->
                    <img src="{{ asset('img/sunrise_trip.webp') }}" width="1200" height="720" loading="lazy" alt="Merapi Mountain Scenic View" class="absolute right-0 top-0 w-full lg:w-3/4 h-full object-cover object-right opacity-45 mix-blend-luminosity filter brightness-115 contrast-110" style="mask-image: linear-gradient(to right, transparent 0%, transparent 15%, black 65%); -webkit-mask-image: linear-gradient(to right, transparent 0%, transparent 15%, black 65%);">
                    
                    <!-- Atmospheric Fog & Misty Gradient Overlays -->
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0F291B] via-[#18422A]/90 to-transparent"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-white/15"></div>
                    
                    <!-- SVG Mountain Ridge Silhouettes along bottom -->
                    <svg class="absolute bottom-0 right-0 w-full lg:w-4/5 h-24 sm:h-32 text-[#0D2417]/35 pointer-events-none" preserveAspectRatio="none" viewBox="0 0 1200 180" fill="currentColor">
                        <path d="M0,180 L0,150 Q120,130 220,145 T420,110 T620,135 T820,95 T1020,120 T1200,90 L1200,180 Z" opacity="0.6"/>
                        <path d="M0,180 L0,165 Q160,145 300,155 T600,135 T900,140 T1200,120 L1200,180 Z" opacity="0.8"/>
                    </svg>
                </div>

                <!-- Banner Content -->
                <div class="relative z-10 p-6 sm:p-10 lg:p-12 xl:p-14">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-8 xl:gap-10 items-center">
                        
                        <!-- Left Column: Title, Script & Button -->
                        <div class="lg:col-span-5 xl:col-span-4 space-y-4 sm:space-y-5 text-white">
                            <div>
                                <span class="font-script text-2xl sm:text-3xl text-emerald-100/95 tracking-wide block leading-none mb-1">
                                    Mengapa Memilih
                                </span>
                                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white font-display tracking-tight leading-tight">
                                    Jeep Wukirsari?
                                </h2>
                            </div>

                            <p class="text-white/95 text-[13px] sm:text-sm leading-relaxed max-w-sm font-normal">
                                Kami berkomitmen memberikan pengalaman terbaik untuk setiap perjalanan Anda. Dengan pelayanan profesional, fasilitas lengkap dan rute yang aman, liburan Anda akan menjadi lebih berkesan.
                            </p>
                        </div>

                        <div class="lg:col-span-7 xl:col-span-8">
                            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-3.5 xl:gap-4 items-stretch">
                                
                                <div class="bg-[#0B2012] hover:bg-[#102B19] rounded-2xl p-4 sm:p-5 border border-emerald-400/20 transition-colors duration-200 flex flex-col items-center text-center justify-start pt-5 sm:pt-7 min-h-[165px] sm:min-h-[205px] group">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white flex items-center justify-center text-wukirsari-dark group-hover:scale-105 transition-transform shrink-0 mb-3 sm:mb-4">
                                        <svg class="w-5 h-5 text-wukirsari-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </div>
                                    <div class="w-full">
                                        <div class="min-h-[2.5rem] sm:min-h-[3rem] flex items-center justify-center mb-1">
                                            <h3 class="text-sm sm:text-base font-extrabold text-white font-display leading-tight">
                                                Harga Transparan
                                            </h3>
                                        </div>
                                        <p class="text-[13px] sm:text-sm text-white/95 font-normal leading-snug">
                                            Tanpa biaya tersembunyi
                                        </p>
                                    </div>
                                </div>

                                <div class="bg-[#0B2012] hover:bg-[#102B19] rounded-2xl p-4 sm:p-5 border border-emerald-400/20 transition-colors duration-200 flex flex-col items-center text-center justify-start pt-5 sm:pt-7 min-h-[165px] sm:min-h-[205px] group">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white flex items-center justify-center text-wukirsari-dark group-hover:scale-105 transition-transform shrink-0 mb-3 sm:mb-4">
                                        <svg class="w-5 h-5 text-wukirsari-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 14a4 4 0 00-8 0v2h8v-2z" />
                                            <circle cx="12" cy="8" r="3" stroke-width="2" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 00-14 0" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11v2a2 2 0 01-2 2h-1" />
                                        </svg>
                                    </div>
                                    <div class="w-full">
                                        <div class="min-h-[2.5rem] sm:min-h-[3rem] flex items-center justify-center mb-1">
                                            <h3 class="text-sm sm:text-base font-extrabold text-white font-display leading-tight">
                                                Pelayanan Ramah
                                            </h3>
                                        </div>
                                        <p class="text-[13px] sm:text-sm text-white/95 font-normal leading-snug tabular-nums">
                                            Siap membantu 24 jam
                                        </p>
                                    </div>
                                </div>

                                <div class="bg-[#0B2012] hover:bg-[#102B19] rounded-2xl p-4 sm:p-5 border border-emerald-400/20 transition-colors duration-200 flex flex-col items-center text-center justify-start pt-5 sm:pt-7 min-h-[165px] sm:min-h-[205px] group">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white flex items-center justify-center text-wukirsari-dark group-hover:scale-105 transition-transform shrink-0 mb-3 sm:mb-4">
                                        <svg class="w-5 h-5 text-wukirsari-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                        </svg>
                                    </div>
                                    <div class="w-full">
                                        <div class="min-h-[2.5rem] sm:min-h-[3rem] flex items-center justify-center mb-1">
                                            <h3 class="text-sm sm:text-base font-extrabold text-white font-display leading-tight">
                                                Jalur Aman
                                            </h3>
                                        </div>
                                        <p class="text-[13px] sm:text-sm text-white/95 font-normal leading-snug">
                                            Dipilih sesuai kondisi
                                        </p>
                                    </div>
                                </div>

                                <div class="bg-[#0B2012] hover:bg-[#102B19] rounded-2xl p-4 sm:p-5 border border-emerald-400/20 transition-colors duration-200 flex flex-col items-center text-center justify-start pt-5 sm:pt-7 min-h-[165px] sm:min-h-[205px] group">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white flex items-center justify-center text-wukirsari-dark group-hover:scale-105 transition-transform shrink-0 mb-3 sm:mb-4">
                                        <svg class="w-5 h-5 text-wukirsari-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                        </svg>
                                    </div>
                                    <div class="w-full">
                                        <div class="min-h-[2.5rem] sm:min-h-[3rem] flex items-center justify-center mb-1">
                                            <h3 class="text-sm sm:text-base font-extrabold text-white font-display leading-tight">
                                                Pengalaman Terbaik
                                            </h3>
                                        </div>
                                        <p class="text-[13px] sm:text-sm text-white/95 font-normal leading-snug">
                                            Banyak review positif
                                        </p>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. GALERI MOMEN INDAH (Spotlight Stage + 5 Thumbnail Selector seimbang, rotasi smooth di Desktop & Mobile) -->
    <section id="galeri" class="py-12 sm:py-16 lg:py-20 bg-wukirsari-cream">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @php
                $galleryPhotos = [
                    0 => [
                        'src' => !empty($homeSettings['gallery_image_1']) ? (str_starts_with($homeSettings['gallery_image_1'], 'http') ? $homeSettings['gallery_image_1'] : asset($homeSettings['gallery_image_1'])) : asset('img/1.webp'),
                        'caption' => $homeSettings['gallery_caption_1'] ?? 'Petualangan Jeep Merapi',
                    ],
                    1 => [
                        'src' => !empty($homeSettings['gallery_image_2']) ? (str_starts_with($homeSettings['gallery_image_2'], 'http') ? $homeSettings['gallery_image_2'] : asset($homeSettings['gallery_image_2'])) : asset('img/2.webp'),
                        'caption' => $homeSettings['gallery_caption_2'] ?? 'Sunrise Tour Merapi',
                    ],
                    2 => [
                        'src' => !empty($homeSettings['gallery_image_3']) ? (str_starts_with($homeSettings['gallery_image_3'], 'http') ? $homeSettings['gallery_image_3'] : asset($homeSettings['gallery_image_3'])) : asset('img/3.webp'),
                        'caption' => $homeSettings['gallery_caption_3'] ?? 'Bunker Kaliadem Merapi',
                    ],
                    3 => [
                        'src' => !empty($homeSettings['gallery_image_4']) ? (str_starts_with($homeSettings['gallery_image_4'], 'http') ? $homeSettings['gallery_image_4'] : asset($homeSettings['gallery_image_4'])) : asset('img/4.webp'),
                        'caption' => $homeSettings['gallery_caption_4'] ?? 'Rute Kali Kuning Offroad',
                    ],
                    4 => [
                        'src' => !empty($homeSettings['gallery_image_5']) ? (str_starts_with($homeSettings['gallery_image_5'], 'http') ? $homeSettings['gallery_image_5'] : asset($homeSettings['gallery_image_5'])) : asset('img/5.webp'),
                        'caption' => $homeSettings['gallery_caption_5'] ?? 'Lembah Panorama Merapi',
                    ],
                ];
                $galleryCaptions = array_values(array_column($galleryPhotos, 'caption'));
            @endphp

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 sm:mb-8">
                <div>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-merapiText-primary font-display">{{ $homeSettings['gallery_title'] ?? 'Jelajahi Momen Indah Bersama Kami' }}</h2>
                    <p class="text-merapiText-secondary text-sm sm:text-base mt-1.5 max-w-xl">{{ $homeSettings['gallery_subtitle'] ?? 'Kumpulan foto perjalanan seru di berbagai rute wisata.' }}</p>
                </div>
                <span id="galleryCounterBadge" class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-white border border-wukirsari-border text-xs font-bold text-merapiText-primary tabular-nums self-start sm:self-auto">
                    01 / 05 Sorotan
                </span>
            </div>

            <div id="galeriShowcase" class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 lg:gap-4 items-stretch">
                <!-- Panggung Foto Utama (Crossfade halus + caption aktif) -->
                <div id="gallerySpotlightStage" class="lg:col-span-7 relative rounded-3xl overflow-hidden border border-wukirsari-border bg-wukirsari-dark aspect-[16/10] lg:aspect-auto lg:min-h-[420px] shadow-sm">
                    @foreach($galleryPhotos as $gIdx => $gPhoto)
                    <div id="galleryStageItem-{{ $gIdx }}" class="gallery-stage-slide {{ $gIdx === 0 ? 'is-active' : '' }} absolute inset-0 w-full h-full bg-wukirsari-sage">
                        <img src="{{ $gPhoto['src'] }}"
                             width="900" height="560" loading="lazy"
                             alt="{{ $gPhoto['caption'] }}"
                             onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                             class="w-full h-full object-cover">
                        <div class="hidden absolute inset-0 bg-wukirsari-sage flex flex-col items-center justify-center gap-1.5 text-wukirsari-primary/60 p-3 text-center">
                            <x-icon name="photo" class="w-10 h-10 shrink-0" />
                        </div>
                    </div>
                    @endforeach

                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 via-black/40 to-transparent p-4 sm:p-6 z-10 pointer-events-none">
                        <p id="galleryStageCaption" class="text-white text-base sm:text-xl font-bold font-display leading-snug">{{ $galleryPhotos[0]['caption'] }}</p>
                    </div>
                </div>

                <!-- Desktop: 5 Kartu Thumbnail Vertikal Sejajar (Nol ruang kosong di kanan) -->
                <div role="tablist" aria-label="Pilih sorotan galeri desktop" class="hidden lg:flex lg:col-span-5 flex-col justify-between gap-2.5">
                    @foreach($galleryPhotos as $gIdx => $gPhoto)
                    <button type="button"
                            role="tab"
                            aria-selected="{{ $gIdx === 0 ? 'true' : 'false' }}"
                            onclick="selectGalleryHighlight({{ $gIdx }})"
                            class="gallery-thumb-desktop group w-full flex-1 min-h-[76px] p-2.5 rounded-2xl {{ $gIdx === 0 ? 'border-2 border-wukirsari-primary bg-wukirsari-sage/85' : 'border border-wukirsari-border bg-white hover:bg-wukirsari-cream/70' }} flex items-center gap-3.5 text-left transition-colors cursor-pointer">
                        <div class="w-24 h-16 rounded-lg overflow-hidden bg-wukirsari-sage shrink-0">
                            <img src="{{ $gPhoto['src'] }}"
                                 width="120" height="80" loading="lazy" alt=""
                                 onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                                 class="w-full h-full object-cover">
                            <div class="hidden w-full h-full bg-wukirsari-sage flex items-center justify-center text-wukirsari-primary/60">
                                <x-icon name="photo" class="w-5 h-5 shrink-0" />
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="gallery-thumb-num text-xs font-bold {{ $gIdx === 0 ? 'text-wukirsari-primary' : 'text-merapiText-muted' }} tabular-nums block">{{ str_pad($gIdx + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="text-sm font-bold text-merapiText-primary font-display block truncate">{{ $gPhoto['caption'] }}</span>
                        </div>
                    </button>
                    @endforeach
                </div>

                <!-- Mobile & Tablet: Baris 5 Thumbnail Interaktif (>=44x44px) yang ikut terhighlight bergantian -->
                <div role="tablist" aria-label="Pilih sorotan galeri mobile" class="grid grid-cols-5 gap-2 lg:hidden">
                    @foreach($galleryPhotos as $gIdx => $gPhoto)
                    <button type="button"
                            role="tab"
                            aria-selected="{{ $gIdx === 0 ? 'true' : 'false' }}"
                            aria-label="Sorot foto {{ $gIdx + 1 }}: {{ $gPhoto['caption'] }}"
                            onclick="selectGalleryHighlight({{ $gIdx }})"
                            class="gallery-thumb-mobile aspect-[4/3] min-h-[48px] rounded-xl overflow-hidden border-2 {{ $gIdx === 0 ? 'border-wukirsari-primary opacity-100' : 'border-wukirsari-border opacity-60 hover:opacity-90' }} transition-[opacity,transform,border-color] duration-300 cursor-pointer bg-wukirsari-sage">
                        <img src="{{ $gPhoto['src'] }}"
                             width="160" height="120" loading="lazy" alt=""
                             onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                             class="w-full h-full object-cover">
                        <div class="hidden w-full h-full bg-wukirsari-sage flex items-center justify-center text-wukirsari-primary/60">
                            <x-icon name="photo" class="w-4 h-4 shrink-0" />
                        </div>
                    </button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    <script>
        window.homeGalleryCaptions = @json($galleryCaptions);
    </script>

    <!-- 6. TESTIMONI (APA KATA MEREKA?) -->
    <div id="tulis-ulasan" class="-mt-20 pt-20"></div>
    <section id="ulasan" class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-wukirsari-cream via-white to-wukirsari-cream border-t border-wukirsari-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-merapiText-primary font-display">Apa Kata Mereka?</h2>
                    <p class="text-merapiText-secondary text-sm sm:text-base mt-1.5 max-w-xl">
                        Pengalaman nyata dari pelanggan yang sudah merasakan perjalanan bersama kami.
                    </p>
                </div>
                @if(($totalReviewsCount ?? 0) > 0)
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-white border border-wukirsari-border self-start sm:self-auto tabular-nums">
                    <x-icon name="star" class="w-4 h-4 text-sunrise-gold shrink-0" aria-hidden="true" />
                    <span class="text-sm font-bold text-merapiText-primary">{{ number_format($avgRating, 1) }} / 5.0</span>
                    <span class="text-xs text-merapiText-secondary">dari {{ $totalReviewsCount }} ulasan</span>
                </div>
                @endif
            </div>

            <!-- 3 Testimonial Cards from Database (Real Reviews, mempertahankan lingkaran avatar) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                @forelse($reviews->take(3) as $review)
                    @php
                        $name = $review->user->name ?? 'Wisatawan';
                        $words = explode(' ', trim($name));
                        $initials = '';
                        foreach (array_slice($words, 0, 2) as $w) {
                            $initials .= strtoupper(substr($w, 0, 1));
                        }
                    @endphp
                    <article class="bg-white p-6 sm:p-7 rounded-3xl border border-wukirsari-border shadow-xs flex flex-col justify-between space-y-4">
                        <div class="space-y-3.5">
                            <div class="flex items-start justify-between gap-2 pb-3 border-b border-wukirsari-border/70">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-sm font-display shrink-0 border border-wukirsari-border">
                                        {{ $initials ?: 'W' }}
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-merapiText-primary font-display truncate">{{ $name }}</h3>
                                        <span class="text-xs text-merapiText-secondary block truncate">{{ $review->city ?? ($review->package->name ?? 'Wisatawan') }}</span>
                                    </div>
                                </div>
                                @if($review->package)
                                <span class="text-xs font-medium text-emerald-800 bg-wukirsari-sage px-2.5 py-0.5 rounded-full truncate max-w-[140px] shrink-0">
                                    {{ $review->package->name }}
                                </span>
                                @endif
                            </div>
                            <p class="text-sm text-merapiText-primary leading-relaxed font-normal">
                                "{{ $review->comment }}"
                            </p>
                        </div>
                        <div class="pt-3 border-t border-wukirsari-border flex items-center justify-between">
                            <div class="flex items-center gap-1" aria-label="Rating {{ $review->rating }} dari 5 bintang">
                                @for($i = 1; $i <= 5; $i++)
                                    <x-icon :name="$i <= $review->rating ? 'star' : 'star-outline'" class="w-4 h-4 {{ $i <= $review->rating ? 'text-amber-700' : 'text-slate-500' }}" aria-hidden="true" />
                                @endfor
                            </div>
                            <span class="text-amber-700 text-xs font-bold tabular-nums">{{ number_format($review->rating, 1) }} / 5.0</span>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white p-8 rounded-3xl border border-wukirsari-border text-center space-y-2">
                        <p class="text-sm font-bold text-merapiText-primary font-display">Belum Ada Ulasan Wisatawan</p>
                        <p class="text-xs sm:text-sm text-merapiText-secondary max-w-md mx-auto">Ulasan dari wisatawan yang telah menyelesaikan perjalanan akan ditampilkan di sini.</p>
                    </div>
                @endforelse
            </div>

            <!-- Link to Full Reviews / Form -->
            <div class="text-center pt-2 flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-4">
                <a href="{{ route('reviews.index') }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-merapiText-secondary hover:text-wukirsari-primary transition-colors">
                    <span>Lihat Semua Ulasan Wisatawan</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                </a>
                <span class="hidden sm:inline text-wukirsari-border" aria-hidden="true">•</span>
                <a href="{{ route('reviews.index', ['action' => 'write']) }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs font-bold text-wukirsari-primary hover:text-wukirsari-hover transition-colors">
                    <x-icon name="pencil" class="w-3.5 h-3.5 text-wukirsari-primary shrink-0" />
                    <span>Tulis Testimoni Anda</span>
                </a>
            </div>
        </div>
    </section>

@endsection
