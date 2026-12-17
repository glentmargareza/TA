<x-admin-layout title="Dashboard & Monitoring Operasional | Jeep Wukirsari">
    <x-slot:head>
        <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    </x-slot:head>
        
        <!-- TOP SCENIC HEADER BANNER -->
        <div class="relative bg-wukirsari-dark border-b border-wukirsari-border shadow-xs z-30">
            <!-- Background Image -->
            <div class="absolute inset-0 pointer-events-none overflow-hidden">
                <img src="{{ $heroBg ?? asset('img/beranda.jpeg') }}" alt="Merapi" class="w-full h-full object-cover object-right opacity-65">
            </div>
            <!-- Strong Dark Gradient Overlay (Left & Bottom) for White Text Readability -->
            <div class="absolute inset-0 bg-gradient-to-r from-[#0F2411]/95 via-[#142B16]/80 to-[#142B16]/45 pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0F2411]/85 via-transparent to-transparent pointer-events-none"></div>

            <div class="relative z-10 px-4 sm:px-8 py-5 sm:py-7 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                <!-- Left: Title & Subtitle -->
                <div class="min-w-0">
                    <h1 class="text-2xl sm:text-[30px] font-extrabold text-white tracking-tight">Dashboard</h1>
                    <p class="text-emerald-100/90 text-xs sm:text-sm mt-1 font-medium">Selamat datang, Admin! Berikut informasi terbaru hari ini.</p>
                </div>

                <!-- Right: Header Quick Controls (Date, Notifications) -->
                <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                    <!-- Tombol Cepat Kunjungi Beranda (Desktop; Mobile sudah ada di topbar) -->
                    <a href="{{ route('home') }}" target="_self" class="hidden md:inline-flex min-h-10 sm:min-h-0 items-center gap-2 bg-emerald-800 hover:bg-emerald-900 active:scale-95 text-white px-3.5 py-1.5 rounded-full text-xs font-bold shadow-xs hover:shadow transition-all cursor-pointer border border-white/15" title="Buka website Beranda wisatawan">
                        <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Lihat Beranda</span>
                    </a>

                    <div class="inline-flex items-center gap-2 bg-white border border-wukirsari-border text-merapiText-primary px-3.5 py-1.5 rounded-full text-xs font-bold shadow-xs tracking-wide tabular-nums">
                        <svg class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span id="adminLiveClock" class="tabular-nums">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                    </div>

                    <div class="relative hidden md:block">
                        <button type="button" onclick="toggleNotificationDropdown()" class="btn-icon relative rounded-xl bg-white hover:bg-wukirsari-cream border border-wukirsari-border text-merapiText-primary inline-flex items-center justify-center transition-all cursor-pointer shadow-xs active:scale-95" title="Notifikasi Sistem" aria-label="Notifikasi Sistem">
                            <svg class="w-4 h-4 text-merapiText-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            @if($unreadNotificationsCount > 0)
                            <span class="absolute -top-1 -right-1 flex h-4 min-w-4 px-1 items-center justify-center rounded-full bg-rose-700 text-white text-xs font-extrabold shadow-xs tabular-nums">
                                {{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}
                            </span>
                            @endif
                        </button>

                        <!-- Notification Dropdown Popover -->
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white text-merapiText-primary rounded-2xl shadow-2xl border border-wukirsari-border overflow-hidden z-50 animate-in fade-in zoom-in-95">
                            <div class="p-4 border-b border-wukirsari-border bg-wukirsari-cream/90 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-merapiText-primary text-sm">Notifikasi Masuk</h4>
                                    @if($unreadNotificationsCount > 0)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700">
                                        {{ $unreadNotificationsCount }} Baru
                                    </span>
                                    @endif
                                </div>
                                <form action="{{ route('admin.notifications.markAllRead') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-emerald-800 hover:underline cursor-pointer">
                                        Tandai Dibaca
                                    </button>
                                </form>
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-wukirsari-border">
                                @forelse($notifications as $notif)
                                <a href="{{ route('admin.notifications') }}" class="p-3.5 flex items-start gap-3 hover:bg-wukirsari-cream transition-colors {{ !$notif->is_read ? 'bg-emerald-50/40' : '' }} block">
                                    <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-white text-xs font-bold
                                        {{ $notif->icon_type === 'booking' ? 'bg-emerald-700' : '' }}
                                        {{ $notif->icon_type === 'payment' ? 'bg-blue-600' : '' }}
                                        {{ $notif->icon_type === 'cancel' ? 'bg-rose-500' : '' }}
                                        {{ $notif->icon_type === 'schedule' ? 'bg-amber-500' : '' }}
                                        {{ !in_array($notif->icon_type, ['booking','payment','cancel','schedule']) ? 'bg-teal-600' : '' }}">
                                        @if($notif->icon_type === 'booking')
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        @elseif($notif->icon_type === 'payment')
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                        @elseif($notif->icon_type === 'cancel')
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        @elseif($notif->icon_type === 'schedule')
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @else
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                        @endif
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="text-xs font-bold text-merapiText-primary truncate">{{ \App\Models\ActivityLog::cleanTitle($notif->title) }}</span>
                                            <span class="text-xs text-merapiText-muted shrink-0">{{ \App\Models\ActivityLog::relativeTime($notif->created_at) }}</span>
                                        </div>
                                        <p class="text-xs text-merapiText-secondary line-clamp-2 mt-0.5">{{ $notif->message }}</p>
                                    </div>
                                </a>
                                @empty
                                <div class="p-6 text-center text-merapiText-muted text-xs">Belum ada notifikasi baru.</div>
                                @endforelse
                            </div>
                            <div class="p-2.5 bg-wukirsari-cream border-t border-wukirsari-border text-center">
                                <a href="{{ route('admin.notifications') }}" onclick="toggleNotificationDropdown()" class="text-xs font-bold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1">
                                    <span>Lihat Semua Riwayat Aktivitas</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MAIN DASHBOARD CONTENT -->
        <main class="p-4 sm:p-8 space-y-6 sm:space-y-7 flex-1 min-w-0">
            
            <!-- ROW 1: 4 METRIC CARDS (2 kolom di mobile, 4 kolom di desktop) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                <x-stat-card
                    label="Total Booking Hari Ini"
                    :value="$todayBookingsCount"
                    :subtext="'Kemarin: ' . $yesterdayBookingsCount"
                    :delta="$todayPercentChange"
                    :sparkline="$todayPercentChange >= 0 ? 'up' : 'down'"
                />
                <x-stat-card
                    label="Booking Mendatang"
                    :value="$upcomingBookingsCount"
                    subtext="7 hari ke depan"
                    :delta="$upcomingPercentage"
                    sparkline="up"
                />
                <x-stat-card
                    label="Booking Selesai"
                    :value="$completedBookingsCount"
                    subtext="Sejak awal bulan"
                    :delta="$completedPercentage"
                    sparkline="up"
                />
                <x-stat-card
                    label="Booking Dibatalkan"
                    :value="$cancelledBookingsCount"
                    subtext="Total bulan ini"
                    :delta="-$cancelPercentage"
                    :lower-is-better="true"
                    sparkline="down"
                />
            </div>

            <!-- ROW 2: 3 ANALYTICS CARDS (Persis Gambar Referensi Tengah) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                
                <!-- Card 1: Grafik Omzet & Booking (lg:col-span-6) -->
                <div class="lg:col-span-6 bg-white p-5 sm:p-6 rounded-2xl border border-wukirsari-border/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <!-- Header Bar with Title, Metric Switcher, Chart Type & Period -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                            <div class="flex items-center gap-2.5">
                                
                                <div>
                                    <h2 class="text-sm font-bold text-merapiText-primary">Tren Performa Penjualan</h2>
                                    <p class="text-xs text-merapiText-secondary font-medium" id="chartSubtitle">Statistik omzet penjualan harian</p>
                                </div>
                            </div>
                            
                            <!-- Controls: Baris 1 = Metric Switcher (full width di mobile), Baris 2 = Period & Toggle -->
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 w-full sm:w-auto">
                                <!-- Metric Tab Switcher -->
                                <div class="grid grid-cols-2 sm:inline-flex w-full sm:w-auto p-0.5 rounded-xl bg-wukirsari-sage border border-wukirsari-border/70 text-xs">
                                    <button type="button" onclick="setChartMetric('revenue')" id="btnMetricRevenue" class="btn-sm w-full sm:w-auto px-3 rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center">
                                        Omzet (Rp)
                                    </button>
                                    <button type="button" onclick="setChartMetric('bookings')" id="btnMetricBookings" class="btn-sm w-full sm:w-auto px-3 rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer inline-flex items-center justify-center">
                                        Booking
                                    </button>
                                </div>

                                <div class="flex items-center justify-between sm:justify-start gap-2 w-full sm:w-auto">
                                    <!-- Period Dropdown -->
                                    <select id="chartPeriodSelect" aria-label="Periode grafik tren" onchange="changeChartPeriod(this.value)" class="flex-1 sm:flex-none text-xs font-semibold text-merapiText-primary bg-white border border-wukirsari-border rounded-xl px-3 py-1.5 shadow-2xs cursor-pointer focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        <option value="7">7 Hari</option>
                                        <option value="14">14 Hari</option>
                                        <option value="30">30 Hari</option>
                                    </select>

                                    <!-- Chart Type Toggle (Area vs Bar) -->
                                    <div class="inline-flex p-0.5 rounded-xl bg-wukirsari-sage border border-wukirsari-border/70 text-xs shrink-0">
                                        <button type="button" role="tab" aria-label="Grafik garis" onclick="setChartType('line')" id="btnTypeLine" class="btn-icon rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center" title="Tampilan Garis Area">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M4 17h16"/></svg>
                                        </button>
                                        <button type="button" role="tab" aria-label="Grafik batang" onclick="setChartType('bar')" id="btnTypeBar" class="btn-icon rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer inline-flex items-center justify-center" title="Tampilan Grafik Batang">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Canvas Chart Container -->
                        <div class="relative w-full h-[225px]">
                            <canvas id="chartOmzetBooking"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Status Pembayaran (lg:col-span-3) - Side-by-side Donut & Legend -->
                <div class="lg:col-span-3 bg-white p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            
                            <h2 class="text-sm font-bold text-merapiText-primary">Status Pembayaran</h2>
                        </div>

                        <!-- Side by Side: Donut on Left, Legend on Right -->
                        <div class="flex items-center justify-between gap-3 my-3">
                            <!-- Donut with Center Text Overlay -->
                            <div class="relative w-[125px] h-[125px] shrink-0 flex items-center justify-center">
                                <canvas id="chartPaymentStatus"></canvas>
                                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                    <span class="text-xl font-black text-merapiText-primary leading-none">{{ $paidPercentage }}%</span>
                                    <span class="text-xs font-semibold text-merapiText-secondary mt-1">Berhasil</span>
                                </div>
                            </div>

                            <!-- Legend List on Right -->
                            <div class="flex-1 space-y-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981] shrink-0"></span>
                                    <span class="text-merapiText-secondary font-medium text-xs">Berhasil</span>
                                    <span class="font-bold text-merapiText-primary ml-auto text-xs">{{ $paidPercentage }}%</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] shrink-0"></span>
                                    <span class="text-merapiText-secondary font-medium text-xs">Menunggu</span>
                                    <span class="font-bold text-merapiText-primary ml-auto text-xs">{{ $pendingPercentage }}%</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#F87171] shrink-0"></span>
                                    <span class="text-merapiText-secondary font-medium text-xs">Gagal</span>
                                    <span class="font-bold text-merapiText-primary ml-auto text-xs">{{ $cancelPercentage }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Armada Jeep (lg:col-span-3) - Side-by-side Donut & Legend + Total Box -->
                <div class="lg:col-span-3 bg-white p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                
                                <h2 class="text-sm font-bold text-merapiText-primary">Armada Jeep</h2>
                            </div>
                            <a href="{{ route('admin.armada') }}" class="min-h-10 sm:min-h-0 text-xs font-semibold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1">
                                <span>Lihat Detail</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                            </a>
                        </div>

                        <!-- Side by Side: Donut on Left, Legend on Right -->
                        <div class="flex items-center justify-between gap-3 my-2">
                            <!-- Donut with Center Car Icon -->
                            <div class="relative w-[125px] h-[125px] shrink-0 flex items-center justify-center">
                                <canvas id="chartJeepFleet"></canvas>
                                <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                    <div class="w-7 h-7 rounded-full bg-wukirsari-sage flex items-center justify-center text-merapiText-primary">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.85 7h10.29l1.04 3H5.81l1.04-3zM19 17H5v-4.66l.12-.34h13.77l.11.34V17z"/><circle cx="7.5" cy="14.5" r="1.5"/><circle cx="16.5" cy="14.5" r="1.5"/></svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Legend List on Right -->
                            <div class="flex-1 space-y-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981] shrink-0"></span>
                                    <span class="text-merapiText-secondary font-medium text-xs">Tersedia</span>
                                    <span class="font-bold text-merapiText-primary ml-auto text-xs">{{ $readyJeepsCount }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] shrink-0"></span>
                                    <span class="text-merapiText-secondary font-medium text-xs">Digunakan</span>
                                    <span class="font-bold text-merapiText-primary ml-auto text-xs">{{ $onTripJeepsCount }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#94A3B8] shrink-0"></span>
                                    <span class="text-merapiText-secondary font-medium text-xs">Tidak Tersedia</span>
                                    <span class="font-bold text-merapiText-primary ml-auto text-xs">{{ $maintenanceJeepsCount }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Total Armada Box (Persis Mockup Hijau Mint Bawah) -->
                        <div class="mt-2.5 p-2.5 rounded-xl bg-[#EBF7EE] border border-[#D1EED7] flex items-center gap-2.5">
                            
                            <div class="min-w-0 flex-1">
                                <span class="block text-xs font-bold text-emerald-950 leading-tight">Total Armada: {{ $totalJeepsCount }} Jeep ({{ $readyJeepsCount + $onTripJeepsCount }} Unit Aktif)</span>
                                
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ROW 3: 2 COLUMNS (Daftar Booking Terbaru & Aktivitas Terbaru) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                
                <!-- Left: Daftar Booking Terbaru (lg:col-span-8) -->
                <div class="lg:col-span-8 min-w-0">
                    <x-admin.table title="Daftar Booking Terbaru" table-class="w-full text-left text-xs min-w-[640px]">
                        <x-slot:headerActions>
                            <a href="{{ route('admin.bookings') }}" class="min-h-10 sm:min-h-0 text-xs font-semibold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1">
                                <span>Lihat Semua</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                            </a>
                        </x-slot:headerActions>

                        <x-slot:mobile>
                            @forelse($recentBookings as $rb)
                            @php
                                $rbCardDetail = [
                                    'id' => $rb->id,
                                    'booking_code' => $rb->booking_code,
                                    'customer_name' => $rb->customer_name,
                                    'customer_phone' => $rb->customer_phone,
                                    'customer_email' => $rb->customer_email ?? '-',
                                    'package_name' => $rb->package?->name ?? 'Paket Jeep',
                                    'trip_date' => $rb->trip_date ? $rb->trip_date->translatedFormat('d F Y') : '-',
                                    'slot_label' => ($rb->slot?->start_time ?? '09:00') . ' - ' . ($rb->slot?->end_time ?? '11:00') . ' WIB',
                                    'jeep_quantity' => $rb->jeep_quantity,
                                    'passenger_count' => $rb->passenger_count,
                                    'is_pickup' => strtolower((string)$rb->arrival_type) === 'pickup',
                                    'arrival_type' => strtolower((string)$rb->arrival_type) === 'pickup' ? 'Jemput di Hotel / Alamat' : 'Datang Sendiri ke Basecamp',
                                    'pickup_zone' => $rb->pickupZone?->name ?? ($rb->pickup_distance_km ? 'Antar-Jemput (' . number_format($rb->pickup_distance_km, 1) . ' km)' : 'Layanan Antar-Jemput'),
                                    'pickup_address' => $rb->pickup_address ?? '-',
                                    'payment_mode' => $rb->payment_mode === 'DP' ? 'Uang Muka (DP 30%)' : 'Pembayaran Penuh (100%)',
                                    'payment_channel' => $rb->payment_channel,
                                    'package_subtotal' => number_format($rb->package_subtotal, 0, ',', '.'),
                                    'pickup_fee' => number_format($rb->pickup_fee, 0, ',', '.'),
                                    'maps_link' => ($rb->pickup_address && $rb->pickup_address !== '-') ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($rb->pickup_address) : null,
                                    'total_amount' => number_format($rb->total_amount, 0, ',', '.'),
                                    'paid_amount' => number_format($rb->paid_amount, 0, ',', '.'),
                                    'remaining_amount' => number_format($rb->remaining_amount, 0, ',', '.'),
                                    'booking_status' => $rb->booking_status,
                                    'created_at' => $rb->created_at ? $rb->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                                    'jeep_name' => $rb->assignments->first()?->jeep?->model_name ?? 'Belum Ditugaskan',
                                    'driver_name' => $rb->assignments->first()?->driver?->full_name ?? 'Dialokasikan Otomatis',
                                    'customer_notes' => $rb->customer_notes ?? '',
                                ];
                                $statusMap = [
                                    'FULL_PAID' => ['Dikonfirmasi', 'bg-emerald-100 text-emerald-800'],
                                    'DP_PAID' => ['Dikonfirmasi (DP)', 'bg-emerald-100 text-emerald-800'],
                                    'WAITING_CONFIRMATION' => ['Menunggu Verifikasi', 'bg-blue-100 text-blue-800'],
                                    'COMPLETED' => ['Selesai', 'bg-emerald-100 text-emerald-800'],
                                    'CANCELLED' => ['Dibatalkan', 'bg-rose-100 text-rose-800'],
                                ];
                                [$statusLabel, $statusClass] = $statusMap[$rb->booking_status] ?? ['Menunggu Pembayaran', 'bg-amber-100 text-amber-900'];
                            @endphp
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-display tabular-nums tracking-wide font-bold text-sm text-merapiText-primary whitespace-nowrap">{{ $rb->booking_code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $statusClass }}">{{ $statusLabel }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 flex-wrap text-sm font-semibold text-merapiText-primary">
                                    <span>{{ $rb->customer_name }}</span>
                                    @if(strtolower((string)$rb->arrival_type) === 'pickup')
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">Pickup</span>
                                    @endif
                                </div>
                                <div class="flex items-end justify-between gap-2 pt-0.5">
                                    <div class="text-xs text-merapiText-secondary space-y-0.5 min-w-0">
                                        <div class="font-medium text-merapiText-primary">Paket: {{ $rb->package?->name ?? 'Paket' }}</div>
                                        <div class="tabular-nums">Tanggal: {{ $rb->trip_date ? $rb->trip_date->translatedFormat('d M Y') : '-' }} &bull; {{ $rb->slot?->start_time ?? '09.00' }}</div>
                                    </div>
                                    <button type="button" data-booking='@json($rbCardDetail)' onclick="openBookingDetailModal(this)" class="btn-icon shrink-0 inline-flex items-center justify-center rounded-xl border border-wukirsari-border bg-white hover:bg-emerald-50 hover:border-emerald-300 text-merapiText-secondary hover:text-emerald-700 shadow-2xs transition-all cursor-pointer" title="Lihat Detail Pesanan" aria-label="Lihat detail {{ $rb->booking_code }}">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            @empty
                            <div class="py-10 px-4 text-center text-merapiText-muted">
                                <p class="text-xs font-semibold text-merapiText-secondary">Belum ada booking terbaru</p>
                                <p class="text-xs text-merapiText-muted mt-0.5">Semua reservasi booking yang masuk akan ditampilkan di sini.</p>
                            </div>
                            @endforelse
                        </x-slot:mobile>

                        <x-slot:head>
                            <tr>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Aksi</th>
                                <th class="py-3 px-4">Kode Booking</th>
                                <th class="py-3 px-4">Nama Pemesan</th>
                                <th class="py-3 px-4">Paket Wisata</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Status</th>
                            </tr>
                        </x-slot:head>
                                    @forelse($recentBookings as $rb)
                                    @php
                                        $rbDetail = [
                                            'id' => $rb->id,
                                            'booking_code' => $rb->booking_code,
                                            'customer_name' => $rb->customer_name,
                                            'customer_phone' => $rb->customer_phone,
                                            'customer_email' => $rb->customer_email ?? '-',
                                            'package_name' => $rb->package?->name ?? 'Paket Jeep',
                                            'trip_date' => $rb->trip_date ? $rb->trip_date->translatedFormat('d F Y') : '-',
                                            'slot_label' => ($rb->slot?->start_time ?? '09:00') . ' - ' . ($rb->slot?->end_time ?? '11:00') . ' WIB',
                                            'jeep_quantity' => $rb->jeep_quantity,
                                            'passenger_count' => $rb->passenger_count,
                                            'is_pickup' => strtolower((string)$rb->arrival_type) === 'pickup',
                                            'arrival_type' => strtolower((string)$rb->arrival_type) === 'pickup' ? 'Jemput di Hotel / Alamat' : 'Datang Sendiri ke Basecamp',
                                            'pickup_zone' => $rb->pickupZone?->name ?? ($rb->pickup_distance_km ? 'Antar-Jemput (' . number_format($rb->pickup_distance_km, 1) . ' km)' : 'Layanan Antar-Jemput'),
                                            'pickup_address' => $rb->pickup_address ?? '-',
                                            'payment_mode' => $rb->payment_mode === 'DP' ? 'Uang Muka (DP 30%)' : 'Pembayaran Penuh (100%)',
                                            'payment_channel' => $rb->payment_channel,
                                            'package_subtotal' => number_format($rb->package_subtotal, 0, ',', '.'),
                                            'pickup_fee' => number_format($rb->pickup_fee, 0, ',', '.'),
                                            'maps_link' => ($rb->pickup_address && $rb->pickup_address !== '-') ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($rb->pickup_address) : null,
                                            'total_amount' => number_format($rb->total_amount, 0, ',', '.'),
                                            'paid_amount' => number_format($rb->paid_amount, 0, ',', '.'),
                                            'remaining_amount' => number_format($rb->remaining_amount, 0, ',', '.'),
                                            'booking_status' => $rb->booking_status,
                                            'created_at' => $rb->created_at ? $rb->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                                            'jeep_name' => $rb->assignments->first()?->jeep?->model_name ?? 'Belum Ditugaskan',
                                            'driver_name' => $rb->assignments->first()?->driver?->full_name ?? 'Dialokasikan Otomatis',
                                            'customer_notes' => $rb->customer_notes ?? '',
                                        ];
                                    @endphp
                                    <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                                        <td class="py-3 px-4 text-center">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <button type="button" data-booking='@json($rbDetail)' onclick="openBookingDetailModal(this)" class="btn-icon inline-flex items-center justify-center rounded-xl border border-wukirsari-border bg-white hover:bg-emerald-50 hover:border-emerald-300 text-merapiText-secondary hover:text-emerald-700 shadow-2xs transition-all cursor-pointer" title="Lihat Detail Pesanan" aria-label="Lihat detail {{ $rb->booking_code }}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 font-display tabular-nums tracking-wide font-bold text-merapiText-primary">
                                            {{ $rb->booking_code }}
                                        </td>
                                        <td class="py-3 px-4 font-semibold text-merapiText-primary">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span>{{ $rb->customer_name }}</span>
                                                @if(strtolower((string)$rb->arrival_type) === 'pickup')
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200" title="{{ $rb->pickup_address }}">
                                                    <svg class="w-2.5 h-2.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                    Pickup
                                                </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-merapiText-secondary">
                                            {{ $rb->package?->name ?? 'Paket' }}
                                        </td>
                                        <td class="py-3 px-4 text-merapiText-secondary text-xs">
                                            {{ $rb->trip_date ? $rb->trip_date->translatedFormat('d M Y') : '-' }} &bull; {{ $rb->slot?->start_time ?? '09.00' }}
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($rb->booking_status === 'FULL_PAID')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                Dikonfirmasi
                                            </span>
                                            @elseif($rb->booking_status === 'DP_PAID')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                Dikonfirmasi (DP)
                                            </span>
                                            @elseif($rb->booking_status === 'WAITING_CONFIRMATION')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                                Menunggu Verifikasi
                                            </span>
                                            @elseif($rb->booking_status === 'COMPLETED')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                Selesai
                                            </span>
                                            @elseif($rb->booking_status === 'CANCELLED')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                                Dibatalkan
                                            </span>
                                            @else
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900">
                                                Menunggu Pembayaran
                                            </span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="py-12 text-center">
                                            <div class="flex flex-col items-center justify-center text-merapiText-muted">
                                                <svg class="w-8 h-8 mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                                </svg>
                                                <p class="text-xs font-semibold text-merapiText-secondary">Belum ada booking terbaru</p>
                                                <p class="text-xs text-merapiText-muted mt-0.5">Semua reservasi booking yang masuk akan ditampilkan di sini.</p>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforelse
                    </x-admin.table>
                </div>

                <!-- Right: Aktivitas Terbaru Timeline (lg:col-span-4) -->
                <div class="lg:col-span-4 bg-white rounded-2xl border border-wukirsari-border/80 shadow-xs p-5 sm:p-6 flex flex-col justify-between">
                    <div>
                        <!-- Header -->
                        <div class="flex items-center justify-between mb-5">
                            <div class="flex items-center gap-2">
                                
                                <h2 class="text-sm font-bold text-merapiText-primary">Aktivitas Terbaru</h2>
                            </div>
                            <a href="{{ route('admin.notifications') }}" class="min-h-10 sm:min-h-0 text-xs font-semibold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1">
                                <span>Lihat Semua</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                            </a>
                        </div>

                        <!-- Connected Vertical Timeline (Matching Reference) -->
                        <div class="space-y-4">
                            @forelse($recentActivities->take(4) as $act)
                            @php
                                $actIconMap = [
                                    'BOOKING_NEW'       => ['icon' => 'calendar', 'badge' => 'bg-emerald-100 text-emerald-800'],
                                    'PAYMENT_SUCCESS'   => ['icon' => 'cash',     'badge' => 'bg-sky-100 text-sky-800'],
                                    'BOOKING_CANCELLED' => ['icon' => 'x-mark',   'badge' => 'bg-rose-100 text-rose-800'],
                                    'SCHEDULE_FULL'     => ['icon' => 'clock',    'badge' => 'bg-amber-100 text-amber-800'],
                                    'AUTO_ASSIGN'       => ['icon' => 'car',      'badge' => 'bg-emerald-100 text-emerald-800'],
                                    'NOTIFICATION_WA'   => ['icon' => 'whatsapp', 'badge' => 'bg-emerald-100 text-emerald-800'],
                                ];
                                $actMeta = $actIconMap[$act->type] ?? ['icon' => 'bell', 'badge' => 'bg-wukirsari-sage text-wukirsari-primary'];
                                $actCleanTitle = \App\Models\ActivityLog::cleanTitle($act->title);
                            @endphp
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                    <span class="w-7 h-7 rounded-lg {{ $actMeta['badge'] }} flex items-center justify-center shrink-0 mt-0.5">
                                        <x-icon :name="$actMeta['icon']" class="w-3.5 h-3.5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-xs font-bold text-merapiText-primary leading-snug">{{ $actCleanTitle }}</span>
                                        <p class="text-xs text-merapiText-secondary line-clamp-2 mt-0.5">{{ $act->message }}</p>
                                    </div>
                                </div>
                                <span class="text-xs text-merapiText-muted shrink-0 font-medium whitespace-nowrap">
                                    {{ \App\Models\ActivityLog::relativeTime($act->created_at) }}
                                </span>
                            </div>
                            @empty
                            <div class="py-8 text-center text-merapiText-muted">
                                <svg class="w-7 h-7 mx-auto mb-1.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <p class="text-xs font-semibold text-merapiText-secondary">Belum ada aktivitas terbaru</p>
                                <p class="text-xs text-merapiText-muted mt-0.5">Aktivitas reservasi dan sistem akan muncul di sini.</p>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            <div id="modalBookingDetail" role="dialog" aria-modal="true" aria-labelledby="detail_booking_code" onclick="if(event.target === this) closeBookingDetailModal()" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 sm:p-6 hidden transition-opacity duration-200">
                <div class="bg-white rounded-2xl max-w-xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-wukirsari-border overflow-hidden text-merapiText-primary">
                    
                    <div class="px-6 py-4 border-b border-wukirsari-border flex items-center justify-between bg-white shrink-0">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs text-merapiText-muted font-medium">Reservasi</span>
                                <span id="detail_booking_code" class="font-display tabular-nums tracking-wide font-bold text-merapiText-primary text-base"></span>
                                <button type="button" onclick="copyDetailText('detail_booking_code', this)" class="w-10 h-10 sm:w-7 sm:h-7 rounded-lg inline-flex items-center justify-center text-merapiText-muted hover:text-emerald-700 transition cursor-pointer" title="Salin Kode" aria-label="Salin kode booking">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                                <span id="detail_status_badge"></span>
                            </div>
                            <p id="detail_created_at" class="text-xs text-merapiText-muted mt-0.5"></p>
                        </div>
                        <button type="button" onclick="closeBookingDetailModal()" class="btn-icon rounded-lg hover:bg-wukirsari-sage text-merapiText-muted hover:text-merapiText-secondary inline-flex items-center justify-center transition cursor-pointer shrink-0" aria-label="Tutup Modal">
                            <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                        </button>
                    </div>

                    <!-- Modal Body (Bersih, Berjarak Nyaman, Mudah Dipindai) -->
                    <div class="p-6 space-y-5 overflow-y-auto">

                        <!-- 1. Kontak & Pemesan -->
                        <div>
                            <h4 class="text-xs font-bold text-merapiText-muted uppercase tracking-wider mb-2">Informasi Pemesan</h4>
                            <div class="bg-wukirsari-cream/70 rounded-xl p-3.5 border border-wukirsari-border space-y-2">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <div>
                                        <span id="detail_customer_name" class="font-bold text-merapiText-primary text-sm sm:text-base block"></span>
                                        <span id="detail_customer_email" class="text-xs text-merapiText-secondary block"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span id="detail_customer_phone" class="font-display tabular-nums tracking-wide text-xs font-semibold text-merapiText-primary bg-white px-2.5 py-1 rounded-lg border border-wukirsari-border"></span>
                                        <button type="button" onclick="copyDetailText('detail_customer_phone', this)" class="w-10 h-10 sm:w-7 sm:h-7 rounded-lg inline-flex items-center justify-center text-merapiText-muted hover:text-emerald-700 text-xs transition cursor-pointer" title="Salin HP" aria-label="Salin nomor WhatsApp">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        </button>
                                        <a id="btnQuickWa" href="#" target="_blank" class="btn-sm inline-flex items-center justify-center gap-1.5 min-w-10 sm:min-w-0 px-3 rounded-xl bg-emerald-700 hover:bg-emerald-700 text-white transition">
                                            <span>WhatsApp</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- Catatan Wisatawan (Hanya tampil jika ada) -->
                                <div id="detail_notes_container" class="pt-2 border-t border-wukirsari-border/60 hidden">
                                    <span class="text-xs text-amber-800 font-bold block uppercase tracking-wider">Catatan Pemesan:</span>
                                    <p id="detail_customer_notes" class="text-xs text-merapiText-primary italic mt-0.5"></p>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Jadwal & Penugasan Armada -->
                        <div>
                            <h4 class="text-xs font-bold text-merapiText-muted uppercase tracking-wider mb-2">Trip & Armada</h4>
                            <div class="border border-wukirsari-border rounded-xl overflow-hidden divide-y divide-wukirsari-border text-xs">
                                <div class="flex items-center justify-between p-3 bg-white">
                                    <span class="text-merapiText-muted font-medium">Paket Wisata</span>
                                    <span id="detail_package_name" class="font-bold text-merapiText-primary text-right"></span>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-wukirsari-cream/50">
                                    <span class="text-merapiText-muted font-medium">Jadwal & Sesi</span>
                                    <div class="text-right">
                                        <span id="detail_trip_date" class="font-semibold text-merapiText-primary block"></span>
                                        <span id="detail_slot_label" class="text-xs text-merapiText-secondary block"></span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-white">
                                    <span class="text-merapiText-muted font-medium">Armada & Kapasitas</span>
                                    <span id="detail_armada_pax" class="font-medium text-merapiText-primary text-right"></span>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-wukirsari-cream/50">
                                    <span class="text-merapiText-muted font-medium">Armada Jeep Ditugaskan</span>
                                    <span id="detail_jeep_name" class="font-semibold text-merapiText-primary text-right"></span>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-white">
                                    <span class="text-merapiText-muted font-medium">Driver Paguyuban</span>
                                    <span id="detail_driver_name" class="font-bold text-emerald-800 text-right"></span>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Titik Kumpul / Kedatangan -->
                        <div>
                            <h4 class="text-xs font-bold text-merapiText-muted uppercase tracking-wider mb-2">Lokasi Kedatangan</h4>
                            <span id="detail_arrival_type" class="hidden"></span>

                            <!-- Kondisi A: Antar-Jemput -->
                            <div id="detail_pickup_container" class="hidden p-3.5 bg-amber-50/70 rounded-xl border border-amber-200/80 text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-amber-950">Layanan Antar-Jemput (Pickup Hotel / Alamat)</span>
                                    <a id="detail_pickup_maps_btn" href="#" target="_blank" rel="noopener noreferrer" class="hidden font-semibold text-emerald-700 hover:text-emerald-900 text-xs hover:underline">
                                        <span class="inline-flex items-center gap-1">Buka Google Maps <x-icon name="arrow-right" class="w-3 h-3 shrink-0" /></span>
                                    </a>
                                </div>
                                <p class="text-merapiText-primary">
                                    <strong id="detail_pickup_zone" class="text-merapiText-primary font-semibold"></strong> &bull; <span id="detail_pickup_address"></span>
                                </p>
                            </div>

                            <!-- Kondisi B: Datang Sendiri ke Basecamp -->
                            <div id="detail_basecamp_container" class="hidden p-3.5 bg-wukirsari-cream rounded-xl border border-wukirsari-border text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-merapiText-primary">Datang Sendiri ke Basecamp Paguyuban</span>
                                    <a href="https://maps.google.com/?q=Basecamp+Jeep+Wukirsari+Adventure+Cangkringan+Sleman" target="_blank" rel="noopener noreferrer" class="font-semibold text-emerald-700 hover:text-emerald-900 text-xs hover:underline">
                                        <span class="inline-flex items-center gap-1">Buka Rute Basecamp <x-icon name="arrow-right" class="w-3 h-3 shrink-0" /></span>
                                    </a>
                                </div>
                                <p class="text-merapiText-secondary">
                                    Basecamp Jeep Wukirsari: Dusun Pusung, Wukirsari, Cangkringan, Sleman. Wisatawan berkumpul langsung di meeting point.
                                </p>
                            </div>
                        </div>

                        <!-- 4. Rincian Tagihan & Kasir Loket -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="text-xs font-bold text-merapiText-muted uppercase tracking-wider">Pembayaran & Status Kasir</h4>
                                <span id="detail_payment_mode_badge" class="text-xs font-medium text-merapiText-secondary"></span>
                            </div>
                            
                            <div class="border border-wukirsari-border rounded-xl overflow-hidden divide-y divide-wukirsari-border text-xs">
                                <div class="flex justify-between p-3 bg-white">
                                    <span class="text-merapiText-muted font-medium">Biaya Paket</span>
                                    <span id="detail_package_subtotal" class="font-medium text-merapiText-primary"></span>
                                </div>
                                <div class="flex justify-between p-3 bg-white">
                                    <span class="text-merapiText-muted font-medium">Biaya Antar-Jemput</span>
                                    <span id="detail_pickup_fee" class="font-medium text-merapiText-primary"></span>
                                </div>
                                <div class="flex justify-between p-3 bg-wukirsari-cream/70 font-semibold">
                                    <span class="text-merapiText-primary">Total Tagihan</span>
                                    <span id="detail_total_amount" class="text-merapiText-primary text-sm font-bold"></span>
                                </div>
                                <div class="flex justify-between p-3 bg-white items-center">
                                    <span class="text-merapiText-secondary font-medium">Metode / Saluran Bayar</span>
                                    <span id="detail_payment_channel" class="font-bold text-merapiText-primary text-xs bg-wukirsari-sage px-2.5 py-1 rounded-lg border border-wukirsari-border"></span>
                                </div>
                                <div class="flex justify-between p-3 bg-emerald-50/40">
                                    <span class="text-emerald-800 font-medium">Telah Dibayar (Transfer)</span>
                                    <span id="detail_paid_amount" class="text-emerald-700 font-bold text-sm"></span>
                                </div>
                                <div id="detail_remaining_box" class="flex justify-between p-3.5 items-center">
                                    <div>
                                        <span id="detail_remaining_label" class="block font-bold"></span>
                                        <span id="detail_remaining_sublabel" class="text-xs block mt-0.5"></span>
                                    </div>
                                    <span id="detail_remaining_amount" class="text-base font-extrabold"></span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Footer: Bersih & Fungsional -->
                    <div class="px-6 py-3.5 border-t border-wukirsari-border bg-wukirsari-cream/50 flex items-center justify-between shrink-0">
                        <a id="btnWhatsappCustomer" href="#" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-700 text-white font-medium text-xs transition">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                            <span>Hubungi via WhatsApp</span>
                        </a>
                        <button type="button" onclick="closeBookingDetailModal()" class="px-4 py-2 rounded-lg border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-primary font-medium text-xs transition cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>

            <!-- SCRIPTS: DETAIL MODAL, DROPDOWN, & CHART.JS INITIALIZATION -->
            <script>
                // Salin teks ke clipboard helper
                function copyDetailText(elementId, btn) {
                    const el = document.getElementById(elementId);
                    if (!el) return;
                    const text = el.textContent || el.innerText;
                    if (!navigator.clipboard) {
                        return;
                    }
                    navigator.clipboard.writeText(text.trim()).then(() => {
                        const originalHtml = btn.innerHTML;
                        btn.innerHTML = '<svg class="w-3.5 h-3.5 text-emerald-700 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>';
                        btn.classList.add('text-emerald-700');
                        setTimeout(() => {
                            btn.innerHTML = originalHtml;
                            btn.classList.remove('text-emerald-700');
                        }, 1400);
                    }).catch(err => {
                        console.error('Failed to copy:', err);
                    });
                }

                // 1. Modal Booking Detail
                function openBookingDetailModal(source) {
                    let data;
                    try {
                        if (source instanceof HTMLElement) {
                            data = JSON.parse(source.getAttribute('data-booking'));
                        } else if (typeof source === 'string') {
                            data = JSON.parse(source);
                        } else {
                            data = source;
                        }
                    } catch (e) {
                        console.error('Error parsing booking detail data:', e);
                        return;
                    }

                    // Identitas Pemesan
                    document.getElementById('detail_booking_code').textContent = data.booking_code;
                    document.getElementById('detail_customer_name').textContent = data.customer_name;
                    document.getElementById('detail_customer_phone').textContent = data.customer_phone;
                    document.getElementById('detail_customer_email').textContent = (data.customer_email && data.customer_email !== '-') ? data.customer_email : 'Tidak ada email';
                    document.getElementById('detail_created_at').textContent = 'Dipesan pada ' + (data.created_at || '-');

                    const initialEl = document.getElementById('detail_customer_initial');
                    if (initialEl) {
                        initialEl.textContent = (data.customer_name || 'W').trim().charAt(0).toUpperCase();
                    }

                    // Catatan Khusus Wisatawan
                    const notesContainer = document.getElementById('detail_notes_container');
                    if (notesContainer) {
                        if (data.customer_notes && data.customer_notes.trim() !== '' && data.customer_notes !== '-') {
                            notesContainer.classList.remove('hidden');
                            document.getElementById('detail_customer_notes').textContent = '"' + data.customer_notes + '"';
                        } else {
                            notesContainer.classList.add('hidden');
                        }
                    }

                    // Paket & Jadwal Pelaksanaan
                    document.getElementById('detail_package_name').textContent = data.package_name;
                    document.getElementById('detail_trip_date').textContent = data.trip_date;
                    document.getElementById('detail_slot_label').textContent = data.slot_label;
                    document.getElementById('detail_armada_pax').textContent = (data.jeep_quantity || 1) + ' Unit Jeep • ' + (data.passenger_count || 4) + ' Orang Penumpang';
                    document.getElementById('detail_jeep_name').textContent = data.jeep_name || 'Belum Ditugaskan';
                    document.getElementById('detail_driver_name').textContent = data.driver_name || 'Dialokasikan Otomatis';

                    // Logistik Kedatangan (Basecamp vs Pickup)
                    const isPickup = Boolean(data.is_pickup);
                    const pickupContainer = document.getElementById('detail_pickup_container');
                    const basecampContainer = document.getElementById('detail_basecamp_container');
                    const mapsBtn = document.getElementById('detail_pickup_maps_btn');

                    if (isPickup) {
                        if (pickupContainer) pickupContainer.classList.remove('hidden');
                        if (basecampContainer) basecampContainer.classList.add('hidden');

                        const zoneEl = document.getElementById('detail_pickup_zone');
                        if (zoneEl) zoneEl.textContent = data.pickup_zone || 'Layanan Antar-Jemput';

                        const addrEl = document.getElementById('detail_pickup_address');
                        if (addrEl) addrEl.textContent = (data.pickup_address && data.pickup_address !== '-') ? data.pickup_address : 'Alamat hotel / villa belum diisi';

                        if (mapsBtn) {
                            if (data.maps_link) {
                                mapsBtn.href = data.maps_link;
                                mapsBtn.classList.remove('hidden');
                            } else {
                                mapsBtn.classList.add('hidden');
                            }
                        }
                    } else {
                        if (pickupContainer) pickupContainer.classList.add('hidden');
                        if (basecampContainer) basecampContainer.classList.remove('hidden');
                    }

                    // Rincian Pembayaran & Status Kasir
                    const modeBadge = document.getElementById('detail_payment_mode_badge');
                    if (modeBadge) {
                        modeBadge.textContent = data.payment_mode || 'Pembayaran Penuh';
                    }
                    document.getElementById('detail_package_subtotal').textContent = 'Rp ' + (data.package_subtotal || '0');
                    document.getElementById('detail_pickup_fee').textContent = 'Rp ' + (data.pickup_fee || '0');
                    document.getElementById('detail_total_amount').textContent = 'Rp ' + (data.total_amount || '0');
                    document.getElementById('detail_paid_amount').textContent = 'Rp ' + (data.paid_amount || '0');
                    const channelEl = document.getElementById('detail_payment_channel');
                    if (channelEl) {
                        channelEl.textContent = data.payment_channel || 'Transfer Bank / Midtrans';
                    }

                    // Card Sisa Pelunasan di Loket
                    const remainingBox = document.getElementById('detail_remaining_box');
                    const remainingLabel = document.getElementById('detail_remaining_label');
                    const remainingAmount = document.getElementById('detail_remaining_amount');
                    const remainingSublabel = document.getElementById('detail_remaining_sublabel');

                    const cleanRemaining = String(data.remaining_amount || '').replace(/[^0-9]/g, '');
                    const isFullyPaid = cleanRemaining === '0' || cleanRemaining === '' || data.booking_status === 'FULL_PAID';

                    if (isFullyPaid) {
                        if (remainingBox) {
                            remainingBox.className = 'flex justify-between p-3.5 items-center bg-emerald-50 text-emerald-950 border-t border-emerald-100';
                        }
                        if (remainingLabel) {
                            remainingLabel.className = 'block font-bold text-xs text-emerald-900';
                            remainingLabel.textContent = 'Sisa Pelunasan di Loket';
                        }
                        if (remainingAmount) {
                            remainingAmount.className = 'text-base font-black text-emerald-700';
                            remainingAmount.textContent = 'Rp 0';
                        }
                        if (remainingSublabel) {
                            remainingSublabel.className = 'text-xs text-emerald-700 block mt-0.5';
                            remainingSublabel.textContent = 'Lunas 100% (Tidak ada tagihan loket)';
                        }
                    } else {
                        if (remainingBox) {
                            remainingBox.className = 'flex justify-between p-3.5 items-center bg-rose-50 text-rose-950 border-t border-rose-200';
                        }
                        if (remainingLabel) {
                            remainingLabel.className = 'block font-bold text-xs text-rose-900';
                            remainingLabel.textContent = 'Sisa Wajib Ditagih di Loket';
                        }
                        if (remainingAmount) {
                            remainingAmount.className = 'text-base font-black text-rose-700';
                            remainingAmount.textContent = 'Rp ' + data.remaining_amount;
                        }
                        if (remainingSublabel) {
                            remainingSublabel.className = 'text-xs text-rose-700 block mt-0.5 font-medium';
                            remainingSublabel.textContent = 'Wajib ditagih sebelum tour berangkat';
                        }
                    }

                    // Status Badge
                    const badgeContainer = document.getElementById('detail_status_badge');
                    if (badgeContainer) {
                        if (data.booking_status === 'FULL_PAID') {
                            badgeContainer.innerHTML = '<span class="px-2 py-0.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Lunas 100%</span>';
                        } else if (data.booking_status === 'DP_PAID') {
                            badgeContainer.innerHTML = '<span class="px-2 py-0.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">DP Terbayar</span>';
                        } else if (data.booking_status === 'COMPLETED') {
                            badgeContainer.innerHTML = '<span class="px-2 py-0.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">Trip Selesai</span>';
                        } else if (data.booking_status === 'CANCELLED') {
                            badgeContainer.innerHTML = '<span class="px-2 py-0.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">Dibatalkan</span>';
                        } else {
                            badgeContainer.innerHTML = '<span class="px-2 py-0.5 rounded-lg text-xs font-semibold bg-wukirsari-sage text-merapiText-primary border border-wukirsari-border">Menunggu</span>';
                        }
                    }

                    // Tombol Hubungi WhatsApp
                    const waBtn = document.getElementById('btnWhatsappCustomer');
                    const quickWaBtn = document.getElementById('btnQuickWa');
                    let phone = (data.customer_phone || '').replace(/[^0-9]/g, '');
                    if (phone.startsWith('0')) {
                        phone = '62' + phone.substring(1);
                    }
                    if (phone) {
                        const waUrl = 'https://wa.me/' + phone + '?text=' + encodeURIComponent('Halo Kak ' + data.customer_name + ', kami dari Paguyuban Jeep Wukirsari Adventure mengenai reservasi Anda dengan kode booking: ' + data.booking_code);
                        if (waBtn) {
                            waBtn.href = waUrl;
                            waBtn.classList.remove('hidden');
                        }
                        if (quickWaBtn) {
                            quickWaBtn.href = waUrl;
                            quickWaBtn.classList.remove('hidden');
                        }
                    } else {
                        if (waBtn) waBtn.classList.add('hidden');
                        if (quickWaBtn) quickWaBtn.classList.add('hidden');
                    }

                    document.getElementById('modalBookingDetail').classList.remove('hidden');
                }

                function closeBookingDetailModal() {
                    document.getElementById('modalBookingDetail').classList.add('hidden');
                }

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        closeBookingDetailModal();
                    }
                });

                // Notification Dropdown Toggle
                function toggleNotificationDropdown() {
                    const dd = document.getElementById('notificationDropdown');
                    if (dd) {
                        dd.classList.toggle('hidden');
                    }
                }

                document.addEventListener('click', function(e) {
                    const dd = document.getElementById('notificationDropdown');
                    const btn = e.target.closest('[onclick="toggleNotificationDropdown()"]');
                    if (dd && !dd.classList.contains('hidden') && !dd.contains(e.target) && !btn) {
                        dd.classList.add('hidden');
                    }
                });

                // Jam Digital Real-time (Jam, Menit, Detik WIB)
                function updateAdminLiveClock() {
                    const clockEl = document.getElementById('adminLiveClock');
                    if (!clockEl) return;
                    const now = new Date();
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    clockEl.textContent = `${hours}:${minutes}:${seconds} WIB`;
                }
                setInterval(updateAdminLiveClock, 1000);

                // Inisialisasi Chart.js
                document.addEventListener('DOMContentLoaded', function() {
                    const dataEl = document.getElementById('adminDashboardData');
                    let dashboardConfig = {
                        chartDays: ['25 Okt', '26 Okt', '27 Okt', '28 Okt', '29 Okt', '30 Okt', '1 Nov'],
                        chartRevenue: [2200000, 1800000, 1600000, 2400000, 2000000, 2700000, 2100000],
                        chartBookings: [4, 3, 3, 5, 4, 6, 5],
                        paidPercentage: 95,
                        pendingPercentage: 3,
                        cancelPercentage: 2,
                        readyJeepsCount: 13,
                        onTripJeepsCount: 0,
                        maintenanceJeepsCount: 7
                    };

                    if (dataEl && dataEl.textContent) {
                        try {
                            dashboardConfig = Object.assign(dashboardConfig, JSON.parse(dataEl.textContent));
                        } catch (e) {
                            console.error('Error parsing dashboard data:', e);
                        }
                    }

                    // Chart 1: Omzet & Booking (Modern Reactive Area / Bar Chart with Metric & Period Switchers)
                    let mainChart = null;
                    let currentMetric = 'revenue';
                    let currentChartType = 'line';
                    let currentPeriod = '7';

                    function buildOmzetChart() {
                        const ctx = document.getElementById('chartOmzetBooking');
                        if (!ctx) return;

                        if (mainChart) {
                            mainChart.destroy();
                        }

                        const dataPeriod = (dashboardConfig.chartData && dashboardConfig.chartData[currentPeriod])
                            ? dashboardConfig.chartData[currentPeriod]
                            : {
                                days: dashboardConfig.chartDays,
                                revenue: dashboardConfig.chartRevenue,
                                bookings: dashboardConfig.chartBookings
                            };

                        const isRevenue = currentMetric === 'revenue';
                        const isMobileChart = window.innerWidth < 640;
                        const labels = (dataPeriod.days || []).map(l => String(l).replace(/\s+\d{4}$/, '').trim());
                        const values = isRevenue ? dataPeriod.revenue : dataPeriod.bookings;

                        // Create gradient fill for smooth line/area
                        const context2d = ctx.getContext('2d');
                        let bgFill = '#10B981';
                        let borderColor = '#059669';

                        if (currentChartType === 'line') {
                            const gradient = context2d.createLinearGradient(0, 0, 0, 220);
                            if (isRevenue) {
                                gradient.addColorStop(0, 'rgba(5, 150, 105, 0.35)');
                                gradient.addColorStop(0.8, 'rgba(5, 150, 105, 0.05)');
                                gradient.addColorStop(1, 'rgba(5, 150, 105, 0.0)');
                                borderColor = '#059669';
                            } else {
                                gradient.addColorStop(0, 'rgba(2, 132, 199, 0.35)');
                                gradient.addColorStop(0.8, 'rgba(2, 132, 199, 0.05)');
                                gradient.addColorStop(1, 'rgba(2, 132, 199, 0.0)');
                                borderColor = '#0284c7';
                            }
                            bgFill = gradient;
                        } else {
                            bgFill = isRevenue ? '#10B981' : '#0284c7';
                            borderColor = isRevenue ? '#059669' : '#0369a1';
                        }

                        mainChart = new Chart(ctx, {
                            type: currentChartType,
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: isRevenue ? 'Omzet Penjualan' : 'Jumlah Booking',
                                    data: values,
                                    backgroundColor: bgFill,
                                    borderColor: borderColor,
                                    borderWidth: currentChartType === 'line' ? 2.5 : 1,
                                    fill: currentChartType === 'line',
                                    tension: 0.35,
                                    borderRadius: currentChartType === 'bar' ? 8 : 0,
                                    maxBarThickness: currentPeriod === '30' ? 14 : (currentPeriod === '14' ? 24 : 36),
                                    pointRadius: currentChartType === 'line' ? 3.5 : 0,
                                    pointHoverRadius: currentChartType === 'line' ? 6.5 : 0,
                                    pointBackgroundColor: borderColor,
                                    pointBorderColor: '#ffffff',
                                    pointBorderWidth: 2,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    intersect: false,
                                    mode: 'index',
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(15, 30, 18, 0.95)',
                                        titleFont: { size: 12, weight: 'bold' },
                                        bodyFont: { size: 11 },
                                        padding: 10,
                                        cornerRadius: 10,
                                        callbacks: {
                                            label: function(context) {
                                                if (isRevenue) {
                                                    return 'Omzet: Rp ' + context.parsed.y.toLocaleString('id-ID');
                                                }
                                                return 'Reservasi: ' + context.parsed.y + ' Sesi';
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        grid: { display: false },
                                        ticks: {
                                            font: { size: isMobileChart ? 11 : 10 },
                                            color: '#526054',
                                            maxRotation: isMobileChart ? 0 : (currentPeriod === '30' ? 45 : 0),
                                            minRotation: 0,
                                            autoSkip: true,
                                            maxTicksLimit: isMobileChart ? 5 : (currentPeriod === '30' ? 12 : 14)
                                        }
                                    },
                                    y: {
                                        type: 'linear',
                                        beginAtZero: true,
                                        grid: { color: '#f1f5f9' },
                                        ticks: {
                                            font: { size: isMobileChart ? 11 : 10 },
                                            color: '#526054',
                                            maxTicksLimit: isMobileChart ? 5 : 7,
                                            callback: function(val) {
                                                if (isRevenue) {
                                                    if (val >= 1000000) return 'Rp ' + (val / 1000000) + 'jt';
                                                    if (val >= 1000) return 'Rp ' + (val / 1000) + 'rb';
                                                    if (val === 0) return 'Rp 0';
                                                    return val;
                                                }
                                                return Number.isInteger(val) ? (isMobileChart ? val : (val + ' sesi')) : '';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }

                    window.setChartMetric = function(metric) {
                        currentMetric = metric;
                        const btnRev = document.getElementById('btnMetricRevenue');
                        const btnBkg = document.getElementById('btnMetricBookings');
                        const subtitle = document.getElementById('chartSubtitle');

                        if (metric === 'revenue') {
                            btnRev.className = "btn-sm w-full sm:w-auto px-3 rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center";
                            btnBkg.className = "btn-sm w-full sm:w-auto px-3 rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer inline-flex items-center justify-center";
                            if (subtitle) subtitle.textContent = "Statistik omzet penjualan harian";
                        } else {
                            btnBkg.className = "btn-sm w-full sm:w-auto px-3 rounded-xl bg-white text-blue-700 shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center";
                            btnRev.className = "btn-sm w-full sm:w-auto px-3 rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer inline-flex items-center justify-center";
                            if (subtitle) subtitle.textContent = "Statistik volume booking harian";
                        }
                        buildOmzetChart();
                    };

                    window.setChartType = function(type) {
                        currentChartType = type;
                        const btnLine = document.getElementById('btnTypeLine');
                        const btnBar = document.getElementById('btnTypeBar');

                        if (type === 'line') {
                            btnLine.className = "btn-icon rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center";
                            btnBar.className = "btn-icon rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer inline-flex items-center justify-center";
                        } else {
                            btnBar.className = "btn-icon rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center";
                            btnLine.className = "btn-icon rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer inline-flex items-center justify-center";
                        }
                        buildOmzetChart();
                    };

                    window.changeChartPeriod = function(period) {
                        currentPeriod = period;
                        buildOmzetChart();
                    };

                    // Initial build
                    buildOmzetChart();

                    // Chart 2: Status Pembayaran Donut
                    const ctxPayment = document.getElementById('chartPaymentStatus');
                    if (ctxPayment) {
                        new Chart(ctxPayment, {
                            type: 'doughnut',
                            data: {
                                labels: ['Berhasil', 'Menunggu', 'Gagal/Batal'],
                                datasets: [{
                                    data: [
                                        dashboardConfig.paidPercentage,
                                        dashboardConfig.pendingPercentage,
                                        dashboardConfig.cancelPercentage
                                    ],
                                    backgroundColor: ['#10B981', '#F59E0B', '#F87171'],
                                    borderWidth: 0,
                                    hoverOffset: 4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '76%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: function(context) {
                                                return ' ' + context.label + ': ' + context.parsed + '%';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }

                    // Chart 3: Armada Jeep Donut
                    const ctxJeep = document.getElementById('chartJeepFleet');
                    if (ctxJeep) {
                        new Chart(ctxJeep, {
                            type: 'doughnut',
                            data: {
                                labels: ['Tersedia', 'Digunakan', 'Tidak Tersedia'],
                                datasets: [{
                                    data: [
                                        dashboardConfig.readyJeepsCount,
                                        dashboardConfig.onTripJeepsCount,
                                        dashboardConfig.maintenanceJeepsCount
                                    ],
                                    backgroundColor: ['#10B981', '#F59E0B', '#94A3B8'],
                                    borderWidth: 0,
                                    hoverOffset: 4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '76%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: function(context) {
                                                return ' ' + context.label + ': ' + context.parsed + ' Jeep';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                });
            </script>

            <!-- Chart JSON Payload (Zero syntax conflicts with JS language servers) -->
            <script type="application/json" id="adminDashboardData">
                {!! json_encode([
                    'chartDays' => $chartDays ?? ['25 Okt', '26 Okt', '27 Okt', '28 Okt', '29 Okt', '30 Okt', '1 Nov'],
                    'chartRevenue' => $chartRevenue ?? [2200000, 1800000, 1600000, 2400000, 2000000, 2700000, 2100000],
                    'chartBookings' => $chartBookings ?? [4, 3, 3, 5, 4, 6, 5],
                    'chartData' => $chartData ?? null,
                    'paidPercentage' => (int)($paidPercentage ?? 95),
                    'pendingPercentage' => (int)($pendingPercentage ?? 3),
                    'cancelPercentage' => (int)($cancelPercentage ?? 2),
                    'readyJeepsCount' => (int)($readyJeepsCount ?? 13),
                    'onTripJeepsCount' => (int)($onTripJeepsCount ?? 0),
                    'maintenanceJeepsCount' => (int)($maintenanceJeepsCount ?? 7),
                ]) !!}
            </script>

        </main>
</x-admin-layout>
