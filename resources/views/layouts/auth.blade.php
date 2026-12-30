<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Akun | Jeep Wukirsari Adventure')</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo.webp') }}">
    <meta name="description" content="Masuk atau daftar akun wisatawan Jeep Wukirsari Adventure Tour untuk memesan trip dan mengelola e-tiket.">

    @include('partials.design-tokens')

    <style>
        html {
            scroll-behavior: smooth;
            overflow-x: clip;
        }
        body {
            background-color: #F7F7F2;
            color: #19231A;
            -webkit-tap-highlight-color: transparent;
            overflow-x: clip;
        }
        @media (prefers-reduced-motion: no-preference) {
            @view-transition {
                navigation: auto;
            }
            ::view-transition-old(root),
            ::view-transition-new(root) {
                animation-duration: 200ms;
                animation-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
            }
        }
    </style>
</head>
<body class="min-h-[100dvh] bg-wukirsari-cream text-merapiText-primary selection:bg-wukirsari-sage selection:text-wukirsari-primary">
    <a href="#auth-main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[9999] focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-wukirsari-primary focus:text-white focus:font-bold focus:shadow-lg">
        Langsung ke formulir
    </a>

    @php
        $authImageUrl = \App\Services\BasecampService::authImageUrl();
    @endphp

    <div class="min-h-[100dvh] flex flex-col lg:grid lg:grid-cols-12">
        {{-- Panel Foto Visual: Kompak di atas untuk mobile, full-bleed split di desktop --}}
        <aside class="relative lg:col-span-5 xl:col-span-6 bg-[#142B16] overflow-hidden shrink-0 h-40 sm:h-52 lg:h-auto lg:min-h-[100dvh]">
            <img src="{{ $authImageUrl }}"
                 alt="Jeep Wukirsari di jalur wisata lereng Gunung Merapi"
                 width="1200"
                 height="1500"
                 loading="eager"
                 decoding="async"
                 fetchpriority="high"
                 onerror="this.classList.add('opacity-0')"
                 class="w-full h-full object-cover object-center transition-opacity duration-300">

            {{-- Scrim hijau hutan gelap untuk kontras teks >= 4.5:1 di seluruh area foto --}}
            <div class="absolute inset-0 bg-gradient-to-b from-[#142B16]/75 via-[#142B16]/35 to-[#142B16]/92 lg:from-[#142B16]/65 lg:via-[#142B16]/30 lg:to-[#142B16]/95 pointer-events-none" aria-hidden="true"></div>

            {{-- Konten overlay di atas foto --}}
            <div class="absolute inset-0 flex flex-col justify-between p-4 sm:p-6 lg:p-10 xl:p-12 text-white">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('home') }}"
                       class="min-h-[44px] inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-emerald-300"
                       aria-label="Kembali ke Beranda Jeep Wukirsari">
                        <img src="{{ asset('img/logo.webp') }}" alt="" width="40" height="40" class="w-9 h-9 sm:w-10 sm:h-10 object-contain shrink-0">
                        <span class="leading-tight">
                            <span class="block text-sm sm:text-base font-extrabold font-display tracking-tight text-white">Jeep Wukirsari</span>
                            <span class="block text-xs font-medium text-emerald-200">Adventure Tour</span>
                        </span>
                    </a>

                    <a href="{{ route('home') }}"
                       class="lg:hidden min-h-[44px] inline-flex items-center gap-1.5 px-3.5 rounded-full bg-[#142B16]/65 border border-white/30 text-white text-xs font-semibold hover:bg-[#142B16]/85 transition-colors backdrop-blur-xs">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5 -translate-x-px shrink-0" />
                        <span>Beranda</span>
                    </a>
                </div>

                {{-- Narasi editorial desktop saja agar header mobile tetap ringkas --}}
                <div class="hidden lg:block max-w-md space-y-3">
                    <p class="font-accent italic text-base text-emerald-200">Lereng Merapi, Wukirsari</p>
                    <h2 class="text-3xl xl:text-4xl font-extrabold font-display leading-tight text-white">
                        @yield('visual_heading', 'Satu Akun untuk Reservasi & E-Tiket Anda')
                    </h2>
                    <p class="text-sm text-white/85 leading-relaxed">
                        @yield('visual_description', 'Pesan rute offroad pilihan, simpan bukti pembayaran, dan tunjukkan QR e-tiket langsung di loket Basecamp.')
                    </p>
                    <div class="pt-3 mt-3 border-t border-white/20 flex items-center gap-2 text-xs text-white/85">
                        <svg class="w-4 h-4 text-emerald-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Basecamp Wukirsari, Cangkringan, Sleman</span>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Area Form: Sheet membulat mulus di mobile, kanvas lapang di desktop --}}
        <main id="auth-main" tabindex="-1" class="relative z-10 -mt-6 lg:mt-0 rounded-t-3xl lg:rounded-none bg-wukirsari-cream lg:col-span-7 xl:col-span-6 flex-1 flex flex-col">
            {{-- Bar atas desktop untuk kembali ke beranda --}}
            <div class="hidden lg:flex items-center justify-between px-10 xl:px-14 pt-8 pb-2">
                <a href="{{ route('home') }}" class="min-h-[44px] inline-flex items-center gap-2 text-sm font-semibold text-merapiText-secondary hover:text-wukirsari-primary transition-colors">
                    <x-icon name="arrow-left" class="w-4 h-4 -translate-x-px shrink-0" />
                    <span>Kembali ke Beranda</span>
                </a>
                @yield('top_right_link')
            </div>

            <div class="flex-1 flex flex-col justify-center px-5 sm:px-8 lg:px-10 xl:px-14 pt-7 pb-10 sm:py-10 lg:py-8">
                <div class="w-full max-w-[440px] mx-auto">
                    @yield('content')
                </div>
            </div>

            <footer class="px-5 sm:px-8 lg:px-10 xl:px-14 pb-6 pt-2 text-center lg:text-left">
                <p class="text-xs text-merapiText-muted tabular-nums">
                    &copy; {{ date('Y') }} Jeep Wukirsari Adventure Tour
                </p>
            </footer>
        </main>
    </div>

    <x-toast />

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';

            const eyeIcon = btn.querySelector('.icon-eye');
            const eyeSlashIcon = btn.querySelector('.icon-eye-slash');
            if (eyeIcon && eyeSlashIcon) {
                eyeIcon.classList.toggle('hidden', isPass);
                eyeSlashIcon.classList.toggle('hidden', !isPass);
            }

            btn.setAttribute('title', isPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
            btn.setAttribute('aria-label', isPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
            btn.setAttribute('aria-pressed', isPass ? 'true' : 'false');
        }
    </script>
    @stack('scripts')
</body>
</html>
