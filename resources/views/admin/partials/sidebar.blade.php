<!-- Topbar Mobile (hanya tampil di HP) -->
<header class="md:hidden sticky top-0 z-40 flex items-center justify-between h-14 px-4 bg-wukirsari-dark text-white border-b border-white/10 shadow-lg">
    <div class="flex items-center gap-3">
        <button id="adminMenuOpen" type="button" aria-label="Buka menu navigasi" aria-controls="adminSidebar" aria-expanded="false"
                class="btn-icon -ml-2 rounded-xl hover:bg-white/10 active:bg-white/15 transition cursor-pointer inline-flex items-center justify-center">
            <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <div class="flex items-center gap-2">
            <img src="{{ asset('img/logo.webp') }}" alt="Logo Jeep Wukirsari" width="28" height="28" class="w-7 h-7 object-contain">
            <span class="font-extrabold text-sm tracking-tight font-display">Jeep Wukirsari</span>
        </div>
    </div>
    <div class="flex items-center gap-2 pr-1">
        <a href="{{ route('home') }}" aria-label="Lihat Website Beranda" class="btn-icon rounded-xl text-emerald-200 hover:text-white hover:bg-white/10 transition inline-flex items-center justify-center" title="Lihat Website Beranda">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        </a>
        @php
            $topbarUnreadCount = $unreadNotificationsCount ?? \App\Models\ActivityLog::unread()->count();
        @endphp
        <a href="{{ route('admin.notifications') }}" aria-label="Notifikasi Sistem" @if(request()->routeIs('admin.notifications*')) aria-current="page" @endif class="btn-icon relative rounded-xl {{ request()->routeIs('admin.notifications*') ? 'bg-emerald-800 text-white border border-emerald-400/50' : 'text-emerald-200 hover:text-white hover:bg-white/10' }} transition inline-flex items-center justify-center" title="Notifikasi Sistem">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            @if($topbarUnreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 px-1 items-center justify-center rounded-full bg-rose-600 text-white text-xs font-extrabold leading-none shadow-xs tabular-nums">
                {{ $topbarUnreadCount > 9 ? '9+' : $topbarUnreadCount }}
            </span>
            @endif
        </a>
    </div>
</header>

<!-- Overlay gelap di belakang drawer -->
<div id="adminSidebarOverlay"
     class="fixed inset-0 z-40 bg-black/65 opacity-0 pointer-events-none transition-opacity duration-300 md:hidden"></div>

<!-- Sidebar Admin: drawer di HP, sidebar tetap di desktop -->
<aside id="adminSidebar"
       aria-label="Navigasi Panel Admin"
       class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] h-[100dvh] -translate-x-full invisible shadow-none transition-transform duration-300 ease-out overflow-y-auto overflow-x-hidden
              md:sticky md:top-0 md:h-screen md:w-64 md:max-w-none md:translate-x-0 md:visible md:shadow-2xl md:shrink-0 md:overflow-y-auto
              bg-gradient-to-b from-wukirsari-primary via-wukirsari-dark to-wukirsari-dark text-white p-5 flex flex-col justify-between border-r border-wukirsari-hover/80 select-none">

    <!-- Tombol tutup (hanya di HP) -->
    <button id="adminMenuClose" type="button" aria-label="Tutup menu"
            class="md:hidden absolute top-3 right-3 z-20 btn-icon inline-flex items-center justify-center rounded-lg text-white/80 hover:bg-white/10 hover:text-white transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>

    <div class="relative z-10">
        <!-- Logo & Brand Header (+ Desktop Collapse Toggle) -->
        <div class="sidebar-header relative flex flex-col items-center pb-5 border-b border-white/10 mb-5">
            <a href="{{ route('admin.dashboard') }}" data-sidebar-label="Jeep Wukirsari" class="flex flex-col items-center text-center group">
                <div class="sidebar-logo-box relative w-16 h-16 rounded-2xl bg-white/10 p-2.5 border border-white/20 shadow-md flex items-center justify-center mb-2.5 group-hover:scale-105 transition-all duration-200 shrink-0">
                    <img src="{{ asset('img/logo.webp') }}" alt="Logo Jeep Wukirsari" width="64" height="64" class="w-full h-full object-contain">
                </div>
                <span class="sidebar-label block font-black text-sm text-white tracking-wide leading-tight font-display group-hover:text-emerald-200 transition-colors">
                    Jeep Wukirsari
                </span>
            </a>

            <button id="adminSidebarToggle" type="button"
                    aria-controls="adminSidebar"
                    aria-expanded="true"
                    aria-label="Ciutkan sidebar"
                    data-sidebar-label="Ciutkan sidebar"
                    data-tooltip-always="true"
                    class="sidebar-toggle-btn hidden lg:inline-flex items-center justify-center btn-icon rounded-xl bg-transparent text-emerald-100 hover:bg-white/10 hover:text-white active:bg-white/15 transition-colors cursor-pointer">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2.5" stroke-width="2"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v16"/>
                    <path class="sidebar-toggle-chevron" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 9.5L13.5 12l2.5 2.5"/>
                </svg>
            </button>
        </div>

        <nav aria-label="Menu utama admin" class="space-y-1.5">
            @php
                $isScannerActive = request()->routeIs('admin.scanner*', 'admin.scan', 'admin.settle_ticket');
            @endphp
            <a href="{{ route('admin.dashboard') }}" data-sidebar-label="Dashboard & Omzet" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span class="sidebar-label truncate">Dashboard & Omzet</span>
                </div>
            </a>

            <a href="{{ route('admin.bookings') }}" data-sidebar-label="Manajemen Booking" @if(request()->routeIs('admin.bookings*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.bookings*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.bookings*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span class="sidebar-label truncate">Manajemen Booking</span>
                </div>
            </a>

            <a href="{{ route('admin.scanner') }}" data-sidebar-label="QR Scanner" @if($isScannerActive) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ $isScannerActive ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ $isScannerActive ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span class="sidebar-label truncate">QR Scanner</span>
                </div>
                <span class="sidebar-scan-badge px-1.5 py-0.5 leading-none rounded-lg text-xs font-bold bg-emerald-950/60 text-emerald-200 border border-emerald-400/30 shrink-0">Scan</span>
            </a>

            <a href="{{ route('admin.armada') }}" data-sidebar-label="Monitoring Armada" @if(request()->routeIs('admin.armada*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.armada*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.armada*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm8 0a2 2 0 100-4 2 2 0 000 4zM4 11h16M4 11l2-6h12l2 6M4 11v6a1 1 0 001 1h1m10 0h1a1 1 0 001-1v-6"/></svg>
                    <span class="sidebar-label truncate">Monitoring Armada</span>
                </div>
            </a>

            <a href="{{ route('admin.packages') }}" data-sidebar-label="Kelola Paket Wisata" @if(request()->routeIs('admin.packages*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.packages*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.packages*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span class="sidebar-label truncate">Kelola Paket Wisata</span>
                </div>
            </a>

            <a href="{{ route('admin.schedules') }}" data-sidebar-label="Kelola Jadwal Sesi" @if(request()->routeIs('admin.schedules*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.schedules*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.schedules*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="sidebar-label truncate">Kelola Jadwal Sesi</span>
                </div>
            </a>

            <a href="{{ route('admin.expenses') }}" data-sidebar-label="Pengeluaran" @if(request()->routeIs('admin.expenses*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.expenses*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.expenses*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span class="sidebar-label truncate">Pengeluaran</span>
                </div>
            </a>

            <a href="{{ route('admin.reports') }}" data-sidebar-label="Laporan & Laba Rugi" @if(request()->routeIs('admin.reports*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.reports*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.reports*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span class="sidebar-label truncate">Laporan & Laba Rugi</span>
                </div>
            </a>

            <a href="{{ route('admin.reviews') }}" data-sidebar-label="Manajemen Ulasan" @if(request()->routeIs('admin.reviews*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.reviews*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.reviews*') ? 'text-white' : 'text-sunrise-gold' }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <span class="sidebar-label truncate">Manajemen Ulasan</span>
                </div>
            </a>

            @php
                $sidebarUnreadCount = $unreadNotificationsCount ?? \App\Models\ActivityLog::unread()->count();
            @endphp
            <a href="{{ route('admin.notifications') }}" data-sidebar-label="Notifikasi{{ $sidebarUnreadCount > 0 ? ' (' . $sidebarUnreadCount . ' belum dibaca)' : '' }}" @if(request()->routeIs('admin.notifications*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.notifications*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.notifications*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="sidebar-label truncate">Notifikasi</span>
                </div>
                @if($sidebarUnreadCount > 0)
                <span class="sidebar-notif-badge px-2 py-0.5 leading-none rounded-full bg-rose-700 text-white text-xs font-bold shadow-xs tabular-nums shrink-0" aria-hidden="true">
                    {{ $sidebarUnreadCount > 99 ? '99+' : $sidebarUnreadCount }}
                </span>
                <span class="sr-only">({{ $sidebarUnreadCount }} belum dibaca)</span>
                @endif
            </a>

            <a href="{{ route('admin.settings') }}" data-sidebar-label="Pengaturan" @if(request()->routeIs('admin.settings*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.settings*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.settings*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span class="sidebar-label truncate">Pengaturan</span>
                </div>
            </a>

            <a href="{{ route('admin.security') }}" data-sidebar-label="Backup Database" @if(request()->routeIs('admin.security*')) aria-current="page" @endif class="sidebar-nav-item h-11 min-h-11 max-h-11 whitespace-nowrap flex items-center justify-between px-3.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.security*') ? 'bg-emerald-800 text-white shadow-md border border-emerald-400/50' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.security*') ? 'text-white' : 'text-emerald-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                    <span class="sidebar-label truncate">Backup Database</span>
                </div>
            </a>
        </nav>
    </div>

    <!-- Profil & Logout (Footer Sidebar) -->
    <div class="relative z-10 pt-4 border-t border-white/10 mt-6 space-y-2.5">
        <div class="sidebar-profile flex items-center gap-3 p-2 rounded-xl bg-white/5 border border-white/10" data-sidebar-label="{{ Auth::user()->name ?? 'Admin Loket' }} ({{ Auth::user()->email ?? 'admin@jeepwukirsari.id' }})">
            <div class="w-8 h-8 rounded-lg bg-emerald-700/60 border border-emerald-400/40 flex items-center justify-center text-white font-bold text-xs shrink-0 shadow-xs">
                {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
            </div>
            <div class="sidebar-label min-w-0 flex-1">
                <span class="block text-white font-bold text-xs truncate">{{ Auth::user()->name ?? 'Admin Loket' }}</span>
                <span class="block text-emerald-300/80 text-xs truncate">{{ Auth::user()->email ?? 'admin@jeepwukirsari.id' }}</span>
            </div>
        </div>
        
        <form action="{{ route('logout') }}" method="POST"
              data-confirm-title="Keluar Sesi Administrator"
              data-confirm-message="Apakah Anda yakin ingin keluar dari portal admin loket Jeep Wukirsari?"
              data-confirm-type="danger"
              data-confirm-text="Ya, Keluar"
              data-confirm-cancel="Batal">
            @csrf
            <button type="submit" data-sidebar-label="Keluar / Logout" class="sidebar-footer-btn w-full h-11 min-h-11 max-h-11 flex items-center gap-2 px-3.5 rounded-xl text-xs font-semibold text-rose-200/90 hover:bg-rose-500/20 hover:text-white transition-all cursor-pointer">
                <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span class="sidebar-label">Keluar / Logout</span>
            </button>
        </form>

        <a href="{{ route('home') }}" data-sidebar-label="Lihat Beranda Web" class="sidebar-footer-btn w-full h-11 min-h-11 max-h-11 flex items-center justify-center gap-2 px-3.5 rounded-xl text-xs font-semibold text-emerald-200 hover:bg-white/10 hover:text-white transition-all cursor-pointer border border-emerald-500/20">
            <svg class="w-3.5 h-3.5 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="sidebar-label">Lihat Beranda Web</span>
        </a>
    </div>
</aside>

<!-- Floating Tooltip untuk mode collapse desktop (di luar aside agar tidak terpotong overflow) -->
<div id="adminSidebarTooltip" role="tooltip" hidden></div>

<script>
(function () {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('adminSidebarOverlay');
    const openBtn = document.getElementById('adminMenuOpen');
    const closeBtn = document.getElementById('adminMenuClose');
    const toggleBtn = document.getElementById('adminSidebarToggle');
    const tooltip = document.getElementById('adminSidebarTooltip');
    if (!sidebar || !overlay || !openBtn) return;

    const STORAGE_KEY = 'wukirsari.adminSidebar';
    const desktopMq = window.matchMedia('(min-width: 1024px)');
    const reducedMotionMq = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeTooltipTarget = null;
    let resizeTimer = null;

    function isCollapsed() {
        return document.documentElement.dataset.sidebar === 'collapsed';
    }

    function hideTooltip() {
        if (!tooltip) return;
        tooltip.classList.remove('is-visible');
        tooltip.hidden = true;
        tooltip.textContent = '';
        if (activeTooltipTarget) {
            activeTooltipTarget.removeAttribute('aria-describedby');
            activeTooltipTarget = null;
        }
    }

    function positionTooltip(el) {
        if (!tooltip || !el) return;
        const rect = el.getBoundingClientRect();
        const asideRect = sidebar.getBoundingClientRect();
        if (rect.bottom < asideRect.top || rect.top > asideRect.bottom) {
            hideTooltip();
            return;
        }
        const tipRect = tooltip.getBoundingClientRect();
        const left = asideRect.right + 10;
        const top = Math.min(
            Math.max(8, rect.top + (rect.height - tipRect.height) / 2),
            window.innerHeight - tipRect.height - 8
        );
        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
    }

    function showTooltip(el) {
        if (!tooltip || !el || !desktopMq.matches) return;
        const alwaysShow = el.hasAttribute('data-tooltip-always');
        if (!alwaysShow && !isCollapsed()) return;
        const label = el.dataset.sidebarLabel;
        if (!label) return;

        if (activeTooltipTarget && activeTooltipTarget !== el) {
            activeTooltipTarget.removeAttribute('aria-describedby');
        }
        activeTooltipTarget = el;
        tooltip.textContent = label;
        tooltip.hidden = false;
        positionTooltip(el);
        if (!tooltip.hidden) {
            el.setAttribute('aria-describedby', 'adminSidebarTooltip');
            requestAnimationFrame(() => tooltip.classList.add('is-visible'));
        }
    }

    function syncToggleButton() {
        if (!toggleBtn) return;
        const collapsed = isCollapsed();
        const label = collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar';
        toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        toggleBtn.setAttribute('aria-label', label);
        toggleBtn.dataset.sidebarLabel = label;
        if (activeTooltipTarget === toggleBtn) {
            tooltip.textContent = label;
        }
    }

    function notifyResize() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, reducedMotionMq.matches ? 0 : 220);
    }

    function setCollapsed(collapsed) {
        if (collapsed) {
            document.documentElement.dataset.sidebar = 'collapsed';
        } else {
            delete document.documentElement.dataset.sidebar;
        }
        try {
            localStorage.setItem(STORAGE_KEY, collapsed ? 'collapsed' : 'expanded');
        } catch (e) {}
        syncToggleButton();
        if (!collapsed && activeTooltipTarget !== toggleBtn) hideTooltip();
        notifyResize();
    }

    function setOpen(open) {
        sidebar.classList.toggle('-translate-x-full', !open);
        sidebar.classList.toggle('translate-x-0', open);
        sidebar.classList.toggle('invisible', !open);
        sidebar.classList.toggle('visible', open);
        sidebar.classList.toggle('shadow-none', !open);
        sidebar.classList.toggle('shadow-2xl', open);
        overlay.classList.toggle('opacity-0', !open);
        overlay.classList.toggle('pointer-events-none', !open);
        overlay.classList.toggle('opacity-100', open);
        document.body.classList.toggle('overflow-hidden', open);
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    openBtn.addEventListener('click', () => setOpen(true));
    if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
    overlay.addEventListener('click', () => setOpen(false));
    sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setOpen(false)));

    if (toggleBtn) {
        syncToggleButton();
        toggleBtn.addEventListener('click', () => setCollapsed(!isCollapsed()));
        requestAnimationFrame(() => {
            document.documentElement.dataset.sidebarReady = '1';
        });
    }

    sidebar.querySelectorAll('[data-sidebar-label]').forEach(el => {
        el.addEventListener('mouseenter', () => showTooltip(el));
        el.addEventListener('mouseleave', hideTooltip);
        el.addEventListener('focus', () => showTooltip(el));
        el.addEventListener('blur', hideTooltip);
    });
    sidebar.addEventListener('scroll', () => {
        if (activeTooltipTarget && activeTooltipTarget === document.activeElement) {
            positionTooltip(activeTooltipTarget);
        } else {
            hideTooltip();
        }
    }, { passive: true });
    window.addEventListener('resize', hideTooltip, { passive: true });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            setOpen(false);
            hideTooltip();
        }
    });
    window.matchMedia('(min-width: 768px)').addEventListener('change', e => { if (e.matches) setOpen(false); });
    desktopMq.addEventListener('change', () => hideTooltip());
})();
</script>