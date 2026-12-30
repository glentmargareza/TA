<x-admin-layout title="QR Scanner E-Tiket & Pelunasan | Admin Jeep Wukirsari">
    <x-slot:head>
        <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
        <style>
            /* Satu bidang kamera persegi presisi; gunakan overlay putih bawaan html5-qrcode */
            #reader {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            #reader__scan_region {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                min-height: 0 !important;
                background: transparent !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            #reader video {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                display: block !important;
            }
            #reader__dashboard,
            #reader__dashboard_section,
            #reader__header_message {
                display: none !important;
            }
        </style>
    </x-slot:head>

    <!-- Header Halaman -->
    <header class="bg-white border-b border-wukirsari-border px-3.5 sm:px-8 py-2.5 sm:py-5 md:sticky md:top-0 z-20 shadow-2xs">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center justify-between gap-2 w-full sm:w-auto">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-[30px] font-black text-merapiText-primary tracking-tight font-display leading-tight">
                        QR Scanner <span class="whitespace-nowrap">E&#8209;Tiket</span>
                    </h1>
                    <p class="hidden sm:block text-xs text-merapiText-secondary mt-0.5">
                        Pindai QR code e-tiket untuk verifikasi check-in dan pelunasan sisa tagihan DP di loket basecamp.
                    </p>
                </div>

                <a href="{{ route('admin.bookings') }}" class="sm:hidden btn-sm shrink-0 inline-flex items-center gap-1.5 px-3 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-primary text-xs font-semibold shadow-2xs transition-colors whitespace-nowrap">
                    <x-icon name="calendar" class="w-4 h-4 text-emerald-700 shrink-0" />
                    <span>Booking</span>
                </a>
            </div>

            <div class="hidden sm:flex items-center gap-2.5 flex-wrap">
                <a href="{{ route('admin.bookings') }}" class="btn-sm inline-flex items-center gap-1.5 px-3.5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-primary shadow-2xs transition-colors">
                    <x-icon name="calendar" class="w-4 h-4 text-emerald-700" />
                    <span>Daftar Booking</span>
                </a>
                <a href="{{ route('admin.armada') }}" class="btn-sm inline-flex items-center gap-1.5 px-3.5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs transition-colors">
                    <x-icon name="car" class="w-4 h-4" />
                    <span>Monitoring Armada</span>
                </a>
            </div>
        </div>
    </header>

    <main class="p-3 sm:p-6 lg:p-8 space-y-4 sm:space-y-6 flex-1 w-full min-w-0">

        <!-- Grid Scanner & Input Manual -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">

            <!-- Kolom Kiri: Kamera Scanner (7 Cols) -->
            <section class="lg:col-span-7 bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-6 border border-wukirsari-border shadow-xs">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-wukirsari-border">
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary tracking-tight font-display">Kamera Scanner</h2>
                        <p class="hidden sm:block text-xs text-merapiText-secondary mt-0.5">Arahkan lensa ke QR Code e-tiket pelanggan</p>
                    </div>
                    <span id="scannerIndicator" role="status" aria-live="polite" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-wukirsari-sage text-merapiText-secondary shrink-0 whitespace-nowrap">
                        <span class="w-2 h-2 rounded-full bg-slate-500" aria-hidden="true"></span>
                        <span>Standby</span>
                    </span>
                </div>

                <!-- Viewport Kamera Persegi Presisi (menggunakan overlay putih bawaan html5-qrcode) -->
                <div id="cameraViewport" class="mt-2.5 sm:mt-4 w-full max-w-[260px] sm:max-w-[320px] lg:max-w-[360px] mx-auto aspect-square relative bg-wukirsari-dark rounded-2xl overflow-hidden border border-wukirsari-hover">

                    <div id="reader"></div>

                    <!-- State Idle -->
                    <div id="cameraIdlePlaceholder" class="absolute inset-0 flex flex-col items-center justify-center p-4 sm:p-6 text-center text-white">
                        <svg aria-hidden="true" class="w-9 h-9 sm:w-11 sm:h-11 text-emerald-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h3 class="text-sm font-bold text-white font-display">Kamera Belum Aktif</h3>
                        <p class="text-xs text-emerald-100 mt-1 mb-3 leading-snug max-w-[210px]">
                            Aktifkan kamera belakang untuk memindai QR e-tiket.
                        </p>
                        <button type="button" id="btnStartScan" onclick="startScanner()" class="btn-md inline-flex items-center justify-center gap-2 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white border border-emerald-400/40 transition-colors">
                            <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Mulai Kamera</span>
                        </button>
                    </div>

                    <!-- State Error Kamera -->
                    <div id="cameraErrorPlaceholder" class="hidden absolute inset-0 flex-col items-center justify-center p-4 sm:p-6 text-center text-white bg-wukirsari-dark">
                        <svg aria-hidden="true" class="w-9 h-9 text-rose-200 mb-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <h3 id="cameraErrorTitle" class="text-sm font-bold text-rose-200 font-display">Kamera Tidak Dapat Diakses</h3>
                        <p id="cameraErrorMessage" class="text-xs text-white mt-1 mb-3 leading-relaxed max-w-[230px]">
                            Pastikan izin kamera diberikan di browser, atau gunakan Input Manual kode e-tiket.
                        </p>
                        <button type="button" onclick="startScanner()" class="btn-md inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white border border-white/25 transition-colors">
                            <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Coba Lagi</span>
                        </button>
                    </div>
                </div>

                <!-- Kontrol Kamera: Dropdown Pemilihan Kamera & Stop -->
                <div class="mt-3 pt-3 border-t border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2 w-full sm:w-auto sm:flex-1 sm:max-w-xs min-w-0">
                        <label for="cameraSelect" class="text-xs font-semibold text-merapiText-secondary shrink-0">Kamera:</label>
                        <select id="cameraSelect" onchange="onCameraSelectChange()" class="flex-1 min-w-0 min-h-11 text-xs bg-wukirsari-cream border border-wukirsari-border rounded-xl px-3 py-2 text-merapiText-primary focus:ring-2 focus:ring-emerald-600 font-medium">
                            <option value="">Kamera Belakang (otomatis)</option>
                        </select>
                    </div>

                    <button type="button" id="btnStopScan" onclick="stopScanner()" class="hidden min-h-11 w-full sm:w-auto items-center justify-center gap-1.5 px-5 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-300 text-xs font-bold transition-colors whitespace-nowrap shrink-0">
                        <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
                        <span>Hentikan Scan</span>
                    </button>
                </div>

                <div id="scannerFeedback" role="status" aria-live="polite" class="hidden mt-3 rounded-xl px-3 py-2 text-xs font-medium border"></div>
            </section>

            <!-- Kolom Kanan: Input Manual & SOP Loket (5 Cols) -->
            <div class="lg:col-span-5 space-y-4 sm:space-y-5">

                <!-- Card Input Manual -->
                <section class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 border border-wukirsari-border shadow-xs">
                    <div class="pb-2.5 border-b border-wukirsari-border">
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary tracking-tight font-display">Input Manual Kode E-Tiket</h2>
                        <p class="text-xs text-merapiText-secondary mt-0.5">Terima kode booking, token QR, atau tautan e-tiket</p>
                    </div>

                    <form id="formManualLookup" onsubmit="handleManualLookup(event)" class="mt-3 space-y-2.5">
                        <div>
                            <label for="manualInputCode" class="block text-xs font-bold text-merapiText-primary mb-1">
                                Kode Booking / Token QR
                            </label>
                            <div class="relative">
                                <input
                                    type="text"
                                    id="manualInputCode"
                                    autocomplete="off"
                                    autocapitalize="characters"
                                    spellcheck="false"
                                    enterkeyhint="search"
                                    placeholder="Contoh: WKR-J6UK2L"
                                    class="w-full min-h-11 text-sm sm:text-xs font-display tabular-nums tracking-wide bg-wukirsari-cream border border-wukirsari-border rounded-xl pl-3.5 pr-12 py-2.5 text-merapiText-primary placeholder-merapiText-muted focus:ring-2 focus:ring-emerald-600 focus:bg-white transition-colors font-semibold"
                                    required
                                >
                                <button
                                    type="button"
                                    onclick="pasteFromClipboard()"
                                    title="Tempel dari Clipboard"
                                    aria-label="Tempel kode dari Clipboard"
                                    class="btn-icon w-11 h-11 absolute right-0 top-1/2 -translate-y-1/2 inline-flex items-center justify-center rounded-xl text-merapiText-secondary hover:text-emerald-800"
                                >
                                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                </button>
                            </div>
                        </div>

                        <p id="manualInputError" role="alert" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-800"></p>

                        <button
                            type="submit"
                            id="btnManualSubmit"
                            class="btn-md w-full inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white transition-colors shadow-xs"
                        >
                            <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <span>Periksa Data E-Tiket</span>
                        </button>
                    </form>
                </section>

                <!-- SOP Loket (ringkas & dapat dilipat di HP agar halaman padat) -->
                <details id="sopDetails" class="group bg-wukirsari-dark text-white rounded-2xl sm:rounded-3xl border border-wukirsari-hover shadow-xs overflow-hidden">
                    <summary class="min-h-11 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-2 list-none [&::-webkit-details-marker]:hidden">
                        <span class="text-xs font-extrabold text-emerald-200 uppercase tracking-wider">SOP Loket Pelunasan</span>
                        <x-icon name="chevron-down" class="w-4 h-4 text-emerald-200 transition-transform group-open:rotate-180 shrink-0" />
                    </summary>
                    <ol class="px-4 sm:px-6 pb-4 sm:pb-6 pt-1 text-xs text-white space-y-2 leading-relaxed tabular-nums">
                        <li class="flex items-start gap-2.5">
                            <span class="font-bold text-emerald-200 shrink-0">1.</span>
                            <span>Pindai QR code e-tiket wisatawan saat tiba di basecamp.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="font-bold text-emerald-200 shrink-0">2.</span>
                            <span>Cek nominal <strong>Sisa Pelunasan</strong> pada pop-up verifikasi.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="font-bold text-emerald-200 shrink-0">3.</span>
                            <span>Terima uang tunai atau pastikan mutasi transfer, lalu tekan <strong>Ya, Pelunasan Diterima</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="font-bold text-emerald-200 shrink-0">4.</span>
                            <span>Status otomatis berubah menjadi <strong>LUNAS</strong> dan tercatat pada riwayat di bawah.</span>
                        </li>
                    </ol>
                </details>

            </div>
        </div>

        <!-- Riwayat Pelunasan Loket -->
        <x-admin.table title="Riwayat Pelunasan E-Tiket Loket" subtitle="Transaksi pelunasan sisa tagihan DP yang dicatat di loket basecamp." tbody-id="settlementsTableBody" table-class="w-full text-left text-xs min-w-[720px] tabular-nums">
            <x-slot:headerActions>
                <span id="settlementsCountBadge" class="inline-flex items-center px-3 py-1 rounded-full bg-wukirsari-sage text-merapiText-primary text-xs font-bold tabular-nums whitespace-nowrap">
                    {{ count($recentSettlements) }} transaksi terakhir
                </span>
            </x-slot:headerActions>

            <x-slot:mobile>
                <div id="settlementsMobileList" class="space-y-3">
                    @forelse($recentSettlements as $st)
                        @php
                            $b = $st->booking;
                            $settledByAdmin = $st->payload_response['settled_by_admin_name'] ?? 'Admin Loket';
                        @endphp
                        <div class="p-4 space-y-3 bg-white rounded-2xl border border-wukirsari-border shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="font-display tabular-nums tracking-wide font-bold text-sm text-merapiText-primary block whitespace-nowrap">{{ $b?->booking_code ?? '-' }}</span>
                                    <span class="text-xs font-semibold text-merapiText-secondary block truncate">{{ $b?->customer_name ?? 'Pelanggan Loket' }}</span>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0">LUNAS</span>
                            </div>
                            <div class="flex items-baseline justify-between gap-2">
                                <div class="text-base font-bold text-emerald-800 font-display money">Rp {{ number_format($st->gross_amount, 0, ',', '.') }}</div>
                                <span class="text-xs text-merapiText-secondary truncate">Kasir: {{ $settledByAdmin }}</span>
                            </div>
                            <div class="pt-2.5 border-t border-wukirsari-border/70 flex items-center justify-between gap-2">
                                <span class="text-xs text-merapiText-muted min-w-0 truncate">{{ $b?->package?->name ?? 'Paket Trip Jeep' }}</span>
                                @if($b)
                                <a href="{{ route('ticket.check', ['code' => $b->qr_token ?? $b->booking_code]) }}" target="_blank" rel="noopener noreferrer" class="btn-sm inline-flex items-center gap-1.5 px-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 hover:bg-emerald-100 transition-colors whitespace-nowrap shrink-0">
                                    <x-icon name="eye" class="w-4 h-4 shrink-0" />
                                    <span>E-Tiket</span>
                                </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div id="emptySettlementsMobile">
                            <x-empty-state
                                class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs"
                                title="Belum ada riwayat pelunasan"
                                description="Transaksi pelunasan sisa tagihan DP di loket akan tampil di sini."
                                icon="cash" />
                        </div>
                    @endforelse
                </div>
            </x-slot:mobile>

            <x-slot:head>
                <tr>
                    <th class="py-3 px-4 whitespace-nowrap">Waktu</th>
                    <th class="py-3 px-4 whitespace-nowrap">Kode Booking</th>
                    <th class="py-3 px-4">Wisatawan</th>
                    <th class="py-3 px-4">Paket Wisata</th>
                    <th class="py-3 px-4 text-right whitespace-nowrap">Nominal Pelunasan</th>
                    <th class="py-3 px-4">Metode</th>
                    <th class="py-3 px-4">Kasir</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                </tr>
            </x-slot:head>
            @forelse($recentSettlements as $st)
                @php
                    $b = $st->booking;
                    $settledByAdmin = $st->payload_response['settled_by_admin_name'] ?? 'Admin Loket';
                @endphp
                <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                    <td class="py-3.5 px-4 text-merapiText-secondary whitespace-nowrap">
                        {{ $st->created_at ? $st->created_at->format('d/m/Y H:i') : '-' }}
                    </td>
                    <td class="py-3.5 px-4 font-display tabular-nums tracking-wide font-bold text-merapiText-primary whitespace-nowrap">
                        {{ $b?->booking_code ?? '-' }}
                    </td>
                    <td class="py-3.5 px-4 font-semibold text-merapiText-primary">
                        {{ $b?->customer_name ?? 'Pelanggan Loket' }}
                    </td>
                    <td class="py-3.5 px-4 text-merapiText-primary">
                        {{ $b?->package?->name ?? 'Paket Trip Jeep' }}
                    </td>
                    <td class="py-3.5 px-4 text-right font-bold text-emerald-700 money">
                        Rp {{ number_format($st->gross_amount, 0, ',', '.') }}
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-wukirsari-sage text-merapiText-primary">
                            {{ $st->payment_method ?? ($st->payment_type === 'TRANSFER_BASECAMP' ? 'Transfer Bank' : 'Tunai Loket') }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 font-semibold text-merapiText-primary whitespace-nowrap">
                        {{ $settledByAdmin }}
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800">
                            <svg aria-hidden="true" class="w-3 h-3 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            LUNAS
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        @if($b)
                            <a href="{{ route('ticket.check', ['code' => $b->qr_token ?? $b->booking_code]) }}" target="_blank" rel="noopener noreferrer" class="btn-sm inline-flex items-center gap-1 px-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 hover:bg-emerald-100 transition-colors">
                                <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>E-Tiket</span>
                            </a>
                        @else
                            <span class="text-merapiText-muted">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr id="emptySettlementsRow">
                    <td colspan="9">
                        <x-empty-state
                            title="Belum ada riwayat pelunasan"
                            description="Transaksi pelunasan sisa tagihan DP di loket akan tampil di sini."
                            icon="cash" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>

    </main>

    <!-- Modal Verifikasi E-Tiket & Konfirmasi Pelunasan -->
    <div id="bookingModal" onclick="if(event.target === this) closeModal()" class="fixed inset-0 z-50 bg-slate-900/60 hidden flex items-end sm:items-center justify-center p-0 sm:p-4" aria-labelledby="modalBookingCode" role="dialog" aria-modal="true">
        <div data-modal-card class="relative overflow-hidden rounded-t-3xl sm:rounded-3xl bg-white text-left shadow-2xl transition-all w-full max-w-lg border border-wukirsari-border flex flex-col">

                <div class="px-4 py-3.5 sm:px-6 sm:py-4 bg-wukirsari-dark text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-bold text-emerald-200 font-display tracking-wider uppercase">Verifikasi E-Tiket</span>
                            <span id="modalStatusBadge" class="px-2 py-0.5 rounded-full text-xs font-extrabold uppercase"></span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black font-display text-white mt-0.5 truncate" id="modalBookingCode"></h3>
                    </div>
                    <button type="button" onclick="closeModal()" aria-label="Tutup modal verifikasi e-tiket" class="btn-icon rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div data-modal-body class="p-4 sm:p-6 space-y-4 sm:space-y-5 overflow-y-auto flex-1 min-h-0">

                    <!-- Informasi Pelanggan -->
                    <div class="bg-wukirsari-cream rounded-2xl p-4 border border-wukirsari-border space-y-2.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-xs font-bold uppercase tracking-wider text-merapiText-secondary">Informasi Pelanggan</span>
                            <span id="modalTripDate" class="text-xs font-bold text-merapiText-primary bg-white px-2.5 py-0.5 rounded-lg border border-wukirsari-border"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div>
                                <span class="text-merapiText-muted block">Nama Pelanggan</span>
                                <strong id="modalCustomerName" class="text-merapiText-primary text-sm"></strong>
                            </div>
                            <div>
                                <span class="text-merapiText-muted block">No. WhatsApp</span>
                                <a id="modalCustomerPhoneLink" href="#" target="_blank" rel="noopener noreferrer" class="text-emerald-800 font-bold hover:underline inline-flex items-center gap-1 min-h-11 sm:min-h-0">
                                    <span id="modalCustomerPhone"></span>
                                    <x-icon name="whatsapp" class="w-3.5 h-3.5 text-emerald-700 shrink-0" />
                                </a>
                            </div>
                            <div class="sm:col-span-2 pt-2 border-t border-wukirsari-border/70 flex items-start justify-between gap-2 flex-wrap">
                                <div class="min-w-0">
                                    <span class="text-merapiText-muted block">Paket Wisata</span>
                                    <strong id="modalPackageName" class="text-merapiText-primary"></strong>
                                </div>
                                <div class="sm:text-right">
                                    <span class="text-merapiText-muted block">Sesi Jam</span>
                                    <span id="modalTimeSlot" class="font-bold text-merapiText-primary"></span>
                                </div>
                            </div>
                            <div class="sm:col-span-2 flex items-center justify-between gap-2 flex-wrap text-merapiText-secondary bg-white p-2.5 rounded-xl border border-wukirsari-border">
                                <span>Peserta: <strong id="modalPax" class="text-merapiText-primary"></strong> orang (<strong id="modalJeepCount" class="text-merapiText-primary"></strong> Jeep)</span>
                                <span>Tipe: <strong id="modalArrivalType" class="text-merapiText-primary"></strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Pembayaran -->
                    <div class="bg-emerald-50 rounded-2xl p-4 border border-emerald-200 space-y-2.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 block">Rincian Pembayaran</span>
                        <div class="space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2 text-merapiText-secondary">
                                <span>Total Harga Booking</span>
                                <strong id="modalTotalAmount" class="text-merapiText-primary money"></strong>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-merapiText-secondary">
                                <span>DP Sudah Dibayar</span>
                                <strong id="modalPaidAmount" class="text-emerald-800 money"></strong>
                            </div>
                        </div>
                        <div id="remainingBox" class="pt-2.5 border-t border-emerald-200 flex items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-merapiText-primary uppercase tracking-wide block">Sisa Pelunasan</span>
                                <span class="text-xs text-merapiText-secondary">Dibayar di loket basecamp</span>
                            </div>
                            <span id="modalRemainingAmount" class="text-xl sm:text-2xl font-black text-emerald-800 font-display money"></span>
                        </div>
                    </div>

                    <!-- Pilihan Metode Pembayaran (DP_PAID) -->
                    <div id="settlementActionSection" class="space-y-3">
                        <span class="block text-xs font-bold text-merapiText-primary">Pilih Metode Pembayaran Pelunasan</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="relative flex flex-col p-3 rounded-xl border-2 border-emerald-700 bg-emerald-50/50 transition-colors focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2" id="labelMethodCash">
                                <input type="radio" name="payment_method" value="CASH" checked onchange="togglePaymentMethod(this)" class="sr-only">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-extrabold text-merapiText-primary">Tunai / Cash</span>
                                    <span class="w-4 h-4 rounded-full border-2 border-emerald-700 bg-emerald-700 flex items-center justify-center" id="indicatorCash" aria-hidden="true">
                                        <span class="w-1.5 h-1.5 bg-white rounded-full"></span>
                                    </span>
                                </div>
                                <span class="text-xs text-merapiText-secondary leading-tight">Uang fisik diterima kasir loket basecamp</span>
                            </label>

                            <label class="relative flex flex-col p-3 rounded-xl border-2 border-wukirsari-border bg-white transition-colors hover:bg-wukirsari-cream focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2" id="labelMethodTransfer">
                                <input type="radio" name="payment_method" value="TRANSFER" onchange="togglePaymentMethod(this)" class="sr-only">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-extrabold text-merapiText-primary">Transfer Langsung</span>
                                    <span class="w-4 h-4 rounded-full border-2 border-wukirsari-border bg-white flex items-center justify-center" id="indicatorTransfer" aria-hidden="true">
                                        <span class="w-1.5 h-1.5 bg-white rounded-full"></span>
                                    </span>
                                </div>
                                <span class="text-xs text-merapiText-secondary leading-tight">Transfer ke rekening kas Paguyuban / QRIS</span>
                            </label>
                        </div>

                        <div class="bg-amber-50 rounded-xl p-3 border border-amber-300 flex items-start gap-2.5">
                            <svg aria-hidden="true" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <p class="text-xs text-amber-950 font-medium leading-relaxed">
                                Pastikan sudah menerima pelunasan sebesar
                                <strong id="confirmAmountText" class="font-black money"></strong> sebelum mengonfirmasi.
                            </p>
                        </div>
                    </div>

                    <!-- Sudah Lunas -->
                    <div id="alreadyPaidSection" class="hidden bg-emerald-100 border border-emerald-300 rounded-2xl p-4 text-center">
                        <div class="w-11 h-11 rounded-full bg-emerald-800 text-white flex items-center justify-center mx-auto mb-2">
                            <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h4 class="text-sm font-black text-emerald-950">Booking Sudah LUNAS</h4>
                        <p class="text-xs text-emerald-900 mt-1">E-Tiket valid. Wisatawan dapat langsung diarahkan ke antrean keberangkatan Jeep.</p>
                        <div id="settleInfoDetails" class="text-xs text-emerald-800 font-semibold mt-2 pt-2 border-t border-emerald-300"></div>
                    </div>

                    <!-- Cancelled / Pending -->
                    <div id="warningNoticeSection" class="hidden bg-rose-50 border border-rose-300 rounded-2xl p-4 text-center">
                        <div class="w-11 h-11 rounded-full bg-rose-700 text-white flex items-center justify-center mx-auto mb-2">
                            <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                        <h4 id="warningNoticeTitle" class="text-sm font-black text-rose-900"></h4>
                        <p id="warningNoticeMessage" class="text-xs text-rose-800 mt-1"></p>
                    </div>
                </div>

                <!-- Footer Modal (reflow vertikal di 360px) -->
                <div data-modal-footer class="px-4 sm:px-6 py-3.5 sm:py-4 bg-wukirsari-cream border-t border-wukirsari-border flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 shrink-0">
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeModal()" class="min-h-11 flex-1 sm:flex-none px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary text-xs font-bold transition-colors cursor-pointer">
                            Tutup
                        </button>
                        <button type="button" id="btnRescan" onclick="rescanFromModal()" class="min-h-11 flex-1 sm:flex-none px-4 rounded-xl border border-wukirsari-primary/40 bg-white hover:bg-wukirsari-sage text-wukirsari-primary text-xs font-bold transition-colors whitespace-nowrap cursor-pointer">
                            Scan Ulang
                        </button>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <a id="btnViewETicket" href="#" target="_blank" rel="noopener noreferrer" class="hidden min-h-11 items-center justify-center gap-1.5 px-4 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage text-wukirsari-primary text-xs font-bold transition-colors whitespace-nowrap">
                            <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>Lihat E-Tiket</span>
                        </a>

                        <button
                            type="button"
                            id="btnConfirmSettle"
                            onclick="submitSettlement()"
                            class="min-h-11 inline-flex items-center justify-center gap-2 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-colors shadow-xs cursor-pointer"
                        >
                            <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span id="btnConfirmText">Ya, Pelunasan Diterima</span>
                        </button>
                    </div>
                </div>
        </div>
    </div>

    <script>
        let html5QrCode = null;
        let isScanning = false;
        let isStartingCamera = false;
        let isPausedForLookup = false;
        let isLookupInFlight = false;
        let lastScannedKey = '';
        let lastScannedAt = 0;
        let cooldownTimer = null;
        let currentBookingData = null;
        let selectedMethod = 'CASH';
        let activeCameraId = null;
        let lastModalTrigger = null;

        const DUPLICATE_COOLDOWN_MS = 4000;
        const LOOKUP_URL = @json(route('admin.scanner.lookup'));
        const SETTLE_URL = @json(route('admin.scanner.settle'));

        function playBeepSound() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                gain.gain.setValueAtTime(0.14, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.18);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.18);
            } catch (e) {
                // Abaikan jika audio diblokir browser
            }
        }

        function triggerHaptic() {
            try {
                if (typeof navigator.vibrate === 'function') navigator.vibrate(80);
            } catch (e) {
                // Abaikan bila perangkat tidak mendukung
            }
        }

        function getCsrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.content || '';
        }

        function isModalOpen() {
            const modal = document.getElementById('bookingModal');
            return Boolean(modal && !modal.classList.contains('hidden'));
        }

        function normalizeTokenKey(raw) {
            const text = String(raw || '').trim();
            if (!text) return '';
            if (/^https?:\/\//i.test(text)) {
                try {
                    const url = new URL(text);
                    for (const key of ['token', 'code', 'booking_code']) {
                        const v = url.searchParams.get(key);
                        if (v && v.trim()) return v.trim().toUpperCase();
                    }
                    const parts = url.pathname.split('/').filter(Boolean);
                    if (parts.length) return String(parts[parts.length - 1]).trim().toUpperCase();
                } catch (e) {
                    // Fallback ke raw
                }
            }
            return text.replace(/^#/, '').toUpperCase();
        }

        function cleanManualInput(raw) {
            const text = String(raw || '').trim();
            if (/^https?:\/\//i.test(text)) return text;
            return text.replace(/^#/, '');
        }

        function setScannerFeedback(type, message) {
            const el = document.getElementById('scannerFeedback');
            if (!el) return;
            if (!message) {
                el.classList.add('hidden');
                el.textContent = '';
                return;
            }
            const styles = {
                info: 'bg-sky-50 border-sky-200 text-sky-800',
                success: 'bg-emerald-50 border-emerald-200 text-emerald-800',
                warning: 'bg-amber-50 border-amber-300 text-amber-900',
                error: 'bg-rose-50 border-rose-200 text-rose-800',
            };
            el.className = `rounded-xl px-3 py-2 text-xs font-medium border ${styles[type] || styles.info}`;
            el.textContent = message;
            el.classList.remove('hidden');
        }

        function setManualError(message) {
            const el = document.getElementById('manualInputError');
            if (!el) return;
            if (!message) {
                el.classList.add('hidden');
                el.textContent = '';
                return;
            }
            el.textContent = message;
            el.classList.remove('hidden');
        }

        function setScannerIndicator(state) {
            const indicator = document.getElementById('scannerIndicator');
            if (!indicator) return;
            const styles = {
                standby:  { cls: 'bg-wukirsari-sage text-merapiText-secondary', dot: 'bg-slate-500', label: 'Standby' },
                starting: { cls: 'bg-sky-100 text-sky-800', dot: 'bg-sky-600', label: 'Membuka...' },
                active:   { cls: 'bg-emerald-100 text-emerald-800', dot: 'bg-emerald-600', label: 'Aktif' },
                checking: { cls: 'bg-amber-100 text-amber-800', dot: 'bg-amber-600', label: 'Memeriksa...' },
                paused:   { cls: 'bg-wukirsari-sage text-merapiText-primary', dot: 'bg-slate-600', label: 'Dijeda' },
                denied:   { cls: 'bg-rose-100 text-rose-800', dot: 'bg-rose-600', label: 'Izin Ditolak' },
                notfound: { cls: 'bg-rose-100 text-rose-800', dot: 'bg-rose-600', label: 'Tidak Ada Kamera' },
                busy:     { cls: 'bg-amber-100 text-amber-800', dot: 'bg-amber-600', label: 'Kamera Dipakai' },
            };
            const s = styles[state] || styles.standby;
            indicator.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 whitespace-nowrap ${s.cls}`;
            indicator.innerHTML = `<span class="w-2 h-2 rounded-full ${s.dot}" aria-hidden="true"></span><span>${s.label}</span>`;
        }

        function setInlineFlexVisible(el, visible) {
            if (!el) return;
            el.classList.toggle('hidden', !visible);
            el.classList.toggle('inline-flex', visible);
        }

        function showCameraError(title, message, indicatorState) {
            const idle = document.getElementById('cameraIdlePlaceholder');
            const errBox = document.getElementById('cameraErrorPlaceholder');
            const errTitle = document.getElementById('cameraErrorTitle');
            const errMsg = document.getElementById('cameraErrorMessage');
            idle.classList.add('hidden');
            idle.classList.remove('flex');
            errBox.classList.remove('hidden');
            errBox.classList.add('flex');
            if (errTitle) errTitle.textContent = title;
            if (errMsg) errMsg.textContent = message;
            setScannerIndicator(indicatorState || 'denied');
            setInlineFlexVisible(document.getElementById('btnStopScan'), false);
        }

        async function refreshCameraList() {
            if (typeof Html5Qrcode === 'undefined') return;
            const select = document.getElementById('cameraSelect');
            if (!select) return;
            try {
                const cameras = await Html5Qrcode.getCameras();
                if (!cameras || !cameras.length) {
                    select.innerHTML = '<option value="">Tidak ada kamera terdeteksi</option>';
                    return;
                }
                const prev = activeCameraId || select.value;
                select.innerHTML = '';
                let preferredId = cameras[0].id;
                cameras.forEach((cam, idx) => {
                    const opt = document.createElement('option');
                    opt.value = cam.id;
                    const label = String(cam.label || '').trim();
                    if (/back|rear|belakang|environment/i.test(label)) {
                        preferredId = cam.id;
                    }
                    opt.textContent = label || `Kamera ${idx + 1}`;
                    select.appendChild(opt);
                });
                const chosen = (prev && cameras.some(c => c.id === prev)) ? prev : preferredId;
                select.value = chosen;
                if (!activeCameraId) activeCameraId = chosen;
            } catch (err) {
                console.warn('Gagal memuat daftar kamera:', err);
            }
        }

        async function onCameraSelectChange() {
            const val = document.getElementById('cameraSelect')?.value || null;
            if (!val || val === activeCameraId) return;
            activeCameraId = val;
            if (isScanning) {
                await stopScanner(true);
                await startScanner(val);
            }
        }

        function mapCameraError(err) {
            const text = `${err?.name || ''} ${err?.message || ''}`;
            if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                return {
                    state: 'denied',
                    title: 'Koneksi Tidak Aman (Non-HTTPS)',
                    message: 'Browser memblokir kamera pada koneksi HTTP. Buka halaman via HTTPS, atau gunakan Input Manual.'
                };
            }
            if (/NotAllowedError|PermissionDeniedError|permission|denied/i.test(text)) {
                return {
                    state: 'denied',
                    title: 'Izin Kamera Ditolak',
                    message: 'Aktifkan izin kamera pada pengaturan browser (ikon gembok di address bar), lalu tekan Coba Lagi.'
                };
            }
            if (/NotFoundError|DevicesNotFoundError|no camera|requested device not found/i.test(text)) {
                return {
                    state: 'notfound',
                    title: 'Kamera Tidak Ditemukan',
                    message: 'Perangkat ini tidak memiliki kamera aktif. Gunakan Input Manual kode e-tiket di samping.'
                };
            }
            if (/NotReadableError|TrackStartError|in use|busy|could not start video/i.test(text)) {
                return {
                    state: 'busy',
                    title: 'Kamera Sedang Digunakan',
                    message: 'Tutup aplikasi lain yang sedang memakai kamera (WhatsApp, Zoom, atau tab browser lain), lalu tekan Coba Lagi.'
                };
            }
            if (/OverconstrainedError/i.test(text)) {
                return {
                    state: 'notfound',
                    title: 'Kamera Tidak Mendukung Mode Ini',
                    message: 'Tidak dapat membuka kamera belakang. Gunakan Input Manual kode e-tiket.'
                };
            }
            return {
                state: 'denied',
                title: 'Kamera Gagal Dimulai',
                message: 'Tidak dapat membuka kamera di browser ini. Gunakan Input Manual kode e-tiket sebagai alternatif.'
            };
        }

        function isCameraVideoReady() {
            const video = document.querySelector('#reader video');
            if (!video) return false;
            const track = video.srcObject?.getVideoTracks?.()[0];
            const trackLive = !track || track.readyState === 'live';
            return trackLive && video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0;
        }

        function waitForCameraReady(timeoutMs = 5000) {
            return new Promise((resolve, reject) => {
                if (isCameraVideoReady()) {
                    resolve(document.querySelector('#reader video'));
                    return;
                }

                let settled = false;
                let pollTimer = null;
                let timeoutTimer = null;
                const video = document.querySelector('#reader video');

                const cleanup = () => {
                    if (pollTimer) clearInterval(pollTimer);
                    if (timeoutTimer) clearTimeout(timeoutTimer);
                    if (video) {
                        video.removeEventListener('loadeddata', check);
                        video.removeEventListener('playing', check);
                        video.removeEventListener('canplay', check);
                    }
                };

                const check = () => {
                    if (settled) return;
                    if (isCameraVideoReady()) {
                        settled = true;
                        cleanup();
                        resolve(document.querySelector('#reader video'));
                    }
                };

                if (video) {
                    video.addEventListener('loadeddata', check);
                    video.addEventListener('playing', check);
                    video.addEventListener('canplay', check);
                }

                pollTimer = setInterval(check, 100);
                timeoutTimer = setTimeout(() => {
                    if (settled) return;
                    settled = true;
                    cleanup();
                    reject(new Error('CAMERA_READY_TIMEOUT'));
                }, timeoutMs);
            });
        }

        async function startScanner(overrideCameraId = null) {
            if (isScanning || isStartingCamera) return;
            isStartingCamera = true;
            setScannerFeedback(null, '');
            setInlineFlexVisible(document.getElementById('btnStopScan'), false);

            if (typeof Html5Qrcode === 'undefined') {
                isStartingCamera = false;
                showCameraError(
                    'Pustaka Scanner Belum Termuat',
                    'Periksa koneksi internet Anda lalu muat ulang halaman, atau gunakan Input Manual.',
                    'notfound'
                );
                return;
            }

            if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                isStartingCamera = false;
                const mapped = mapCameraError(null);
                showCameraError(mapped.title, mapped.message, mapped.state);
                return;
            }

            const idle = document.getElementById('cameraIdlePlaceholder');
            const errBox = document.getElementById('cameraErrorPlaceholder');
            idle.classList.add('hidden');
            idle.classList.remove('flex');
            errBox.classList.add('hidden');
            errBox.classList.remove('flex');
            setScannerIndicator('starting');

            try {
                if (!html5QrCode) {
                    html5QrCode = new Html5Qrcode('reader');
                }

                const config = {
                    fps: 10,
                    qrbox: function(viewfinderWidth, viewfinderHeight) {
                        const side = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.68);
                        return { width: Math.max(140, side), height: Math.max(140, side) };
                    }
                };

                const selectedId = overrideCameraId || document.getElementById('cameraSelect')?.value || activeCameraId;
                const targetCamera = selectedId ? selectedId : { facingMode: 'environment' };

                await html5QrCode.start(
                    targetCamera,
                    config,
                    (decodedText) => handleQrDetected(decodedText),
                    () => { /* abaikan frame tanpa QR */ }
                );

                // Tunggu hingga video kamera benar-benar aktif & siap memindai sebelum menampilkan tombol Hentikan Scan
                const liveVideo = await waitForCameraReady(5000);
                const liveTrack = liveVideo?.srcObject?.getVideoTracks?.()[0];
                if (liveTrack) {
                    liveTrack.addEventListener('ended', () => {
                        if (isScanning) stopScanner();
                    }, { once: true });
                }

                isScanning = true;
                isPausedForLookup = false;
                if (typeof targetCamera === 'string') {
                    activeCameraId = targetCamera;
                }
                setScannerIndicator('active');
                setInlineFlexVisible(document.getElementById('btnStopScan'), true);
                await refreshCameraList();
            } catch (err) {
                console.error('Gagal memulai scanner:', err);
                try {
                    if (html5QrCode) await html5QrCode.stop();
                } catch (_) {}
                isScanning = false;
                isPausedForLookup = false;
                if (err?.message === 'CAMERA_READY_TIMEOUT') {
                    showCameraError(
                        'Kamera Belum Siap',
                        'Aliran video kamera tidak kunjung aktif. Pastikan kamera tidak dipakai aplikasi lain lalu tekan Coba Lagi.',
                        'busy'
                    );
                } else {
                    const mapped = mapCameraError(err);
                    showCameraError(mapped.title, mapped.message, mapped.state);
                }
            } finally {
                isStartingCamera = false;
            }
        }

        async function stopScanner(keepHidden = false) {
            setInlineFlexVisible(document.getElementById('btnStopScan'), false);
            if (!html5QrCode || !isScanning) {
                isScanning = false;
                isPausedForLookup = false;
                return;
            }
            try {
                await html5QrCode.stop();
            } catch (err) {
                console.warn('Gagal menghentikan scanner:', err);
            }
            isScanning = false;
            isPausedForLookup = false;

            if (!keepHidden) {
                const idle = document.getElementById('cameraIdlePlaceholder');
                idle.classList.remove('hidden');
                idle.classList.add('flex');
                setScannerIndicator('standby');
            }
        }

        function pauseCameraForLookup() {
            if (!html5QrCode || !isScanning || isPausedForLookup) return;
            try {
                html5QrCode.pause(true);
                isPausedForLookup = true;
            } catch (e) {
                // Tetap aman karena dijaga isLookupInFlight & isModalOpen
            }
        }

        function resumeCameraAfterLookup() {
            if (!html5QrCode || !isScanning || !isPausedForLookup) return;
            try {
                html5QrCode.resume();
                isPausedForLookup = false;
                setScannerIndicator('active');
            } catch (e) {
                isPausedForLookup = false;
            }
        }

        function handleQrDetected(qrText) {
            if (isLookupInFlight || isModalOpen()) return;
            const key = normalizeTokenKey(qrText);
            if (!key) return;
            const now = Date.now();
            if (key === lastScannedKey && (now - lastScannedAt) < DUPLICATE_COOLDOWN_MS) return;

            lastScannedKey = key;
            lastScannedAt = now;
            setScannerFeedback('info', 'QR terdeteksi, memeriksa data e-tiket...');
            pauseCameraForLookup();
            setScannerIndicator('checking');
            triggerHaptic();
            playBeepSound();

            performLookup(qrText, { source: 'camera' });
        }

        function handleManualLookup(e) {
            e.preventDefault();
            setManualError('');
            const input = document.getElementById('manualInputCode');
            const code = cleanManualInput(input.value);
            if (!code) {
                setManualError('Masukkan kode booking, token QR, atau link e-tiket terlebih dahulu.');
                input.focus();
                return;
            }

            const btn = document.getElementById('btnManualSubmit');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `
                <svg class="animate-spin h-4 w-4 text-white shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Memeriksa...</span>
            `;

            performLookup(code, { source: 'manual', triggerEl: btn }, () => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            });
        }

        async function pasteFromClipboard() {
            setManualError('');
            try {
                const text = await navigator.clipboard.readText();
                if (text) {
                    document.getElementById('manualInputCode').value = cleanManualInput(text);
                    document.getElementById('manualInputCode').focus();
                } else {
                    setManualError('Clipboard kosong.');
                }
            } catch (err) {
                setManualError('Izin akses clipboard ditolak. Tempel manual dengan tekan lama di kolom input.');
            }
        }

        async function performLookup(tokenOrCode, meta = {}, callback = null) {
            if (isLookupInFlight) {
                if (callback) callback();
                return;
            }
            isLookupInFlight = true;
            const source = meta.source || 'manual';
            let lookupOpenedModal = false;

            try {
                const response = await fetch(LOOKUP_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ token: tokenOrCode })
                });

                const data = await response.json().catch(() => null);

                if (response.status === 419) {
                    const msg = 'Sesi login berakhir (419). Muat ulang halaman lalu coba lagi.';
                    showToast('error', 'Sesi Berakhir', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                } else if (response.status === 401 || response.status === 403) {
                    const msg = 'Akses ditolak. Pastikan Anda masih masuk sebagai Admin aktif.';
                    showToast('error', 'Akses Ditolak', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                } else if (response.status === 404) {
                    const msg = data?.message || 'E-Tiket tidak ditemukan. Periksa kembali kode booking atau QR code.';
                    showToast('error', 'Tidak Ditemukan', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                } else if (response.status === 422) {
                    const msg = data?.message || 'Format kode booking atau token QR tidak valid.';
                    showToast('error', 'Kode Tidak Valid', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                } else if (response.status >= 500) {
                    const msg = `Server sedang bermasalah (HTTP ${response.status}). Coba lagi beberapa saat.`;
                    showToast('error', 'Gangguan Server', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                } else if (!data) {
                    const msg = `Respons server tidak valid (HTTP ${response.status}).`;
                    showToast('error', 'Respons Tidak Valid', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                } else if (response.ok && data.booking) {
                    lastModalTrigger = meta.triggerEl || document.activeElement;
                    openBookingModal(data);
                    lookupOpenedModal = true;
                    setManualError('');
                    setScannerFeedback(null, '');
                    showToast(data.status === 'error' ? 'warning' : 'success', 'E-Tiket Ditemukan', data.message || 'Data e-tiket berhasil dimuat.');
                } else {
                    const msg = data.message || 'E-Tiket tidak ditemukan.';
                    showToast('error', 'Pencarian Gagal', msg);
                    source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
                }
            } catch (err) {
                console.error('Error saat lookup:', err);
                const msg = 'Koneksi terganggu. Gagal menghubungi server untuk memeriksa e-tiket.';
                showToast('error', 'Koneksi Terganggu', msg);
                source === 'manual' ? setManualError(msg) : setScannerFeedback('error', msg);
            } finally {
                isLookupInFlight = false;
                if (callback) callback();

                if (lookupOpenedModal) {
                    if (isScanning) setScannerIndicator('paused');
                } else if (source === 'camera' && isScanning) {
                    if (cooldownTimer) clearTimeout(cooldownTimer);
                    cooldownTimer = setTimeout(() => {
                        if (!isModalOpen() && isScanning) resumeCameraAfterLookup();
                    }, 1800);
                }
            }
        }

        function openBookingModal(lookupResponse) {
            const b = lookupResponse.booking;
            currentBookingData = b;

            const waNumber = String(b.customer_phone || '').replace(/\D/g, '').replace(/^0/, '62');
            document.getElementById('modalBookingCode').textContent = `#${b.booking_code}`;
            document.getElementById('modalCustomerName').textContent = b.customer_name;
            document.getElementById('modalCustomerPhone').textContent = b.customer_phone;
            document.getElementById('modalCustomerPhoneLink').href = waNumber ? `https://wa.me/${waNumber}` : '#';
            document.getElementById('modalPackageName').textContent = b.package_name;
            document.getElementById('modalTripDate').textContent = b.trip_date;
            document.getElementById('modalTimeSlot').textContent = b.time_slot;
            document.getElementById('modalPax').textContent = b.passenger_count;
            document.getElementById('modalJeepCount').textContent = b.jeep_quantity;
            const arrival = String(b.arrival_type || '').toLowerCase();
            document.getElementById('modalArrivalType').textContent = (arrival === 'pickup' || arrival === 'shuttle') ? 'Shuttle / Dijemput' : 'Langsung ke Basecamp';

            document.getElementById('modalTotalAmount').textContent = b.formatted_total;
            document.getElementById('modalPaidAmount').textContent = b.formatted_paid;
            document.getElementById('modalRemainingAmount').textContent = b.formatted_remaining;
            document.getElementById('confirmAmountText').textContent = b.formatted_remaining;

            const badge = document.getElementById('modalStatusBadge');
            const settlementSection = document.getElementById('settlementActionSection');
            const alreadyPaidSection = document.getElementById('alreadyPaidSection');
            const warningSection = document.getElementById('warningNoticeSection');
            const btnConfirm = document.getElementById('btnConfirmSettle');
            const btnETicket = document.getElementById('btnViewETicket');

            settlementSection.classList.add('hidden');
            alreadyPaidSection.classList.add('hidden');
            warningSection.classList.add('hidden');
            setInlineFlexVisible(btnConfirm, false);
            btnConfirm.disabled = false;
            btnConfirm.innerHTML = `<svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><span id="btnConfirmText">Ya, Pelunasan Diterima</span>`;
            setInlineFlexVisible(btnETicket, true);
            btnETicket.href = sanitizeSafeUrl(b.ticket_url);
            btnETicket.innerHTML = `<svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg><span>Lihat E-Tiket</span>`;

            if (lookupResponse.code === 'DP_PAID') {
                badge.className = 'px-2 py-0.5 rounded-full text-xs font-extrabold uppercase bg-amber-300 text-amber-950';
                badge.textContent = 'DP 30%';
                settlementSection.classList.remove('hidden');
                setInlineFlexVisible(btnConfirm, true);
                document.getElementById('btnConfirmText').textContent = `Ya, Pelunasan Diterima (${b.formatted_remaining})`;
            } else if (lookupResponse.code === 'FULL_PAID') {
                badge.className = 'px-2 py-0.5 rounded-full text-xs font-extrabold uppercase bg-emerald-300 text-emerald-950';
                badge.textContent = 'LUNAS';
                alreadyPaidSection.classList.remove('hidden');
                if (lookupResponse.settlement_info) {
                    const si = lookupResponse.settlement_info;
                    const adminText = si.admin_name ? ` oleh ${si.admin_name}` : '';
                    document.getElementById('settleInfoDetails').textContent =
                        `Pelunasan tercatat: ${si.amount} via ${si.method}${adminText} pada ${si.paid_at}`;
                } else {
                    document.getElementById('settleInfoDetails').textContent = '';
                }
            } else {
                const isPendingCash = Boolean(lookupResponse.has_pending_cash && lookupResponse.admin_scan_url);
                badge.className = isPendingCash
                    ? 'px-2 py-0.5 rounded-full text-xs font-extrabold uppercase bg-amber-300 text-amber-950'
                    : 'px-2 py-0.5 rounded-full text-xs font-extrabold uppercase bg-rose-300 text-rose-950';
                badge.textContent = isPendingCash ? 'TUNAI PENDING' : b.booking_status;
                warningSection.classList.remove('hidden');
                document.getElementById('warningNoticeTitle').textContent = isPendingCash
                    ? `Menunggu Bayar Tunai (${lookupResponse.pending_cash_amount || ''})`
                    : `Perhatian: Status ${b.booking_status}`;
                document.getElementById('warningNoticeMessage').textContent = lookupResponse.message;
                if (isPendingCash) {
                    btnETicket.href = sanitizeSafeUrl(lookupResponse.admin_scan_url);
                    btnETicket.textContent = 'Konfirmasi Tunai';
                }
            }

            const modal = document.getElementById('bookingModal');
            modal.classList.remove('hidden');
            const closeBtn = modal.querySelector('button[onclick="closeModal()"]');
            if (closeBtn) closeBtn.focus();
        }

        function closeModal(resumeScanner = true) {
            document.getElementById('bookingModal').classList.add('hidden');
            currentBookingData = null;
            if (resumeScanner && isScanning && isPausedForLookup) {
                lastScannedAt = Date.now();
                resumeCameraAfterLookup();
            }
            if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
                try { lastModalTrigger.focus(); } catch (e) {}
            }
        }

        function rescanFromModal() {
            lastScannedKey = '';
            lastScannedAt = 0;
            if (cooldownTimer) clearTimeout(cooldownTimer);
            setScannerFeedback(null, '');
            document.getElementById('bookingModal').classList.add('hidden');
            currentBookingData = null;

            if (isScanning) {
                resumeCameraAfterLookup();
            } else {
                startScanner();
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && isModalOpen()) {
                closeModal();
            }
        });

        function togglePaymentMethod(radio) {
            selectedMethod = radio.value;
            const labelCash = document.getElementById('labelMethodCash');
            const labelTransfer = document.getElementById('labelMethodTransfer');
            const indCash = document.getElementById('indicatorCash');
            const indTransfer = document.getElementById('indicatorTransfer');

            const activeLabel = 'relative flex flex-col p-3 rounded-xl border-2 border-emerald-700 bg-emerald-50/50 transition-colors focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2';
            const idleLabel = 'relative flex flex-col p-3 rounded-xl border-2 border-wukirsari-border bg-white transition-colors hover:bg-wukirsari-cream focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2';
            const activeDot = 'w-4 h-4 rounded-full border-2 border-emerald-700 bg-emerald-700 flex items-center justify-center';
            const idleDot = 'w-4 h-4 rounded-full border-2 border-wukirsari-border bg-white flex items-center justify-center';

            if (selectedMethod === 'CASH') {
                labelCash.className = activeLabel;
                labelTransfer.className = idleLabel;
                indCash.className = activeDot;
                indTransfer.className = idleDot;
            } else {
                labelCash.className = idleLabel;
                labelTransfer.className = activeLabel;
                indCash.className = idleDot;
                indTransfer.className = activeDot;
            }
        }

        async function submitSettlement() {
            if (!currentBookingData) return;

            const btnConfirm = document.getElementById('btnConfirmSettle');
            const origHtml = btnConfirm.innerHTML;
            btnConfirm.disabled = true;
            btnConfirm.innerHTML = `
                <svg class="animate-spin h-4 w-4 text-white shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Memproses...</span>
            `;

            try {
                const response = await fetch(SETTLE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        booking_id: currentBookingData.id,
                        payment_method: selectedMethod
                    })
                });

                const resData = await response.json().catch(() => null);

                if (response.status === 419) {
                    showToast('error', 'Sesi Berakhir', 'Sesi login Anda habis (419). Silakan muat ulang halaman lalu coba lagi.');
                    btnConfirm.disabled = false;
                    btnConfirm.innerHTML = origHtml;
                } else if (response.status === 401 || response.status === 403) {
                    showToast('error', 'Akses Ditolak', 'Pastikan Anda masih masuk sebagai Admin aktif.');
                    btnConfirm.disabled = false;
                    btnConfirm.innerHTML = origHtml;
                } else if (!resData) {
                    showToast('error', 'Respons Tidak Valid', `Server mengembalikan respons tidak terduga (HTTP ${response.status}).`);
                    btnConfirm.disabled = false;
                    btnConfirm.innerHTML = origHtml;
                } else if (response.ok && resData.status === 'success') {
                    triggerHaptic();
                    playBeepSound();
                    showToast('success', 'Pelunasan Berhasil', resData.message);

                    document.getElementById('modalStatusBadge').className = 'px-2 py-0.5 rounded-full text-xs font-extrabold uppercase bg-emerald-300 text-emerald-950';
                    document.getElementById('modalStatusBadge').textContent = 'LUNAS';
                    document.getElementById('modalRemainingAmount').textContent = 'Rp 0';
                    document.getElementById('settlementActionSection').classList.add('hidden');
                    setInlineFlexVisible(btnConfirm, false);
                    document.getElementById('alreadyPaidSection').classList.remove('hidden');
                    const settleAdminText = resData.data.admin_name ? ` oleh ${resData.data.admin_name}` : '';
                    document.getElementById('settleInfoDetails').textContent =
                        `Pelunasan tercatat: ${resData.data.formatted_remaining_paid} via ${resData.data.payment_method}${settleAdminText} pada ${resData.data.paid_at}`;

                    prependSettlementRow(resData.data);
                } else {
                    showToast('error', 'Gagal Memproses Pelunasan', resData.message || 'Terjadi kesalahan sistem.');
                    if (response.status === 409 && currentBookingData && currentBookingData.booking_code) {
                        const refreshCode = currentBookingData.booking_code;
                        btnConfirm.disabled = true;
                        setTimeout(() => performLookup(refreshCode, { source: 'manual' }), 350);
                    } else {
                        btnConfirm.disabled = false;
                        btnConfirm.innerHTML = origHtml;
                    }
                }
            } catch (err) {
                console.error('Error saat submit pelunasan:', err);
                showToast('error', 'Koneksi Terputus', 'Gagal mengirim konfirmasi pelunasan ke server.');
                btnConfirm.disabled = false;
                btnConfirm.innerHTML = origHtml;
            }
        }

        function sanitizeSafeUrl(url) {
            if (typeof url !== 'string' || url.trim() === '') return '#';
            try {
                const parsed = new URL(url, window.location.origin);
                if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
                    return parsed.href;
                }
            } catch (e) {
                // URL tidak valid
            }
            return '#';
        }

        function createSvgIcon(paths, className) {
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('class', className);
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('aria-hidden', 'true');
            paths.forEach(p => {
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('stroke-width', p.width || '2');
                path.setAttribute('d', p.d);
                svg.appendChild(path);
            });
            return svg;
        }

        function prependSettlementRow(data) {
            // 1. Desktop table row
            const tbody = document.getElementById('settlementsTableBody');
            const emptyRow = document.getElementById('emptySettlementsRow');
            if (emptyRow) emptyRow.remove();

            if (tbody) {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-wukirsari-cream/70 transition-colors bg-emerald-50/50';

                const tdTime = document.createElement('td');
                tdTime.className = 'py-3.5 px-4 text-merapiText-secondary whitespace-nowrap';
                tdTime.textContent = data.paid_at || '-';

                const tdCode = document.createElement('td');
                tdCode.className = 'py-3.5 px-4 font-display tabular-nums tracking-wide font-bold text-merapiText-primary whitespace-nowrap';
                tdCode.textContent = data.booking_code || '-';

                const tdCustomer = document.createElement('td');
                tdCustomer.className = 'py-3.5 px-4 font-semibold text-merapiText-primary';
                tdCustomer.textContent = data.customer_name || '-';

                const tdPackage = document.createElement('td');
                tdPackage.className = 'py-3.5 px-4 text-merapiText-primary';
                tdPackage.textContent = data.package_name || '-';

                const tdAmount = document.createElement('td');
                tdAmount.className = 'py-3.5 px-4 text-right font-bold text-emerald-700 money';
                tdAmount.textContent = data.formatted_remaining_paid || '-';

                const tdMethod = document.createElement('td');
                tdMethod.className = 'py-3.5 px-4';
                const methodBadge = document.createElement('span');
                methodBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-wukirsari-sage text-merapiText-primary';
                methodBadge.textContent = data.payment_method || '-';
                tdMethod.appendChild(methodBadge);

                const tdAdmin = document.createElement('td');
                tdAdmin.className = 'py-3.5 px-4 font-semibold text-merapiText-primary whitespace-nowrap';
                tdAdmin.textContent = data.admin_name || 'Admin Loket';

                const tdStatus = document.createElement('td');
                tdStatus.className = 'py-3.5 px-4';
                const statusBadge = document.createElement('span');
                statusBadge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800';
                statusBadge.appendChild(createSvgIcon([{ d: 'M5 13l4 4L19 7', width: '2.5' }], 'w-3 h-3 text-emerald-700'));
                statusBadge.appendChild(document.createTextNode('LUNAS'));
                tdStatus.appendChild(statusBadge);

                const tdAction = document.createElement('td');
                tdAction.className = 'py-3.5 px-4 text-right whitespace-nowrap';
                const ticketLink = document.createElement('a');
                ticketLink.href = sanitizeSafeUrl(data.ticket_url);
                ticketLink.target = '_blank';
                ticketLink.rel = 'noopener noreferrer';
                ticketLink.className = 'btn-sm inline-flex items-center gap-1 px-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 hover:bg-emerald-100 transition-colors';
                ticketLink.appendChild(createSvgIcon([
                    { d: 'M15 12a3 3 0 11-6 0 3 3 0 016 0z' },
                    { d: 'M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z' }
                ], 'w-3.5 h-3.5'));
                const ticketText = document.createElement('span');
                ticketText.textContent = 'E-Tiket';
                ticketLink.appendChild(ticketText);
                tdAction.appendChild(ticketLink);

                tr.append(tdTime, tdCode, tdCustomer, tdPackage, tdAmount, tdMethod, tdAdmin, tdStatus, tdAction);
                tbody.insertBefore(tr, tbody.firstChild);

                setTimeout(() => tr.classList.remove('bg-emerald-50/50'), 3000);
            }

            // 2. Mobile card list
            const mobileList = document.getElementById('settlementsMobileList');
            const emptyMobile = document.getElementById('emptySettlementsMobile');
            if (emptyMobile) emptyMobile.remove();

            if (mobileList) {
                const card = document.createElement('div');
                card.className = 'p-4 space-y-3 bg-emerald-50/40 rounded-2xl border border-emerald-300 shadow-2xs transition-colors';

                const top = document.createElement('div');
                top.className = 'flex items-start justify-between gap-2';
                const info = document.createElement('div');
                info.className = 'min-w-0';
                const codeSpan = document.createElement('span');
                codeSpan.className = 'font-display tabular-nums tracking-wide font-bold text-sm text-merapiText-primary block whitespace-nowrap';
                codeSpan.textContent = data.booking_code || '-';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'text-xs font-semibold text-merapiText-secondary block truncate';
                nameSpan.textContent = data.customer_name || 'Pelanggan Loket';
                info.append(codeSpan, nameSpan);
                const badge = document.createElement('span');
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0';
                badge.textContent = 'LUNAS';
                top.append(info, badge);

                const amt = document.createElement('div');
                amt.className = 'text-base font-bold text-emerald-800 font-display money';
                amt.textContent = data.formatted_remaining_paid || '-';

                const footer = document.createElement('div');
                footer.className = 'pt-2.5 border-t border-wukirsari-border/70 flex items-center justify-between gap-2';
                const pkg = document.createElement('span');
                pkg.className = 'text-xs text-merapiText-muted min-w-0 truncate';
                pkg.textContent = data.package_name || 'Paket Trip Jeep';
                const link = document.createElement('a');
                link.href = sanitizeSafeUrl(data.ticket_url);
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'btn-sm inline-flex items-center gap-1.5 px-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 hover:bg-emerald-100 transition-colors whitespace-nowrap shrink-0';
                link.appendChild(createSvgIcon([
                    { d: 'M15 12a3 3 0 11-6 0 3 3 0 016 0z' },
                    { d: 'M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z' }
                ], 'w-4 h-4 shrink-0'));
                const linkSpan = document.createElement('span');
                linkSpan.textContent = 'E-Tiket';
                link.appendChild(linkSpan);
                footer.append(pkg, link);

                card.append(top, amt, footer);
                mobileList.insertBefore(card, mobileList.firstChild);

                setTimeout(() => {
                    card.classList.remove('bg-emerald-50/40', 'border-emerald-300');
                    card.classList.add('bg-white', 'border-wukirsari-border');
                }, 3000);
            }

            // 3. Perbarui badge jumlah riwayat
            const countBadge = document.getElementById('settlementsCountBadge');
            if (countBadge && tbody) {
                const count = tbody.querySelectorAll('tr').length;
                countBadge.textContent = `${count} transaksi terakhir`;
            }
        }

        function showToast(type, title, message) {
            if (typeof window.showToast === 'function') {
                window.showToast(`${title}: ${message}`, type === 'danger' ? 'error' : type);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const sop = document.getElementById('sopDetails');
            if (sop && window.matchMedia('(min-width: 1024px)').matches) {
                sop.open = true;
            }
            refreshCameraList();
        });

        window.addEventListener('beforeunload', function() {
            if (isScanning && html5QrCode) {
                try { html5QrCode.stop(); } catch (e) {}
            }
        });
    </script>
</x-admin-layout>
