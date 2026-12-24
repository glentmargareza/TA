<x-admin-layout :title="($activeTab === 'laba_rugi' ? 'Laporan Laba Rugi' : 'Laporan Penjualan & Kasir')">
    <x-slot:head>
        <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
        <style>
            @media print {
                aside,
                header,
                #filter-box,
                #tab-navigation,
                .no-print,
                button,
                nav {
                    display: none !important;
                }

                body {
                    background: white !important;
                    color: black !important;
                }

                #print-area {
                    display: block !important;
                    width: 100% !important;
                    padding: 0 !important;
                    margin: 0 !important;
                }

                .print-table {
                    font-size: 11px !important;
                    border-collapse: collapse !important;
                    width: 100% !important;
                }

                .print-table th,
                .print-table td {
                    border: 1px solid #cbd5e1 !important;
                    padding: 6px 8px !important;
                }

                .print-header {
                    display: block !important;
                }
            }
        </style>
    </x-slot:head>

    <!-- Header Banner (no-print) -->
    <x-admin.header
        :title="$activeTab === 'laba_rugi' ? 'Laporan Laba Rugi Operasional' : 'Laporan Penjualan & Kasir'"
        :subtitle="$activeTab === 'laba_rugi' ? 'Analisis pendapatan kotor, beban pokok trip armada, operasional basecamp, dan laba bersih paguyuban.' : 'Rekapitulasi transaksi pemesanan tiket tour, arus kas masuk, dan piutang pelunasan sewa Jeep.'"
        class="no-print"
    >
        <x-slot:actions>
            <a href="{{ route('admin.reports.csv', request()->all()) }}" class="btn-sm inline-flex items-center gap-1.5 px-3.5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-primary shadow-2xs transition-all cursor-pointer">
                <svg class="w-4 h-4 text-merapiText-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh CSV</span>
            </a>
            <button type="button" onclick="window.print()" class="btn-sm inline-flex items-center gap-1.5 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs hover:shadow transition-all cursor-pointer active:scale-95">
                <x-icon name="printer" class="w-4 h-4" />
                <span>Cetak Laporan</span>
            </button>
        </x-slot:actions>
    </x-admin.header>

    <main class="p-4 sm:p-8 space-y-5 sm:space-y-6 flex-1 overflow-y-auto">

            <!-- TAB SWITCHER NAVIGATION (NO PRINT, TANPA RELOAD) -->
            <div id="tab-navigation" role="tablist" aria-label="Jenis laporan" data-scroll="tabs" class="bg-white p-1.5 rounded-2xl border border-wukirsari-border shadow-2xs inline-flex max-w-full items-center gap-1 overflow-x-auto no-scrollbar scroll-smooth no-print">
                <a href="{{ route('admin.reports', array_merge(request()->query(), ['tab' => 'penjualan'])) }}"
                    role="tab" aria-selected="{{ $activeTab !== 'laba_rugi' ? 'true' : 'false' }}"
                    @if($activeTab !== 'laba_rugi') data-active-tab="true" aria-current="page" @endif
                    class="min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-2 px-3.5 sm:px-4 rounded-xl text-xs whitespace-nowrap shrink-0 transition-all {{ $activeTab !== 'laba_rugi' ? 'bg-wukirsari-primary text-white font-bold shadow-xs' : 'text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-sage font-semibold' }}">
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Rekapitulasi Penjualan & Kas</span>
                </a>
                <a href="{{ route('admin.reports', array_merge(request()->query(), ['tab' => 'laba_rugi'])) }}"
                    role="tab" aria-selected="{{ $activeTab === 'laba_rugi' ? 'true' : 'false' }}"
                    @if($activeTab === 'laba_rugi') data-active-tab="true" aria-current="page" @endif
                    class="min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-2 px-3.5 sm:px-4 rounded-xl text-xs whitespace-nowrap shrink-0 transition-all {{ $activeTab === 'laba_rugi' ? 'bg-wukirsari-primary text-white font-bold shadow-xs' : 'text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-sage font-semibold' }}">
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>Laporan Laba Rugi (P&L)</span>
                </a>
            </div>

            <!-- KOP SURAT RESMI (Hanya Tampil Saat Cetak / Print) -->
            <div class="hidden print-header pb-4 mb-4 border-b-2 border-slate-800 text-center space-y-1">
                <h1 class="text-xl font-bold uppercase tracking-wider text-merapiText-primary">PAGUYUBAN JEEP WUKIRSARI ADVENTURE TOUR</h1>
                @php
            $csPhoneRep = \App\Services\BasecampService::getSettings()['cs_phone'] ?? '+62 812-2867-7843';
        @endphp
        <p class="text-xs text-merapiText-secondary">Basecamp Cangkringan, Sleman, Daerah Istimewa Yogyakarta &bull; Telp: {{ $csPhoneRep }}</p>
                <h2 class="text-sm font-bold underline uppercase pt-2 text-merapiText-primary">
                    {{ $activeTab === 'laba_rugi' ? 'LAPORAN LABA RUGI KOMPREHENSIF OPERASIONAL JEEP' : 'LAPORAN REKAPITULASI PENJUALAN TIKET TOUR JEEP' }}
                </h2>
                <p class="text-xs text-merapiText-secondary">
                    Periode: {{ $startDate ? date('d/m/Y', strtotime($startDate)) : 'Semua Periode' }} s/d {{ $endDate ? date('d/m/Y', strtotime($endDate)) : date('d/m/Y') }}
                </p>
            </div>

            @if($activeTab === 'laba_rugi')
            <!-- FILTER CARD: TAB LABA RUGI -->
            <x-admin.filter-card 
                id="filter-box"
                :action="route('admin.reports')" 
                :resetUrl="route('admin.reports', ['tab' => 'laba_rugi'])"
                :liveSearch="false"
                submitLabel="Terapkan Filter"
                gridCols="grid-cols-1 sm:grid-cols-2 lg:grid-cols-4"
                class="no-print">
                
                <x-slot:header>
                    <!-- Mode Filter Periode: Harian, Bulanan, Tahunan, Rentang Tanggal -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-wukirsari-border">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-bold text-merapiText-primary">Pilihan Periode:</span>
                            <div role="tablist" aria-label="Pilihan periode" class="inline-flex flex-wrap p-1 bg-wukirsari-sage rounded-xl gap-1">
                                <button type="button" role="tab" aria-selected="{{ $period === 'daily' ? 'true' : 'false' }}" onclick="setPeriodMode('daily')" id="btn-period-daily"
                                    class="min-h-[44px] sm:min-h-[36px] px-3 rounded-lg text-xs transition-all cursor-pointer {{ $period === 'daily' ? 'bg-wukirsari-primary text-white font-bold shadow-xs' : 'text-merapiText-secondary hover:text-merapiText-primary font-semibold' }}">
                                    Harian
                                </button>
                                <button type="button" role="tab" aria-selected="{{ $period === 'monthly' ? 'true' : 'false' }}" onclick="setPeriodMode('monthly')" id="btn-period-monthly"
                                    class="min-h-[44px] sm:min-h-[36px] px-3 rounded-lg text-xs transition-all cursor-pointer {{ $period === 'monthly' ? 'bg-wukirsari-primary text-white font-bold shadow-xs' : 'text-merapiText-secondary hover:text-merapiText-primary font-semibold' }}">
                                    Bulanan
                                </button>
                                <button type="button" role="tab" aria-selected="{{ $period === 'yearly' ? 'true' : 'false' }}" onclick="setPeriodMode('yearly')" id="btn-period-yearly"
                                    class="min-h-[44px] sm:min-h-[36px] px-3 rounded-lg text-xs transition-all cursor-pointer {{ $period === 'yearly' ? 'bg-wukirsari-primary text-white font-bold shadow-xs' : 'text-merapiText-secondary hover:text-merapiText-primary font-semibold' }}">
                                    Tahunan
                                </button>
                                <button type="button" role="tab" aria-selected="{{ $period === 'custom' ? 'true' : 'false' }}" onclick="setPeriodMode('custom')" id="btn-period-custom"
                                    class="min-h-[44px] sm:min-h-[36px] px-3 rounded-lg text-xs transition-all cursor-pointer {{ $period === 'custom' ? 'bg-wukirsari-primary text-white font-bold shadow-xs' : 'text-merapiText-secondary hover:text-merapiText-primary font-semibold' }}">
                                    Rentang Tanggal
                                </button>
                            </div>
                        </div>
                        <div class="text-xs text-merapiText-secondary font-semibold">
                            Laporan: <span class="text-emerald-800 font-bold">{{ $periodLabel }}</span>
                        </div>
                    </div>
                </x-slot:header>

                <input type="hidden" name="tab" value="laba_rugi">
                <input type="hidden" name="period" id="periodInput" value="{{ $period }}">

                <!-- Input Periode Harian -->
                <div id="period-sec-daily" class="{{ $period === 'daily' ? '' : 'hidden' }}">
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">
                        Pilih Tanggal Operasional
                    </label>
                    <input type="date" name="date" value="{{ $selectedDate }}" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                </div>

                <!-- Input Periode Bulanan -->
                <div id="period-sec-monthly" class="{{ $period === 'monthly' ? '' : 'hidden' }} grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Bulan</label>
                        <select name="month" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                            @php
                            $allMonths = [
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                            ];
                            @endphp
                            @foreach($allMonths as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ (int)$selectedMonth === (int)$mNum ? 'selected' : '' }}>
                                {{ $mName }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Tahun</label>
                        <select name="year" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                            @for($y = 2024; $y <= 2030; $y++)
                                <option value="{{ $y }}" {{ (int)$selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                        </select>
                    </div>
                </div>

                <!-- Input Periode Tahunan -->
                <div id="period-sec-yearly" class="{{ $period === 'yearly' ? '' : 'hidden' }}">
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Pilih Tahun</label>
                    <select name="year_annual" onchange="document.querySelector('#period-sec-monthly select[name=year]').value = this.value" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                        @for($y = 2024; $y <= 2030; $y++)
                            <option value="{{ $y }}" {{ (int)$selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                    </select>
                </div>

                <!-- Input Periode Rentang Tanggal -->
                <div id="period-sec-custom" class="{{ $period === 'custom' ? '' : 'hidden' }} grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Dari Tanggal</label>
                        <input type="date" name="start_date" aria-label="Tanggal Mulai" value="{{ $startDate }}" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Sampai Tanggal</label>
                        <input type="date" name="end_date" aria-label="Tanggal Akhir" value="{{ $endDate }}" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                    </div>
                </div>

                <!-- Filter Paket Wisata -->
                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Paket Wisata</label>
                    <select name="package_id" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                        <option value="">Semua Paket Wisata</option>
                        @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" {{ (string)$packageId === (string)$pkg->id ? 'selected' : '' }}>
                            {{ $pkg->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

            </x-admin.filter-card>

            @else
            <!-- FILTER CARD: TAB PENJUALAN & KAS -->
            <x-admin.filter-card 
                id="filter-box"
                :action="route('admin.reports')" 
                :resetUrl="route('admin.reports', ['tab' => 'penjualan'])"
                :liveSearch="false"
                submitLabel="Terapkan Filter"
                gridCols="grid-cols-1 sm:grid-cols-2 lg:grid-cols-5"
                class="no-print">

                <input type="hidden" name="tab" value="penjualan">

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Dari Tanggal Trip</label>
                    <input type="date" name="start_date" aria-label="Dari Tanggal Trip" value="{{ $startDate }}" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Sampai Tanggal</label>
                    <input type="date" name="end_date" aria-label="Sampai Tanggal Trip" value="{{ $endDate }}" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Status Tagihan</label>
                    <select name="status" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                        <option value="ALL" {{ $status === 'ALL' ? 'selected' : '' }}>Semua Status</option>
                        <option value="FULL_PAID" {{ $status === 'FULL_PAID' ? 'selected' : '' }}>LUNAS (100%)</option>
                        <option value="DP_PAID" {{ $status === 'DP_PAID' ? 'selected' : '' }}>DP Terbayar (Sisa Loket)</option>
                        <option value="PENDING" {{ $status === 'PENDING' ? 'selected' : '' }}>Menunggu Bayar</option>
                        <option value="CANCELLED" {{ $status === 'CANCELLED' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Paket Wisata</label>
                    <select name="package_id" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl border border-wukirsari-border text-xs font-semibold focus:ring-2 focus:ring-emerald-500 bg-white shadow-2xs">
                        <option value="">Semua Paket Wisata</option>
                        @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" {{ (string)$packageId === (string)$pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>

            </x-admin.filter-card>
            @endif

            @if($activeTab === 'laba_rugi')

            <!-- 4 KARTU METRIK LABA RUGI -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 md:gap-5 tabular-nums">
                <!-- 1. Card Total Pendapatan -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex flex-col h-full">
                    <span class="text-xs font-bold text-merapiText-secondary uppercase tracking-wider truncate block">Total Pendapatan</span>
                    <div class="mt-2.5">
                        <span class="text-xl sm:text-2xl font-black text-merapiText-primary tracking-tight block whitespace-nowrap tabular-nums">
                            Rp {{ number_format($grossIncome, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="mt-2 space-y-0.5 text-xs font-semibold">
                        <span class="block text-emerald-700 font-bold truncate">Paket: Rp {{ number_format($incomePackage, 0, ',', '.') }}</span>
                        <span class="block text-merapiText-secondary truncate">Shuttle: Rp {{ number_format($incomePickup, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- 2. Card Total Pengeluaran -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex flex-col h-full">
                    <span class="text-xs font-bold text-merapiText-secondary uppercase tracking-wider truncate block">Total Pengeluaran</span>
                    <div class="mt-2.5">
                        <span class="text-xl sm:text-2xl font-black text-rose-700 tracking-tight block whitespace-nowrap tabular-nums">
                            Rp {{ number_format($totalExpenses, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="mt-2 space-y-0.5 text-xs font-semibold">
                        <span class="block text-rose-700 font-bold truncate">Operasional: Rp {{ number_format($totalOperationalExpenses ?? $totalExpenses, 0, ',', '.') }}</span>
                        <span class="block text-merapiText-secondary truncate">Gateway: Rp {{ number_format($paymentGatewayFee ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- 3. Card Laba Bersih -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex flex-col h-full">
                    <span class="text-xs font-bold text-merapiText-secondary uppercase tracking-wider truncate block">Laba Bersih</span>
                    <div class="mt-2.5">
                        <span class="text-xl sm:text-2xl font-black text-emerald-800 tracking-tight block whitespace-nowrap tabular-nums">
                            Rp {{ number_format($netProfit, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="mt-2 space-y-0.5 text-xs font-semibold">
                        <div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Margin {{ $netMargin }}%
                            </span>
                        </div>
                        <span class="block text-merapiText-secondary truncate">Rp {{ number_format($avgProfitPerJeep, 0, ',', '.') }}/Jeep</span>
                    </div>
                </div>

                <!-- 4. Card Jumlah Booking Berhasil -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex flex-col h-full">
                    <span class="text-xs font-bold text-merapiText-secondary uppercase tracking-wider truncate block">Jumlah Booking Berhasil</span>
                    <div class="mt-2.5">
                        <span class="text-xl sm:text-2xl font-black text-merapiText-primary tracking-tight block whitespace-nowrap tabular-nums">
                            {{ $pnlOrdersCount }} <span class="text-xs font-normal text-merapiText-muted">Order</span>
                        </span>
                    </div>
                    <div class="mt-2 space-y-0.5 text-xs font-semibold">
                        <span class="block text-blue-700 font-bold truncate">{{ $pnlJeepsCount }} Unit Jeep Operasional</span>
                        <span class="block text-merapiText-secondary truncate">Status Lunas, DP &amp; Selesai</span>
                    </div>
                </div>
            </div>

    <!-- GRAFIK PENDAPATAN DAN PENGELUARAN -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs no-print space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-wukirsari-border">
            <div>
                <h2 class="text-base font-bold text-merapiText-primary flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                    </svg>
                    <span>Grafik Pendapatan vs Pengeluaran</span>
                </h2>
                <p class="text-xs text-merapiText-secondary mt-0.5">
                    Visualisasi tren perbandingan arus omzet dan beban pengeluaran ({{ $periodLabel }})
                </p>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
                <div class="flex items-center gap-2 text-xs font-semibold text-merapiText-secondary mr-2">
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Pendapatan</span>
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Pengeluaran</span>
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Laba Bersih</span>
                </div>
                <div class="inline-flex p-1 bg-wukirsari-sage rounded-xl gap-1">
                    <button type="button" id="btnChartBar" onclick="setChartType('bar')" class="btn-sm min-w-10 sm:min-w-0 px-3 rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer">
                        Bar
                    </button>
                    <button type="button" id="btnChartLine" onclick="setChartType('line')" class="btn-sm min-w-10 sm:min-w-0 px-3 rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer">
                        Line
                    </button>
                </div>
            </div>
        </div>

        <!-- Canvas Container -->
        <div class="relative h-[280px] w-full">
            <canvas id="chartPnlCanvas"></canvas>
        </div>
    </div>

    <!-- TABEL RINCIAN PENDAPATAN DAN PENGELUARAN (SESUAI REQUEST USER) -->
    <!-- 1. LAPORAN LABA RUGI KOMPREHENSIF (STANDAR SAK EMKM) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-gradient-to-r from-slate-50 to-white">
            <div>
                <h2 class="text-base font-bold text-merapiText-primary">Tabel Rincian Laba Rugi Komprehensif</h2>
                <p class="text-xs text-merapiText-secondary mt-0.5">
                    Periode: {{ $periodLabel }} &bull; Standar Akuntansi Entitas Mikro, Kecil, dan Menengah (SAK EMKM)
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 shrink-0 self-start sm:self-auto">
                Net Profit Margin: {{ $netMargin }}%
            </span>
        </div>

        <div class="relative">
            <div class="overflow-x-auto" data-scroll="table">
                <table class="w-full text-left text-xs print-table min-w-[550px] md:min-w-0">
                    <style>
                        .print-table tbody td:first-child:not([colspan]) { position: sticky; left: 0; z-index: 10; background-color: inherit; }
                    </style>
                    <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs border-b border-wukirsari-border">
                        <tr>
                            <th class="py-3 px-3 sm:px-5 sticky left-0 z-10 bg-wukirsari-cream">Uraian / Akun Laba Rugi</th>
                            <th class="py-3 px-3 sm:px-5 text-right whitespace-nowrap w-[160px] min-w-[160px] tabular-nums">Jumlah (Rp)</th>
                            <th class="py-3 px-3 sm:px-5 text-right whitespace-nowrap w-24 tabular-nums">Porsi (%)</th>
                        </tr>
                    </thead>
                <tbody class="divide-y divide-wukirsari-border text-merapiText-primary">
                    <!-- I. PENDAPATAN USAHA -->
                    <tr class="bg-wukirsari-cream font-bold text-merapiText-primary">
                        <td class="py-3 px-3 sm:px-5 uppercase tracking-wide text-xs" colspan="3">
                            I. Pendapatan Usaha (Gross Revenue)
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Pendapatan Sewa Paket Tour Jeep Wisata
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            Rp {{ number_format($incomePackage, 0, ',', '.') }}
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($incomePackage / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Pendapatan Layanan Antar-Jemput (Shuttle)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            Rp {{ number_format($incomePickup, 0, ',', '.') }}
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($incomePickup / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>
                    <tr class="bg-emerald-50 font-bold text-emerald-900 border-t border-b border-emerald-200">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9 font-bold">
                            Total Pendapatan Usaha (Omzet)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-emerald-800 font-extrabold money w-[160px]">
                            Rp {{ number_format($grossIncome, 0, ',', '.') }}
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-emerald-800 font-bold whitespace-nowrap tabular-nums">
                            100,0%
                        </td>
                    </tr>

                    <!-- II. BEBAN POKOK OPERASIONAL (HPP) -->
                    <tr class="bg-wukirsari-cream font-bold text-merapiText-primary">
                        <td class="py-3 px-3 sm:px-5 uppercase tracking-wide text-xs" colspan="3">
                            II. Beban Pokok Operasional Trip & Armada (HPP)
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Bagi Hasil & Honor Driver Paguyuban (45% Paket)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            (Rp {{ number_format($driverCost, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($driverCost / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Biaya Bahan Bakar (BBM) & Perawatan Mesin Jeep (20% Paket)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            (Rp {{ number_format($fuelMaintenanceCost, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($fuelMaintenanceCost / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Retribusi Objek Wisata & Tiket TPR Destinasi Merapi (10% Paket)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            (Rp {{ number_format($retributionCost, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($retributionCost / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>
                    @if($incomePickup > 0)
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Biaya Operasional Bahan Bakar Shuttle Antar-Jemput (60%)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            (Rp {{ number_format($pickupCost, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($pickupCost / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>
                    @endif
                    <tr class="bg-rose-50 font-bold text-rose-900 border-t border-b border-rose-200">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Subtotal Beban Pokok Operasional (HPP)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-rose-800 font-extrabold money w-[160px]">
                            (Rp {{ number_format($totalCogs, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-rose-800 font-bold whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($totalCogs / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>

                    <!-- III. LABA KOTOR -->
                    <tr class="bg-wukirsari-sage font-black text-merapiText-primary border-t border-b border-wukirsari-border">
                        <td class="py-3 px-3 sm:px-5 uppercase tracking-wide text-xs">
                            III. Laba Kotor Operasional (Gross Profit)
                        </td>
                        <td class="py-3 px-3 sm:px-5 text-right text-merapiText-primary font-extrabold text-sm money w-[160px]">
                            Rp {{ number_format($grossProfit, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-3 sm:px-5 text-right text-merapiText-primary font-bold whitespace-nowrap tabular-nums">
                            {{ $grossMargin }}%
                        </td>
                    </tr>

                    <!-- IV. BEBAN OPERASIONAL BASECAMP & ADMINISTRASI -->
                    <tr class="bg-wukirsari-cream font-bold text-merapiText-primary">
                        <td class="py-3 px-3 sm:px-5 uppercase tracking-wide text-xs" colspan="3">
                            IV. Beban Umum & Operasional Basecamp (OPEX)
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Operasional Basecamp, Fasilitas Tamu, Listrik & Air Mineral (5%)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            (Rp {{ number_format($basecampCost, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            5,0%
                        </td>
                    </tr>
                    <tr class="bg-white hover:bg-wukirsari-cream transition-colors">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Administrasi Kasir, Sistem & Payment Gateway Fee (2%)
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right font-semibold text-merapiText-primary money w-[160px]">
                            (Rp {{ number_format($adminSystemCost, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-merapiText-secondary whitespace-nowrap tabular-nums">
                            2,0%
                        </td>
                    </tr>
                    <tr class="bg-amber-50 font-bold text-amber-900 border-t border-b border-amber-200">
                        <td class="py-2.5 px-3 sm:px-5 pl-6 sm:pl-9">
                            Subtotal Beban Umum & Operasional Basecamp
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-amber-800 font-extrabold money w-[160px]">
                            (Rp {{ number_format($totalOpex, 0, ',', '.') }})
                        </td>
                        <td class="py-2.5 px-3 sm:px-5 text-right text-amber-800 font-bold whitespace-nowrap tabular-nums">
                            7,0%
                        </td>
                    </tr>

                    <!-- V. TOTAL SELURUH BEBAN PENGELUARAN -->
                    <tr class="bg-rose-100 font-black text-rose-950 border-t border-b border-rose-300">
                        <td class="py-3 px-3 sm:px-5 uppercase tracking-wide text-xs">
                            V. Total Pengeluaran (HPP + OPEX)
                        </td>
                        <td class="py-3 px-3 sm:px-5 text-right text-rose-900 font-black text-sm money w-[160px]">
                            (Rp {{ number_format($totalExpenses, 0, ',', '.') }})
                        </td>
                        <td class="py-3 px-3 sm:px-5 text-right text-rose-900 font-bold whitespace-nowrap tabular-nums">
                            {{ $grossIncome > 0 ? round(($totalExpenses / $grossIncome) * 100, 1) : 0 }}%
                        </td>
                    </tr>

                    <!-- VI. LABA BERSIH PAGUYUBAN -->
                    <tr class="bg-emerald-100 text-emerald-950 font-black border-t-2 border-b-2 border-emerald-500">
                        <td class="py-3.5 px-3 sm:px-5 uppercase tracking-wide text-xs sm:text-sm">
                            VI. Laba Bersih Paguyuban (Net Profit)
                        </td>
                        <td class="py-3.5 px-3 sm:px-5 text-right text-emerald-900 font-black text-sm sm:text-base money w-[160px]">
                            Rp {{ number_format($netProfit, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-3 sm:px-5 text-right text-emerald-900 font-black text-xs sm:text-sm whitespace-nowrap tabular-nums">
                            {{ $netMargin }}%
                        </td>
                    </tr>
                </tbody>
            </table>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent sm:hidden"></div>
        </div>

        <!-- RINGKASAN STRUKTUR BIAYA & ALOKASI PENDAPATAN (NO PRINT) -->
        <div class="p-4 sm:p-6 bg-wukirsari-cream border-t border-wukirsari-border no-print space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2 text-xs font-bold text-merapiText-primary">
                <span>Visualisasi Alokasi Biaya & Margin Laba</span>
                <span class="money">Total Omzet: Rp {{ number_format($grossIncome, 0, ',', '.') }}</span>
            </div>
            @php
                $barDriverPct = $grossIncome > 0 ? round(($driverCost / $grossIncome) * 100, 1) : 0;
                $barFuelPct = $grossIncome > 0 ? round((($fuelMaintenanceCost + ($pickupCost ?? 0)) / $grossIncome) * 100, 1) : 0;
                $barRetributionPct = $grossIncome > 0 ? round(($retributionCost / $grossIncome) * 100, 1) : 0;
                $barOpexPct = $grossIncome > 0 ? round(($totalOpex / $grossIncome) * 100, 1) : 0;
                $barNetPct = $grossIncome > 0 ? max(0, round(($netProfit / $grossIncome) * 100, 1)) : 0;
            @endphp
            @if($grossIncome > 0)
            <div class="w-full h-3 rounded-full overflow-hidden flex bg-slate-200 tabular-nums">
                <div style="width: {{ $barDriverPct }}%" class="bg-sky-600" title="Bagi Hasil Driver: {{ $barDriverPct }}%"></div>
                <div style="width: {{ $barFuelPct }}%" class="bg-amber-500" title="BBM & Armada: {{ $barFuelPct }}%"></div>
                <div style="width: {{ $barRetributionPct }}%" class="bg-slate-600" title="Retribusi Wisata: {{ $barRetributionPct }}%"></div>
                <div style="width: {{ $barOpexPct }}%" class="bg-slate-400" title="Operasional Basecamp & Sistem: {{ $barOpexPct }}%"></div>
                <div style="width: {{ $barNetPct }}%" class="bg-emerald-700" title="Laba Bersih Paguyuban: {{ $barNetPct }}%"></div>
            </div>
            <div class="flex items-center gap-3 sm:gap-6 flex-wrap text-xs font-semibold text-merapiText-secondary pt-1 tabular-nums">
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span> Driver ({{ $barDriverPct }}%)</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> BBM &amp; Mesin ({{ $barFuelPct }}%)</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-600"></span> Retribusi ({{ $barRetributionPct }}%)</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> Basecamp &amp; Sistem ({{ $barOpexPct }}%)</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-700"></span> <span class="font-bold text-emerald-800">Laba Bersih ({{ $barNetPct }}%)</span></div>
            </div>
            @else
            <p class="text-xs text-merapiText-muted">Belum ada omzet pada periode ini untuk divisualisasikan.</p>
            @endif
        </div>
    </div>

    <!-- 2. TABEL RINCIAN KINERJA PER PAKET WISATA -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden no-print">
        <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-gradient-to-r from-slate-50 to-white">
            <h2 class="text-base font-bold text-merapiText-primary">Rincian Kontribusi per Paket Wisata</h2>
            <p class="text-xs text-merapiText-secondary mt-0.5">Analisis pendapatan sewa paket, beban operasional, dan kontribusi laba bersih.</p>
        </div>

        <div class="relative">
            <div class="overflow-x-auto" data-scroll="table">
                <table class="w-full text-left text-xs min-w-[650px] xl:min-w-0">
                    <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs border-b border-wukirsari-border">
                        <tr>
                            <th class="py-3 px-3 sm:px-4 sticky left-0 z-10 bg-wukirsari-cream">Paket Wisata</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Pesanan</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Unit Jeep</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Pendapatan</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Beban Operasional</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Laba Bersih</th>
                        <th class="py-3 px-3 sm:px-4 text-right whitespace-nowrap">Margin (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wukirsari-border text-merapiText-primary">
                    @forelse($packageBreakdown as $pb)
                    <tr class="hover:bg-wukirsari-cream/80 transition-colors">
                        <td class="py-3 px-3 sm:px-4 font-bold text-merapiText-primary sticky left-0 z-10 bg-white">
                            {{ $pb['name'] }}
                        </td>
                        <td class="py-3 px-3 text-center font-semibold tabular-nums">
                            {{ $pb['orders'] }}
                        </td>
                        <td class="py-3 px-3 text-center font-semibold text-merapiText-secondary whitespace-nowrap tabular-nums">
                            {{ $pb['jeeps'] }} Unit
                        </td>
                        <td class="py-3 px-3 text-right font-bold text-merapiText-primary money">
                            Rp {{ number_format($pb['revenue'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-3 text-right font-semibold text-rose-700 money">
                            Rp {{ number_format($pb['total_cost'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-3 text-right font-bold text-emerald-800 money">
                            Rp {{ number_format($pb['net_profit'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-3 sm:px-4 text-right font-bold text-emerald-700 whitespace-nowrap tabular-nums">
                            {{ $pb['margin'] }}%
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-merapiText-muted">
                            Tidak ada data paket pada periode ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent xl:hidden"></div>
        </div>
    </div>

    <!-- 3. TABEL DAFTAR TRANSAKSI TRIP PERIODE INI (MOBILE & DESKTOP FRIENDLY) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden no-print">
        <div class="p-4 sm:p-6 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-gradient-to-r from-slate-50 to-white">
            <div>
                <h2 class="text-base font-bold text-merapiText-primary">Daftar Transaksi Trip Sukses Periode Ini</h2>
                <p class="text-xs text-merapiText-secondary mt-0.5">Rincian booking terverifikasi yang membentuk omzet dan laba periode ini.</p>
            </div>
            <span class="text-xs font-bold text-merapiText-secondary bg-wukirsari-sage px-3 py-1 rounded-full">
                {{ $pnlBookings->count() }} Transaksi
            </span>
        </div>

        <!-- Tampilan Mobile (Kartu) -->
        <div class="block md:hidden divide-y divide-wukirsari-border">
            @forelse($pnlBookings as $idx => $pb)
            @php
            $bRev = (float)($pb->package_subtotal + $pb->pickup_fee);
            $bCogs = round($pb->package_subtotal * 0.75 + $pb->pickup_fee * 0.60);
            $bOpex = round($bRev * 0.07);
            $bExp = $bCogs + $bOpex;
            $bNet = $bRev - $bExp;
            @endphp
            <div class="p-4 space-y-2 hover:bg-wukirsari-cream/80 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="font-display tabular-nums tracking-wide font-bold text-xs text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100">
                        {{ $pb->booking_code }}
                    </span>
                    <span class="text-xs font-semibold text-merapiText-secondary">
                        {{ date('d/m/Y', strtotime($pb->trip_date)) }}
                    </span>
                </div>
                <div class="text-xs">
                    <span class="font-bold text-merapiText-primary">{{ $pb->customer_name }}</span>
                    <span class="text-merapiText-secondary block">{{ $pb->package->name ?? 'Paket Jeep' }} &bull; {{ $pb->jeep_quantity }} Jeep</span>
                </div>
                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-wukirsari-border text-center">
                    <div class="bg-wukirsari-cream p-1.5 rounded-lg">
                        <span class="text-xs text-merapiText-secondary block">Pendapatan</span>
                        <span class="text-xs font-bold text-merapiText-primary money block">Rp {{ number_format($bRev, 0, ',', '.') }}</span>
                    </div>
                    <div class="bg-rose-50/60 p-1.5 rounded-lg">
                        <span class="text-xs text-rose-700 block">Pengeluaran</span>
                        <span class="text-xs font-bold text-rose-700 money block">Rp {{ number_format($bExp, 0, ',', '.') }}</span>
                    </div>
                    <div class="bg-emerald-50/60 p-1.5 rounded-lg">
                        <span class="text-xs text-emerald-700 block">Laba Bersih</span>
                        <span class="text-xs font-bold text-emerald-800 money block">Rp {{ number_format($bNet, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-merapiText-muted text-xs">
                Tidak ada transaksi trip pada periode ini.
            </div>
            @endforelse
        </div>

        <!-- Tampilan Desktop (Tabel) -->
        <div class="relative hidden md:block">
            <div class="overflow-x-auto" data-scroll="table">
                <table class="w-full text-left text-xs min-w-[700px] xl:min-w-0">
                    <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs border-b border-wukirsari-border">
                        <tr>
                            <th class="py-3 px-2.5 w-10 text-center sticky left-0 z-10 bg-wukirsari-cream">No</th>
                            <th class="py-3 px-3 whitespace-nowrap">Kode Booking</th>
                            <th class="py-3 px-3 whitespace-nowrap">Tanggal Trip</th>
                            <th class="py-3 px-3">Pelanggan</th>
                            <th class="py-3 px-3">Paket Wisata</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Pendapatan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Pengeluaran</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Laba Bersih</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wukirsari-border text-merapiText-primary">
                        @forelse($pnlBookings as $idx => $pb)
                        @php
                        $bRev = (float)($pb->package_subtotal + $pb->pickup_fee);
                        $bCogs = round($pb->package_subtotal * 0.75 + $pb->pickup_fee * 0.60);
                        $bOpex = round($bRev * 0.07);
                        $bExp = $bCogs + $bOpex;
                        $bNet = $bRev - $bExp;
                        @endphp
                        <tr class="hover:bg-wukirsari-cream/80 transition-colors">
                            <td class="py-3 px-2.5 text-center text-merapiText-muted sticky left-0 z-10 bg-white tabular-nums">{{ $idx + 1 }}</td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="font-display tabular-nums tracking-wide font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100">
                                    {{ $pb->booking_code }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-semibold text-merapiText-primary whitespace-nowrap tabular-nums">
                                {{ date('d/m/Y', strtotime($pb->trip_date)) }}
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-bold text-merapiText-primary block">{{ $pb->customer_name }}</span>
                                <span class="text-xs text-merapiText-secondary font-display tabular-nums">{{ $pb->customer_phone }}</span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-semibold text-merapiText-primary leading-snug block">{{ $pb->package->name ?? 'Paket Jeep' }} - {{ $pb->jeep_quantity }} jeep</span>
                            </td>
                            <td class="py-3 px-3 text-right font-bold text-merapiText-primary money">
                                Rp {{ number_format($bRev, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-right font-semibold text-rose-700 money">
                                Rp {{ number_format($bExp, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-right font-bold text-emerald-800 money">
                                Rp {{ number_format($bNet, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $pb->booking_status === 'FULL_PAID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $pb->booking_status === 'FULL_PAID' ? 'LUNAS' : 'DP' }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-merapiText-muted">
                                Tidak ada data transaksi pada periode ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent xl:hidden"></div>
        </div>
    </div>

    @else

    <!-- 4 KARTU STATISTIK PENJUALAN (KPIs) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-4 md:gap-5">
        <!-- 1. Total Kas Masuk (Terbayar) -->
        <div class="bg-white p-3 sm:p-5 rounded-xl sm:rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex items-center justify-between min-w-0">
            <div class="min-w-0">
                <span class="text-xs sm:text-xs font-semibold text-merapiText-secondary block truncate">Kas Masuk (Terbayar)</span>
                <span class="text-base sm:text-xl md:text-2xl font-black text-emerald-700 block mt-0.5 sm:mt-1 tracking-tight truncate">
                    Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                </span>
                <span class="inline-flex items-center gap-1 text-xs text-xs text-emerald-700 font-semibold mt-1 truncate">
                    Kas Real Diterima
                </span>
            </div>
        </div>

        <!-- 2. Total Nilai Penjualan -->
        <div class="bg-white p-3 sm:p-5 rounded-xl sm:rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex items-center justify-between min-w-0">
            <div class="min-w-0">
                <span class="text-xs sm:text-xs font-semibold text-merapiText-secondary block truncate">Total Nilai Penjualan</span>
                <span class="text-base sm:text-xl md:text-2xl font-black text-merapiText-primary block mt-0.5 sm:mt-1 tracking-tight truncate">
                    Rp {{ number_format($totalBilled, 0, ',', '.') }}
                </span>
                <span class="inline-flex items-center gap-1 text-xs text-xs text-merapiText-secondary font-semibold mt-1 truncate">
                    Akumulasi Tagihan
                </span>
            </div>
        </div>

        <!-- 3. Sisa Belum Lunas (Piutang) -->
        <div class="bg-white p-3 sm:p-5 rounded-xl sm:rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex items-center justify-between min-w-0">
            <div class="min-w-0">
                <span class="text-xs sm:text-xs font-semibold text-merapiText-secondary block truncate">Sisa Piutang Loket</span>
                <span class="text-base sm:text-xl md:text-2xl font-black text-amber-700 block mt-0.5 sm:mt-1 tracking-tight truncate">
                    Rp {{ number_format($totalUnpaid, 0, ',', '.') }}
                </span>
                <span class="inline-flex items-center gap-1 text-xs text-xs text-amber-700 font-semibold mt-1 truncate">
                    Pelunasan di Loket
                </span>
            </div>
        </div>

        <!-- 4. Transaksi & Armada -->
        <div class="bg-white p-3 sm:p-5 rounded-xl sm:rounded-2xl border border-wukirsari-border/80 shadow-xs relative overflow-hidden flex items-center justify-between min-w-0">
            <div class="min-w-0">
                <span class="text-xs sm:text-xs font-semibold text-merapiText-secondary block truncate">Transaksi & Armada</span>
                <span class="text-base sm:text-xl md:text-2xl font-black text-merapiText-primary block mt-0.5 sm:mt-1 tracking-tight truncate">
                    {{ $totalOrders }} <span class="text-xs font-normal text-merapiText-muted">Order</span> / {{ $totalJeepsBooked }} <span class="text-xs font-normal text-merapiText-muted">Jeep</span>
                </span>
                <span class="inline-flex items-center gap-1 text-xs text-xs text-merapiText-secondary font-semibold mt-1 truncate">
                    Volume Pemesanan
                </span>
            </div>
        </div>
    </div>

    <!-- DAFTAR TRANSAKSI PENJUALAN -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-slate-50 to-white no-print">
            <div>
                <h2 class="text-base font-bold text-merapiText-primary">Rincian Transaksi Penjualan</h2>
                <p class="text-xs text-merapiText-secondary mt-0.5">Daftar transaksi pesanan tiket Jeep, nominal kas terbayar, dan sisa pelunasan.</p>
            </div>
        </div>

        <!-- 1. TAMPILAN MOBILE: KARTU TRANSAKSI (SANGAT MUDAH DIBACA DI HP, NO HORIZONTAL SCROLL) -->
        <div class="block md:hidden divide-y divide-wukirsari-border no-print">
            @forelse($bookings as $idx => $b)
            <div class="p-3.5 sm:p-4 space-y-2.5 hover:bg-wukirsari-cream/80 transition-colors">
                <!-- Header Kartu: Kode & Status -->
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-lg bg-wukirsari-sage text-merapiText-secondary text-xs font-bold inline-flex items-center justify-center">
                            {{ $bookings->firstItem() + $idx }}
                        </span>
                        <span class="font-display tabular-nums tracking-wide font-bold text-xs text-emerald-800 px-2 py-0.5 rounded-lg bg-emerald-50 border border-emerald-100">
                            {{ $b->booking_code }}
                        </span>
                    </div>
                    <div>
                        @if($b->booking_status === 'FULL_PAID')
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            LUNAS (100%)
                        </span>
                        @elseif($b->booking_status === 'DP_PAID')
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            DP LOKET
                        </span>
                        @elseif($b->booking_status === 'CANCELLED')
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                            BATAL
                        </span>
                        @elseif($b->booking_status === 'COMPLETED')
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-teal-100 text-teal-800 border border-teal-200">
                            SELESAI
                        </span>
                        @else
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-wukirsari-sage text-merapiText-primary border border-wukirsari-border">
                            {{ $b->booking_status }}
                        </span>
                        @endif
                    </div>
                </div>

                <!-- Baris Info Pemesan & Trip -->
                <div class="space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-merapiText-primary">{{ $b->customer_name }}</span>
                        <span class="text-merapiText-secondary font-display tabular-nums tracking-wide text-xs">{{ $b->customer_phone }}</span>
                    </div>
                    <div class="text-xs text-merapiText-secondary flex items-center justify-between flex-wrap gap-1">
                        <span>{{ $b->package->name ?? '-' }} ({{ $b->jeep_quantity }} Unit)</span>
                        <span class="font-medium text-merapiText-secondary">{{ $b->trip_date ? $b->trip_date->format('d/m/Y') : '-' }} &bull; {{ $b->slot->slot_label ?? 'Sesi Trip' }}</span>
                    </div>
                </div>

                <!-- Strip Keuangan (Ringkas 3 Kolom) -->
                <div class="p-2.5 rounded-xl bg-wukirsari-cream border border-wukirsari-border/70 grid grid-cols-3 gap-2 text-center text-xs">
                    <div>
                        <span class="text-xs text-merapiText-secondary block">Total</span>
                        <span class="font-bold text-merapiText-primary block text-xs money">Rp {{ number_format($b->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-emerald-700 block">Terbayar</span>
                        <span class="font-bold text-emerald-700 block text-xs money">Rp {{ number_format($b->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-amber-700 block">Sisa</span>
                        <span class="font-bold {{ $b->remaining_amount > 0 ? 'text-amber-700' : 'text-merapiText-muted' }} block text-xs money">Rp {{ number_format($b->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="py-10 text-center text-merapiText-muted px-4">
                <p class="font-bold text-merapiText-primary text-sm">Tidak ada data transaksi</p>
                <p class="text-xs text-merapiText-secondary mt-1">Tidak ditemukan transaksi penjualan yang sesuai dengan filter.</p>
            </div>
            @endforelse
        </div>

        <!-- 2. TAMPILAN DESKTOP & CETAK (TABEL LENGKAP 9 KOLOM) -->
        <div class="relative hidden md:block">
            <div class="overflow-x-auto" data-scroll="table">
                <table class="w-full text-left text-xs text-merapiText-primary print-table min-w-[760px] xl:min-w-0">
                    <thead class="bg-wukirsari-cream text-merapiText-secondary font-bold uppercase tracking-wider text-xs border-b border-wukirsari-border">
                        <tr>
                            <th class="py-3 px-2.5 w-10 text-center sticky left-0 z-10 bg-wukirsari-cream">No</th>
                            <th class="py-3 px-3 whitespace-nowrap">Kode Booking</th>
                            <th class="py-3 px-3 whitespace-nowrap">Tanggal Trip</th>
                            <th class="py-3 px-3">Pelanggan</th>
                            <th class="py-3 px-3">Paket & Sesi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Tagihan Total</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Sudah Dibayar</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Sisa Tagihan</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wukirsari-border">
                        @forelse($bookings as $idx => $b)
                        <tr class="hover:bg-wukirsari-cream/80 transition-colors">
                            <!-- No -->
                            <td class="py-3 px-2.5 text-center sticky left-0 z-10 bg-white">
                                <span class="w-7 h-7 rounded-xl bg-wukirsari-sage text-merapiText-primary font-bold text-xs inline-flex items-center justify-center tabular-nums">
                                    {{ $bookings->firstItem() + $idx }}
                                </span>
                            </td>

                            <!-- Kode Booking -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="font-bold font-display tabular-nums tracking-wide text-xs text-emerald-800 px-2 py-0.5 rounded-lg bg-emerald-50 border border-emerald-100">
                                    {{ $b->booking_code }}
                                </span>
                            </td>

                            <!-- Tanggal Trip -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="font-semibold text-merapiText-primary text-xs tabular-nums">
                                    {{ $b->trip_date ? $b->trip_date->format('d/m/Y') : '-' }}
                                </span>
                            </td>

                            <!-- Pelanggan -->
                            <td class="py-3 px-3">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-merapiText-primary text-xs block leading-tight">{{ $b->customer_name }}</span>
                                    <span class="text-xs text-merapiText-secondary font-display tabular-nums tracking-wide block">{{ $b->customer_phone }}</span>
                                </div>
                            </td>

                            <!-- Paket & Sesi (termasuk jumlah jeep, boleh membungkus 2 baris) -->
                            <td class="py-3 px-3">
                                <div class="space-y-0.5 leading-snug">
                                    <span class="font-semibold text-merapiText-primary text-xs block leading-tight">{{ $b->package->name ?? '-' }} - {{ $b->jeep_quantity }} jeep</span>
                                    <span class="text-xs text-merapiText-secondary block">
                                        {{ $b->slot->slot_label ?? '-' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Tagihan Total -->
                            <td class="py-3 px-3 text-right money">
                                <span class="font-bold text-merapiText-primary text-xs money">
                                    Rp {{ number_format($b->total_amount, 0, ',', '.') }}
                                </span>
                            </td>

                            <!-- Sudah Dibayar -->
                            <td class="py-3 px-3 text-right money">
                                <span class="font-bold text-emerald-700 text-xs money">
                                    Rp {{ number_format($b->paid_amount, 0, ',', '.') }}
                                </span>
                            </td>

                            <!-- Sisa Tagihan -->
                            <td class="py-3 px-3 text-right money">
                                @if($b->remaining_amount > 0)
                                <span class="font-bold text-amber-700 text-xs px-2 py-0.5 rounded-lg bg-amber-50 border border-amber-100 money">
                                    Rp {{ number_format($b->remaining_amount, 0, ',', '.') }}
                                </span>
                                @else
                                <span class="font-semibold text-merapiText-muted text-xs money">
                                    Rp 0
                                </span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @if($b->booking_status === 'FULL_PAID')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    LUNAS
                                </span>
                                @elseif($b->booking_status === 'DP_PAID')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                    DP LOKET
                                </span>
                                @elseif($b->booking_status === 'CANCELLED')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                    BATAL
                                </span>
                                @elseif($b->booking_status === 'COMPLETED')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-teal-100 text-teal-800 border border-teal-200">
                                    SELESAI
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-wukirsari-sage text-merapiText-primary border border-wukirsari-border">
                                    {{ $b->booking_status }}
                                </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-merapiText-muted">
                                <div class="max-w-sm mx-auto space-y-2">
                                    <p class="font-bold text-merapiText-primary text-sm">Tidak ada data transaksi</p>
                                    <p class="text-xs text-merapiText-secondary">Tidak ditemukan transaksi penjualan yang sesuai dengan filter.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-wukirsari-cream/90 font-bold text-merapiText-primary border-t-2 border-wukirsari-border">
                        <tr>
                            <td colspan="5" class="py-3.5 px-3 text-right uppercase tracking-wider text-xs font-bold text-merapiText-secondary">
                                Subtotal Halaman Ini:
                            </td>
                            <td class="py-3.5 px-3 text-right font-bold text-merapiText-primary text-xs money">
                                Rp {{ number_format($bookings->sum('total_amount'), 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-bold text-emerald-800 text-xs money">
                                Rp {{ number_format($bookings->sum('paid_amount'), 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-bold text-amber-800 text-xs money">
                                Rp {{ number_format($bookings->sum('remaining_amount'), 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent xl:hidden"></div>
        </div>

        @if($bookings->hasPages())
        <div class="p-4 border-t border-wukirsari-border flex justify-center no-print">
            {{ $bookings->links() }}
        </div>
        @endif
    </div>
    @endif

    <!-- TANDA TANGAN REKAP RESMI (Hanya Tampil Saat Print) -->
    <div class="hidden print-header pt-12 mt-6 border-t border-wukirsari-border">
        <div class="flex justify-between text-xs text-merapiText-primary">
            <div class="text-center w-64 space-y-16">
                <span>Mengetahui,<br><strong>Ketua Paguyuban Jeep Wukirsari</strong></span>
                <div class="border-b border-slate-400 w-48 mx-auto"></div>
                <span>( .................................................. )</span>
            </div>

            <div class="text-center w-64 space-y-16">
                <span>Sleman, {{ date('d F Y') }}<br><strong>Petugas Kasir / Bendahara</strong></span>
                <div class="border-b border-slate-400 w-48 mx-auto"></div>
                <span><strong>{{ Auth::user()->name ?? 'Administrator' }}</strong></span>
            </div>
        </div>
    </div>

    </main>
    </div>

    @if($activeTab === 'laba_rugi')
    <!-- Data JSON Chart -->
    <script type="application/json" id="pnlChartData">{!! json_encode(['labels' => $chartLabels, 'revenue' => $chartRevenueData, 'expense' => $chartExpenseData, 'netProfit' => $chartNetProfitData]) !!}</script>
    @endif
    <script>
        let pnlChart = null;
        let currentChartType = 'bar';

        function initPnlChart() {
            const raw = document.getElementById('pnlChartData');
            const canvas = document.getElementById('chartPnlCanvas');
            if (!raw || !canvas) return;
            if (typeof Chart === 'undefined') {
                setTimeout(initPnlChart, 50);
                return;
            }
            const data = JSON.parse(raw.textContent);

            if (pnlChart) {
                pnlChart.destroy();
            }

            const isBar = currentChartType === 'bar';
            const allValues = [...(data.revenue || []), ...(data.expense || []), ...(data.netProfit || [])].map(v => Number(v || 0));
            const hasNegative = allValues.some(v => v < 0);

            pnlChart = new Chart(canvas, {
                type: currentChartType,
                data: {
                    labels: data.labels,
                    datasets: [{
                            label: 'Pendapatan',
                            data: data.revenue,
                            backgroundColor: isBar ? 'rgba(16, 185, 129, 0.85)' : 'rgba(16, 185, 129, 0.15)',
                            borderColor: '#10B981',
                            borderWidth: isBar ? 0 : 2.5,
                            borderRadius: isBar ? 3 : 0,
                            pointRadius: isBar ? 0 : 3,
                            pointHoverRadius: isBar ? 0 : 5,
                            fill: !isBar,
                            tension: 0.35,
                        },
                        {
                            label: 'Pengeluaran',
                            data: data.expense,
                            backgroundColor: isBar ? 'rgba(244, 63, 94, 0.85)' : 'rgba(244, 63, 94, 0.15)',
                            borderColor: '#F43F5E',
                            borderWidth: isBar ? 0 : 2.5,
                            borderRadius: isBar ? 3 : 0,
                            pointRadius: isBar ? 0 : 3,
                            pointHoverRadius: isBar ? 0 : 5,
                            fill: !isBar,
                            tension: 0.35,
                        },
                        {
                            label: 'Laba Bersih',
                            data: data.netProfit,
                            backgroundColor: isBar ? 'rgba(59, 130, 246, 0.85)' : 'rgba(59, 130, 246, 0.10)',
                            borderColor: '#3B82F6',
                            borderWidth: isBar ? 0 : 2.5,
                            borderRadius: isBar ? 3 : 0,
                            pointRadius: isBar ? 0 : 3,
                            pointHoverRadius: isBar ? 0 : 5,
                            fill: false,
                            tension: 0.35,
                            type: isBar ? 'bar' : 'line',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            titleFont: {
                                family: 'Plus Jakarta Sans',
                                size: 12,
                                weight: 'bold'
                            },
                            bodyFont: {
                                family: 'Plus Jakarta Sans',
                                size: 12
                            },
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function(context) {
                                    const val = Number(context.parsed.y ?? 0);
                                    const prefix = val < 0 ? '-Rp ' : 'Rp ';
                                    return ' ' + context.dataset.label + ': ' + prefix + Math.abs(Math.round(val)).toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: {
                                    family: 'Plus Jakarta Sans',
                                    size: 10,
                                    weight: '500'
                                },
                                color: '#64748B',
                                maxRotation: 45,
                                autoSkip: true,
                                maxTicksLimit: 15
                            }
                        },
                        y: {
                            beginAtZero: true,
                            min: hasNegative ? undefined : 0,
                            grid: {
                                color: '#F1F5F9'
                            },
                            ticks: {
                                font: {
                                    family: 'Plus Jakarta Sans',
                                    size: 10
                                },
                                color: '#64748B',
                                callback: function(value) {
                                    const absVal = Math.abs(value);
                                    const sign = value < 0 ? '-' : '';
                                    if (absVal >= 1000000) {
                                        return sign + 'Rp ' + (absVal / 1000000).toFixed(1) + ' jt';
                                    } else if (absVal >= 1000) {
                                        return sign + 'Rp ' + (absVal / 1000).toFixed(0) + ' rb';
                                    }
                                    return sign + 'Rp ' + absVal;
                                }
                            }
                        }
                    }
                }
            });
        }

        function setChartType(type) {
            currentChartType = type;
            const btnBar = document.getElementById('btnChartBar');
            const btnLine = document.getElementById('btnChartLine');
            if (type === 'bar') {
                if (btnBar) btnBar.className = 'btn-sm min-w-10 sm:min-w-0 px-3 rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer';
                if (btnLine) btnLine.className = 'btn-sm min-w-10 sm:min-w-0 px-3 rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer';
            } else {
                if (btnLine) btnLine.className = 'btn-sm min-w-10 sm:min-w-0 px-3 rounded-xl bg-white text-emerald-800 shadow-2xs transition-all cursor-pointer';
                if (btnBar) btnBar.className = 'btn-sm min-w-10 sm:min-w-0 px-3 rounded-xl text-merapiText-secondary hover:text-merapiText-primary transition-all cursor-pointer';
            }
            initPnlChart();
        }

        function setPeriodMode(mode) {
            const input = document.getElementById('periodInput');
            if (input) input.value = mode;

            ['daily', 'monthly', 'yearly', 'custom'].forEach(p => {
                const btn = document.getElementById('btn-period-' + p);
                const sec = document.getElementById('period-sec-' + p);
                if (p === mode) {
                    if (btn) {
                        btn.className = 'min-h-[44px] sm:min-h-[36px] px-3 rounded-lg text-xs transition-all cursor-pointer bg-wukirsari-primary text-white font-bold shadow-xs';
                        btn.setAttribute('aria-selected', 'true');
                    }
                    if (sec) sec.classList.remove('hidden');
                } else {
                    if (btn) {
                        btn.className = 'min-h-[44px] sm:min-h-[36px] px-3 rounded-lg text-xs transition-all cursor-pointer text-merapiText-secondary hover:text-merapiText-primary font-semibold';
                        btn.setAttribute('aria-selected', 'false');
                    }
                    if (sec) sec.classList.add('hidden');
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initPnlChart();
        });
    </script>

    <script>
        (function () {
            if (window.__reportsAjaxBound) return;
            window.__reportsAjaxBound = true;
            let activeReq = null;

            async function swapReportContent(url, pushHistory) {
                const main = document.querySelector('#main-content main');
                const contentRoot = document.getElementById('main-content');
                if (!main || !contentRoot) {
                    window.location.href = url;
                    return;
                }
                if (activeReq) activeReq.abort();
                activeReq = new AbortController();
                main.classList.add('opacity-60', 'pointer-events-none', 'transition-opacity');

                try {
                    const res = await fetch(url, {
                        signal: activeReq.signal,
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextRoot = doc.getElementById('main-content');
                    if (!nextRoot) {
                        window.location.href = url;
                        return;
                    }
                    if (doc.title) document.title = doc.title;
                    contentRoot.innerHTML = nextRoot.innerHTML;

                    const nextChartData = doc.getElementById('pnlChartData');
                    let curChartData = document.getElementById('pnlChartData');
                    if (nextChartData) {
                        if (!curChartData) {
                            curChartData = document.createElement('script');
                            curChartData.type = 'application/json';
                            curChartData.id = 'pnlChartData';
                            document.body.appendChild(curChartData);
                        }
                        curChartData.textContent = nextChartData.textContent;
                    } else if (curChartData) {
                        curChartData.remove();
                    }

                    if (typeof pnlChart !== 'undefined' && pnlChart) {
                        pnlChart.destroy();
                        pnlChart = null;
                    }
                    if (typeof currentChartType !== 'undefined') {
                        currentChartType = 'bar';
                    }
                    if (typeof initPnlChart === 'function' && document.getElementById('chartPnlCanvas')) {
                        initPnlChart();
                    }
                    if (pushHistory) window.history.pushState({ url: url }, '', url);
                    const activeTab = document.querySelector('#tab-navigation [data-active-tab="true"]');
                    if (activeTab && typeof activeTab.scrollIntoView === 'function') {
                        activeTab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') window.location.href = url;
                }
            }

            document.addEventListener('click', function (e) {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                const link = e.target.closest('#tab-navigation a[href]');
                if (!link) return;
                e.preventDefault();
                swapReportContent(link.href, true);
            });

            window.addEventListener('popstate', function () {
                if (document.getElementById('tab-navigation')) {
                    swapReportContent(window.location.href, false);
                }
            });
        })();
    </script>
</x-admin-layout>