<x-admin-layout :title="'Verifikasi Tiket ' . ($booking?->booking_code ?? $code) . ' | Jeep Wukirsari'">

    <!-- Header Banner -->
    <x-admin.header title="Verifikasi Tiket" subtitle="Scan QR Code untuk verifikasi dan pelunasan tiket di loket basecamp.">
        <x-slot:actions>
            <a href="{{ route('admin.bookings') }}" class="btn-sm inline-flex items-center gap-2 px-4 rounded-xl bg-wukirsari-sage hover:bg-slate-200 text-merapiText-primary text-xs font-semibold transition-colors border border-wukirsari-border">
                <x-icon name="arrow-left" class="w-3.5 h-3.5 shrink-0" />
                <span>Semua Booking</span>
            </a>
        </x-slot:actions>
    </x-admin.header>

    <!-- Page Content -->
    <main class="flex-1 px-4 sm:px-8 py-6 sm:py-8">

            @if(!$booking)
            <div class="max-w-lg mx-auto text-center py-16">
                <div class="w-20 h-20 rounded-3xl bg-rose-100 flex items-center justify-center mx-auto mb-5">
                    <svg aria-hidden="true" class="w-10 h-10 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                </div>
                <h2 class="text-xl font-extrabold text-merapiText-primary mb-2">Tiket Tidak Ditemukan</h2>
                <p class="text-sm text-merapiText-secondary mb-2">Kode booking <strong class="font-bold text-merapiText-primary">{{ strtoupper($code) }}</strong> tidak ditemukan dalam sistem.</p>
                <p class="text-xs text-merapiText-muted mb-8">QR Code mungkin tidak valid atau booking telah dihapus dari sistem.</p>
                <a href="{{ route('admin.bookings') }}" class="btn-md inline-flex items-center gap-2 px-6 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-dark text-white text-sm font-bold transition-colors shadow-sm">
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>Kembali ke Manajemen Booking</span>
                </a>
            </div>

            @else
            <div class="max-w-2xl mx-auto space-y-5">

                {{-- Status Badge --}}
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <x-badge :status="$booking->booking_status" :dot="true" />
                    <span class="text-xs text-merapiText-muted font-display tabular-nums tracking-wide">{{ $booking->booking_code }}</span>
                </div>

                {{-- Informasi Wisatawan --}}
                <div class="bg-white rounded-2xl border border-wukirsari-border shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-wukirsari-border bg-wukirsari-cream">
                        <h2 class="text-sm font-bold text-merapiText-primary flex items-center gap-2">
                            <svg aria-hidden="true" class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Informasi Wisatawan</span>
                        </h2>
                    </div>
                    <div class="px-5 py-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Nama Wisatawan</span>
                            <span class="font-semibold text-merapiText-primary">{{ $booking->customer_name }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">No. WhatsApp</span>
                            <span class="font-semibold text-merapiText-primary tabular-nums">{{ $booking->customer_phone }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Kode Booking</span>
                            <span class="font-display tabular-nums tracking-wide font-bold text-wukirsari-primary">{{ $booking->booking_code }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Tanggal Booking</span>
                            <span class="font-semibold text-merapiText-primary tabular-nums">{{ $booking->created_at?->translatedFormat('d F Y') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Detail Trip --}}
                <div class="bg-white rounded-2xl border border-wukirsari-border shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-wukirsari-border bg-wukirsari-cream">
                        <h2 class="text-sm font-bold text-merapiText-primary flex items-center gap-2">
                            <svg aria-hidden="true" class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Detail Trip</span>
                        </h2>
                    </div>
                    <div class="px-5 py-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Paket Wisata</span>
                            <span class="font-semibold text-merapiText-primary">{{ $booking->package?->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Tanggal Trip</span>
                            <span class="font-semibold text-merapiText-primary tabular-nums">
                                {{ $booking->trip_date?->translatedFormat('l, d F Y') ?? '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Sesi Waktu</span>
                            <span class="font-semibold text-merapiText-primary">{{ $booking->slot?->slot_label ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Jumlah Jeep</span>
                            <span class="font-semibold text-merapiText-primary tabular-nums">{{ $booking->jeep_quantity }} Unit</span>
                        </div>
                        @if($booking->assignments->isNotEmpty())
                        <div>
                            <span class="text-xs text-merapiText-muted block mb-0.5">Armada &amp; Driver</span>
                            @foreach($booking->assignments as $assign)
                            <span class="font-semibold text-merapiText-primary block">
                                {{ $assign->jeep?->model_name ?? 'Jeep' }}
                                @if($assign->driver) - {{ $assign->driver->full_name }} @endif
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Ringkasan Pembayaran --}}
                <div class="bg-white rounded-2xl border border-wukirsari-border shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-wukirsari-border bg-wukirsari-cream">
                        <h2 class="text-sm font-bold text-merapiText-primary flex items-center gap-2">
                            <svg aria-hidden="true" class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Ringkasan Pembayaran</span>
                        </h2>
                    </div>
                    <div class="px-5 py-4 space-y-3">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-merapiText-secondary">Total Tagihan</span>
                            <span class="font-bold text-merapiText-primary money">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-merapiText-secondary">Sudah Dibayar</span>
                            <span class="font-bold text-emerald-700 money">Rp {{ number_format($booking->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        @if($booking->remaining_amount > 0)
                        <div class="flex items-center justify-between gap-3 text-sm border-t border-wukirsari-border pt-3 mt-1">
                            <span class="font-bold text-merapiText-primary">Sisa Tagihan</span>
                            <span class="font-extrabold text-amber-700 text-base money">Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                        @else
                        <div class="flex items-center justify-between text-sm border-t border-wukirsari-border pt-3 mt-1">
                            <span class="font-bold text-merapiText-primary">Sisa Tagihan</span>
                            <span class="font-extrabold text-emerald-700 text-base">Lunas</span>
                        </div>
                        @endif

                        {{-- Riwayat pembayaran --}}
                        @if($booking->payments->isNotEmpty())
                        <div class="border-t border-wukirsari-border pt-3 mt-1 space-y-2">
                            <span class="text-xs text-merapiText-muted font-semibold block">Riwayat Pembayaran</span>
                            @foreach($booking->payments as $pay)
                            <div class="flex items-center justify-between gap-3 text-xs text-merapiText-secondary">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $pay->payment_status === 'SETTLED' || $pay->payment_status === 'settlement' ? 'bg-emerald-500' : 'bg-amber-400' }}" aria-hidden="true"></span>
                                    <span>{{ $pay->payment_type ?? $pay->payment_method ?? 'Pembayaran' }}</span>
                                    @if($pay->paid_at)
                                    <span class="text-merapiText-muted tabular-nums">({{ $pay->paid_at?->format('d/m/Y H:i') }})</span>
                                    @endif
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-semibold money">Rp {{ number_format($pay->gross_amount, 0, ',', '.') }}</span>
                                    @if(!empty($pay->admin_fee) && $pay->admin_fee > 0)
                                    <span class="text-xs text-merapiText-muted block money">(Termasuk admin Rp {{ number_format($pay->admin_fee, 0, ',', '.') }})</span>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

                @if($booking->booking_status === 'FULL_PAID')
                {{-- Lunas --}}
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-5 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 border border-emerald-200 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg aria-hidden="true" class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-emerald-900 text-sm mb-1 inline-flex items-center gap-1">
                            <span>Pembayaran Lunas</span>
                            <x-icon name="check" class="w-4 h-4 text-emerald-700 shrink-0" />
                        </h3>
                        <p class="text-xs text-emerald-800 leading-relaxed">
                            Seluruh tagihan sebesar <strong class="money">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong> telah dilunasi.
                            Wisatawan dapat langsung berangkat trip sesuai jadwal.
                        </p>
                    </div>
                </div>

                @elseif($booking->booking_status === 'COMPLETED')
                {{-- Selesai --}}
                <div class="bg-slate-100 border border-slate-300 rounded-2xl px-5 py-5 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg aria-hidden="true" class="w-6 h-6 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm mb-1">Trip Selesai</h3>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            Booking ini telah selesai dilaksanakan. Tidak ada tindakan pembayaran atau check-in lanjutan yang diperlukan.
                        </p>
                    </div>
                </div>

                @elseif($booking->booking_status === 'DP_PAID')
                {{-- DP Paid: tombol pelunasan --}}
                <div class="bg-amber-50 border border-amber-200 rounded-2xl px-5 py-5 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center shrink-0" aria-hidden="true">
                            <svg aria-hidden="true" class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-extrabold text-amber-900 text-sm mb-2">Sisa Tagihan Belum Dilunasi</h3>
                            <div class="space-y-1.5 text-xs text-amber-900 divide-y divide-amber-200/70">
                                <div class="flex items-center justify-between gap-3 pb-1.5">
                                    <span class="text-amber-800">DP Dibayar Wisatawan</span>
                                    <strong class="font-bold text-amber-950 money">Rp {{ number_format($booking->paid_amount, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex items-center justify-between gap-3 pt-1.5">
                                    <span class="font-semibold text-amber-900">Pelunasan Sisa Tagihan</span>
                                    <strong class="font-extrabold text-amber-950 money">Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                            <p class="text-xs text-amber-800 leading-relaxed mt-2">
                                Tagih dan terima pelunasan sisa sebelum wisatawan berangkat trip.
                            </p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.settle_ticket', $booking->booking_code) }}"
                        data-confirm-message="Konfirmasi bahwa Anda telah menerima uang tunai sebesar <strong>Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</strong> dari <strong>{{ $booking->customer_name }}</strong> sebagai pelunasan booking <strong>{{ $booking->booking_code }}</strong>.<br><br>Tindakan ini tidak dapat dibatalkan."
                        data-confirm-title="Konfirmasi Pelunasan Diterima"
                        data-confirm-type="success"
                        data-confirm-text="Ya, Pelunasan Diterima"
                        data-confirm-cancel="Batal"
                    >
                        @csrf
                        <button type="submit" class="btn-lg w-full flex items-center justify-center gap-2.5 px-6 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-dark text-white font-bold text-sm transition-colors shadow-sm hover:shadow-md cursor-pointer">
                            <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Pelunasan Diterima: <span class="money">Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</span></span>
                        </button>
                    </form>
                </div>

                @elseif($booking->booking_status === 'PENDING' && !empty($pendingCash))
                {{-- Menunggu Pembayaran Tunai di Loket --}}
                <div class="bg-amber-50 border border-amber-200 rounded-2xl px-5 py-5 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center shrink-0" aria-hidden="true">
                            <svg aria-hidden="true" class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-amber-900 text-sm mb-1">Menunggu Pembayaran Tunai di Loket</h3>
                            <p class="text-xs text-amber-800 leading-relaxed">
                                Terima uang tunai sebesar <strong class="money">Rp {{ number_format($pendingCash->gross_amount, 0, ',', '.') }}</strong> dari <strong>{{ $booking->customer_name }}</strong>, lalu konfirmasi di bawah untuk menerbitkan E-Tiket resmi.
                            </p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.confirm_cash', $booking->id) }}"
                        data-confirm-message="Konfirmasi penerimaan pembayaran kasir <strong class='text-emerald-700 font-bold'>Rp {{ number_format($pendingCash->gross_amount, 0, ',', '.') }}</strong> untuk booking <strong class='font-bold text-emerald-800'>#{{ $booking->booking_code }}</strong> ({{ $booking->customer_name }})?"
                        data-confirm-title="Konfirmasi Pembayaran Tunai"
                        data-confirm-type="success"
                        data-confirm-text="Ya, Tunai Diterima"
                        data-confirm-cancel="Batal"
                    >
                        @csrf
                        <button type="submit" class="btn-lg w-full flex items-center justify-center gap-2.5 px-6 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-dark text-white font-bold text-sm transition-colors shadow-sm hover:shadow-md cursor-pointer">
                            <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Terima Pembayaran Tunai: <span class="money">Rp {{ number_format($pendingCash->gross_amount, 0, ',', '.') }}</span></span>
                        </button>
                    </form>
                </div>

                @elseif($booking->booking_status === 'PENDING' || $booking->booking_status === 'WAITING_CONFIRMATION')
                {{-- Pending --}}
                <div class="bg-wukirsari-cream border border-wukirsari-border rounded-2xl px-5 py-5 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-wukirsari-sage border border-wukirsari-border flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg aria-hidden="true" class="w-6 h-6 text-merapiText-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-merapiText-primary text-sm mb-1">Belum Ada Pembayaran</h3>
                        <p class="text-xs text-merapiText-secondary leading-relaxed">
                            Booking ini masih dalam status menunggu. Wisatawan belum melakukan pembayaran apapun.
                            Arahkan ke loket untuk memilih metode pembayaran.
                        </p>
                    </div>
                </div>

                @elseif($booking->booking_status === 'CANCELLED')
                {{-- Cancelled --}}
                <div class="bg-rose-50 border border-rose-200 rounded-2xl px-5 py-5 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-rose-100 border border-rose-200 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg aria-hidden="true" class="w-6 h-6 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-rose-800 text-sm mb-1">Booking Dibatalkan</h3>
                        <p class="text-xs text-rose-700 leading-relaxed">
                            Booking ini telah dibatalkan dan tidak dapat diproses lebih lanjut.
                        </p>
                    </div>
                </div>
                @endif

                {{-- Tombol kembali --}}
                <div class="flex justify-center pt-2">
                    <a href="{{ route('admin.bookings') }}" class="btn-sm inline-flex items-center gap-2 px-5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-secondary text-xs font-semibold transition-colors">
                        <svg aria-hidden="true" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span>Kembali ke Manajemen Booking</span>
                    </a>
                </div>

            </div>
            @endif

        </main>

</x-admin-layout>
