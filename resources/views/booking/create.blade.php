@extends('layouts.app')
 
@section('title', 'Formulir Pemesanan Jeep | Jeep Wukirsari Adventure')
 
@section('content')

<div class="bg-wukirsari-cream min-h-screen pt-6 sm:pt-12 lg:pb-12 pb-[calc(7rem+env(safe-area-inset-bottom))] sm:pb-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">
        
        <!-- Breadcrumb / Tombol Kembali -->
        <div class="flex items-center justify-between flex-wrap gap-4">
            <a href="{{ route('home') }}#paket" class="btn-sm inline-flex items-center gap-2 px-4 rounded-full bg-white border border-wukirsari-border text-merapiText-secondary hover:text-wukirsari-primary hover:border-wukirsari-primary shadow-xs transition-all group">
                <svg class="w-4 h-4 text-wukirsari-primary group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Kembali ke Pilihan Paket</span>
            </a>
        </div>

        <x-stepper :step="1" />

        <!-- Judul Halaman -->
        <div class="space-y-1.5">
            <h1 class="text-[28px] sm:text-4xl font-extrabold text-merapiText-primary font-display tracking-tight">
                Pemesanan Jeep Wukirsari
            </h1>
            <p class="text-merapiText-secondary text-xs sm:text-sm max-w-2xl">
                Pilih paket wisata lereng Merapi, tentukan jadwal keberangkatan, dan nikmati opsi pembayaran instan (Lunas 100% atau Uang Muka DP 30%).
            </p>
        </div>

        @if(session('info'))
        <x-alert type="info" :message="session('info')" />
        @endif

        @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-3xl text-xs sm:text-sm font-semibold shadow-xs flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-icon name="info" class="w-4 h-4 text-rose-700 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="btn-icon rounded-full inline-flex items-center justify-center text-rose-700 hover:text-rose-950 hover:bg-rose-100 cursor-pointer shrink-0 transition-colors" aria-label="Tutup pesan">
                <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
            </button>
        </div>
        @endif

        @if(!empty($activePendingBooking))
        <div class="p-4 sm:p-5 bg-amber-50 border border-amber-200 text-amber-950 rounded-3xl shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4" role="alert">
            <div class="space-y-1 text-xs sm:text-sm min-w-0">
                <strong class="block font-bold text-amber-900">
                    Anda memiliki pesanan yang belum dibayar ({{ $activePendingBooking->booking_code }})
                </strong>
                <p class="text-xs text-amber-900/90 leading-relaxed">
                    {{ $activePendingBooking->package?->name ?? 'Paket Jeep' }} &middot;
                    {{ $activePendingBooking->trip_date?->format('d/m/Y') ?? '-' }}
                    @if($activePendingBooking->lock_expires_at)
                        &middot; Batas bayar <strong>{{ $activePendingBooking->lock_expires_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('booking.payment', $activePendingBooking->booking_code) }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-xs font-bold transition-colors whitespace-nowrap">
                    Lanjutkan Pembayaran
                </a>
                <form action="{{ route('booking.cancel_pending', $activePendingBooking->booking_code) }}" method="POST"
                      onsubmit="if(this.dataset.submitted==='1'){return false;} this.dataset.submitted='1'; const b=this.querySelector('button[type=submit]'); if(b){b.disabled=true; b.classList.add('opacity-60','cursor-wait');}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-full border border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold transition-colors whitespace-nowrap cursor-pointer">
                        Batalkan Pesanan
                    </button>
                </form>
            </div>
        </div>
        @endif

        @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-3xl text-xs sm:text-sm font-semibold shadow-xs flex items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-icon name="info" class="w-4 h-4 text-rose-700 shrink-0" />
                <span>{{ $errors->first() }}</span>
                @if(session('pending_redirect_code'))
                    <a href="{{ route('booking.payment', session('pending_redirect_code')) }}" class="underline font-bold text-rose-900">
                        Lanjutkan #{{ session('pending_redirect_code') }}
                    </a>
                @endif
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="btn-icon rounded-full inline-flex items-center justify-center text-rose-700 hover:text-rose-950 hover:bg-rose-100 cursor-pointer shrink-0 transition-colors" aria-label="Tutup pesan">
                <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
            </button>
        </div>
        @endif
 
        <!-- Form Pengiriman Data ke BookingController@store -->
        <form id="bookForm" action="{{ route('booking.store') }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="package_id">
            <input type="hidden" name="slot_id">
            <input type="hidden" name="trip_date">
            <input type="hidden" name="passenger_count">
            <input type="hidden" name="jeep_quantity">
            <input type="hidden" name="arrival_type" value="self_drive">
            <input type="hidden" name="customer_name">
            <input type="hidden" name="customer_phone">
            <input type="hidden" name="customer_email">
            <input type="hidden" name="payment_mode">
            <input type="hidden" name="notes">
        </form>
 
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Kolom Kiri: 4 Kartu Formulir (lg:col-span-8) -->
            <div class="lg:col-span-8 space-y-6">
                <!-- 1. PILIH PAKET -->
                <section class="bg-white rounded-3xl border border-wukirsari-border shadow-xs p-4 sm:p-7 space-y-5" data-sec="1">
                    <div class="flex items-center gap-3 pb-3 border-b border-wukirsari-border/70">
                        <span class="w-8 h-8 rounded-xl bg-wukirsari-primary text-white text-sm font-bold flex items-center justify-center font-display shadow-xs shrink-0">1</span>
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Pilih Paket Wisata</h2>
                            <p class="text-xs text-merapiText-secondary">Tarif dihitung per unit armada jeep (kapasitas 1–4 orang/jeep).</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" id="pkgs">
                        <p class="col-span-full text-xs text-merapiText-secondary py-4 text-center">Memuat daftar paket wisata...</p>
                    </div>
                </section>
 
                <!-- 2. JADWAL & SESI TRIP -->
                <section class="bg-white rounded-3xl border border-wukirsari-border shadow-xs p-4 sm:p-7 space-y-5" data-sec="2">
                    <div class="flex items-center justify-between pb-3 border-b border-wukirsari-border/70 flex-wrap gap-2">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-wukirsari-primary text-white text-sm font-bold flex items-center justify-center font-display shadow-xs shrink-0">2</span>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Pilih Tanggal & Jam Trip</h2>
                                <p class="text-xs text-merapiText-secondary">Deteksi otomatis ketersediaan jadwal & status bookingan armada jeep.</p>
                            </div>
                        </div>
                        <button type="button" id="toggleCalBtn" class="btn-sm inline-flex items-center gap-1.5 px-3 rounded-full border border-wukirsari-border hover:border-wukirsari-primary/50 bg-wukirsari-cream hover:bg-wukirsari-sage text-merapiText-primary transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-wukirsari-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span id="toggleCalText">Sembunyikan Kalender</span>
                        </button>
                    </div>

                    <!-- Kalender Visual Interaktif -->
                    <div id="interactiveCalendar" class="p-3.5 sm:p-5 rounded-lg bg-wukirsari-cream/90 border border-wukirsari-border space-y-3 transition-all">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm sm:text-base text-merapiText-primary font-display" id="calMonthTitle">November 2026</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" id="calPrevBtn" aria-label="Bulan Sebelumnya" class="btn-icon rounded-full bg-white border border-wukirsari-border hover:bg-wukirsari-sage text-merapiText-primary flex items-center justify-center transition-all cursor-pointer" title="Bulan Sebelumnya">
                                    <svg class="w-4 h-4 -translate-x-px shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button type="button" id="calTodayBtn" class="btn-sm px-3 rounded-full bg-white border border-wukirsari-border hover:bg-wukirsari-sage text-merapiText-primary transition-all cursor-pointer">
                                    Hari Ini
                                </button>
                                <button type="button" id="calNextBtn" aria-label="Bulan Berikutnya" class="btn-icon rounded-full bg-white border border-wukirsari-border hover:bg-wukirsari-sage text-merapiText-primary flex items-center justify-center transition-all cursor-pointer" title="Bulan Berikutnya">
                                    <svg class="w-4 h-4 translate-x-px shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Baris Nama Hari -->
                        <div class="grid grid-cols-7 gap-1 text-center text-xs sm:text-xs font-bold text-merapiText-muted pb-1 border-b border-wukirsari-border/60">
                            <div class="text-rose-700">Min</div><div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div class="text-emerald-700">Sab</div>
                        </div>

                        <!-- Grid Tanggal Bulanan -->
                        <div class="grid grid-cols-7 gap-0.5 sm:gap-1.5 tabular-nums" id="calGrid">
                            <!-- Dihasilkan dinamis oleh JavaScript -->
                        </div>

                        <div class="pt-2 border-t border-wukirsari-border/60 flex flex-wrap items-center justify-between text-xs text-xs text-merapiText-secondary gap-2">
                            <span></span>
                            <span class="text-xs text-merapiText-muted">Klik tanggal pada kalender untuk memilih trip</span>
                        </div>
                    </div>

                    <!-- Penyimpan tanggal (disembunyikan; tanggal dipilih lewat kalender visual) -->
                    <input id="date" type="hidden" value="{{ $defaultDate ?? '' }}">

                    <div id="calSeparator" class="border-t border-wukirsari-border my-4"></div>

                    <!-- Panel Jadwal Tanggal Terpilih -->
                    <div id="dateDetectionBox" class="space-y-3.5 transition-all tabular-nums">
                        <div class="pb-2.5 border-b border-wukirsari-border/70">
                            <h3 class="text-xs sm:text-sm font-bold text-merapiText-primary font-display" id="detDateTitle">Jadwal Tanggal: ...</h3>
                            <p class="text-xs text-merapiText-secondary" id="detDateSub">Memeriksa ketersediaan armada...</p>
                        </div>

                        <!-- Kartu Interaktif Seluruh Jadwal Sesi -->
                        <div>
                            <span class="block text-xs font-bold text-merapiText-primary uppercase tracking-wider mb-2">Pilih Sesi Keberangkatan (Klik Sesi yang Tersedia):</span>
                            <span class="block text-xs font-medium text-amber-700 mb-2" id="sessHint"></span>
                            <div role="radiogroup" aria-label="Pilih sesi keberangkatan" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" id="detSessionsCards">
                                <div class="col-span-full text-xs text-merapiText-muted">Memuat jadwal sesi...</div>
                            </div>
                        </div>
                    </div>
                </section>
 
                <!-- 3. KAPASITAS & JUMLAH JEEP -->
                <section class="bg-white rounded-3xl border border-wukirsari-border shadow-xs p-4 sm:p-7 space-y-5" data-sec="3">
                    <div class="flex items-center gap-3 pb-3 border-b border-wukirsari-border/70">
                        <span class="w-8 h-8 rounded-xl bg-wukirsari-primary text-white text-sm font-bold flex items-center justify-center font-display shadow-xs shrink-0">3</span>
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Kapasitas & Jumlah Jeep</h2>
                            <p class="text-xs text-merapiText-secondary">Standar operasional keselamatan maksimal 4 orang penumpang per unit jeep.</p>
                        </div>
                    </div>
 
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-wukirsari-cream/60 border border-wukirsari-border space-y-3">
                            <span class="block text-xs font-bold text-merapiText-primary">Jumlah Penumpang (Orang)</span>
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-xl border border-wukirsari-border">
                                <button type="button" id="paxMinus" aria-label="Kurangi jumlah penumpang" class="btn-icon rounded-full bg-wukirsari-cream hover:bg-wukirsari-sage text-merapiText-primary flex items-center justify-center transition-colors cursor-pointer active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 12H4"/></svg>
                                </button>
                                <output id="pax" class="font-extrabold text-lg text-merapiText-primary font-display tabular-nums">4</output>
                                <button type="button" id="paxPlus" aria-label="Tambah jumlah penumpang" class="btn-icon rounded-full bg-wukirsari-cream hover:bg-wukirsari-sage text-merapiText-primary flex items-center justify-center transition-colors cursor-pointer active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                </button>
                            </div>
                            <span class="block text-xs text-merapiText-secondary">*Maksimal 4 penumpang per armada jeep.</span>
                        </div>
 
                        <div class="p-4 rounded-2xl bg-wukirsari-cream/60 border border-wukirsari-border space-y-3">
                            <span class="block text-xs font-bold text-merapiText-primary">Jumlah Armada Jeep</span>
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-xl border border-wukirsari-border">
                                <button type="button" id="minus" aria-label="Kurangi jumlah armada jeep" class="btn-icon rounded-full bg-wukirsari-cream hover:bg-wukirsari-sage text-merapiText-primary flex items-center justify-center transition-colors cursor-pointer active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 12H4"/></svg>
                                </button>
                                <output id="qty" class="font-extrabold text-lg text-wukirsari-primary font-display tabular-nums">1</output>
                                <button type="button" id="plus" aria-label="Tambah jumlah armada jeep" class="btn-icon rounded-full bg-wukirsari-cream hover:bg-wukirsari-sage text-merapiText-primary flex items-center justify-center transition-colors cursor-pointer active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                </button>
                            </div>
                            <span class="block text-xs font-bold text-wukirsari-primary tabular-nums" id="jeepHint"></span>
                        </div>
                    </div>
                </section>
 
                <section class="bg-white rounded-3xl border border-wukirsari-border shadow-xs p-4 sm:p-7 space-y-6" data-sec="4">
                    <div class="flex items-center gap-3 pb-3 border-b border-wukirsari-border/70">
                        <span class="w-8 h-8 rounded-xl bg-wukirsari-primary text-white text-sm font-bold flex items-center justify-center font-display shadow-xs shrink-0">4</span>
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Kontak Pemesan</h2>
                            <p class="text-xs text-merapiText-secondary">Isi kontak pemesan untuk pengiriman tiket. Anda datang sendiri ke basecamp.</p>
                        </div>
                    </div>
 
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div class="space-y-1.5 flex flex-col justify-start min-w-0">
                            <div class="h-8 flex items-center">
                                <label for="name" class="block text-xs font-bold text-merapiText-primary truncate">Nama Lengkap Pemesan *</label>
                            </div>
                            <input id="name" value="{{ old('customer_name', auth()->user()->name ?? '') }}" class="w-full min-w-0 px-4 py-3 rounded-lg border border-wukirsari-border bg-white text-merapiText-primary text-sm focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-all" placeholder="Contoh: Budi Santoso" autocomplete="name">
                        </div>
                        <div class="space-y-1.5 flex flex-col justify-start min-w-0" id="waGroup">
                            <div class="h-8 flex items-center justify-between gap-2">
                                <label for="wa" class="block text-xs font-bold text-merapiText-primary truncate">Nomor WhatsApp Aktif *</label>
                                <span id="waStatusBadge" class="hidden text-xs font-bold px-2 py-0.5 rounded-full transition-all whitespace-nowrap shrink-0"></span>
                            </div>
                            <div class="relative min-w-0">
                                <input id="wa" name="customer_phone_display" value="{{ old('customer_phone', auth()->user()->phone ?? '') }}" type="tel" inputmode="numeric" autocomplete="tel" class="w-full min-w-0 pl-4 pr-11 py-3 rounded-lg border {{ $errors->has('customer_phone') ? 'border-rose-600' : 'border-wukirsari-border' }} bg-white text-merapiText-primary text-sm tabular-nums focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-all" placeholder="Contoh: 081228677843">
                                <div id="waStatusIcon" class="absolute right-3.5 top-1/2 -translate-y-1/2 flex items-center justify-center transition-all pointer-events-none"></div>
                            </div>
                            @error('customer_phone')
                                <span id="waFeedback" class="block text-[13px] text-rose-700 font-medium transition-colors">{{ $message }}</span>
                            @else
                                <span id="waFeedback" class="hidden text-[13px] text-merapiText-secondary font-medium transition-colors">Nomor valid</span>
                            @enderror
                        </div>
                    </div>
 
                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-bold text-merapiText-primary">
                            Alamat Email Aktif @guest()*@endguest
                        </label>
                        <input id="email" type="email" autocomplete="email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" data-guest="{{ auth()->check() ? '0' : '1' }}" {{ auth()->check() ? '' : 'required' }} class="w-full min-w-0 px-4 py-3 rounded-lg border {{ $errors->has('customer_email') ? 'border-rose-600' : 'border-wukirsari-border' }} bg-white text-merapiText-primary text-sm focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-all" placeholder="Contoh: budi@gmail.com">
                        @error('customer_email')
                            <span class="block text-[13px] text-rose-700 font-medium">{{ $message }}</span>
                        @else
                            <span class="block text-xs text-merapiText-secondary leading-relaxed">
                                @guest
                                    <strong>Wajib diisi untuk tamu (guest):</strong> E-Tiket resmi akan dikirim ke email ini setelah pembayaran (cek juga folder Spam/Promosi).
                                @else
                                    E-Tiket resmi akan dikirim ke email ini setelah pembayaran (cek juga folder Spam/Promosi).
                                @endguest
                            </span>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="notes" class="block text-xs font-bold text-merapiText-primary">Pesan / Catatan Khusus (Opsional)</label>
                            <span class="text-xs text-merapiText-muted tabular-nums"><span id="notesCount">0</span>/500 karakter</span>
                        </div>
                        <textarea id="notes" rows="3" maxlength="500" class="w-full px-4 py-3 rounded-lg border border-wukirsari-border bg-white text-merapiText-primary text-sm focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-all" placeholder="Contoh: Request driver ramah untuk lansia atau anak-anak, minta helm bersih.">{{ old('notes') }}</textarea>
                    </div>
                </section>
            </div>
 
            <div class="lg:col-span-4 lg:sticky lg:top-24 space-y-6" id="pay">
                <div class="bg-white rounded-3xl border border-wukirsari-border shadow-sm p-4 sm:p-7 space-y-5">
                    <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display pb-3 border-b border-wukirsari-border/70">
                        Ringkasan Pemesanan
                    </h2>
 
                    <div class="bg-wukirsari-cream/80 border border-dashed border-wukirsari-border rounded-2xl p-4 space-y-1">
                        <strong class="block text-sm font-bold text-merapiText-primary font-display" id="tPkg">Paket</strong>
                        <span class="block text-xs text-merapiText-secondary tabular-nums" id="tDate">Belum pilih tanggal</span>
                    </div>
 
                    <!-- Breakdown Rows -->
                    <div class="space-y-2.5 text-xs sm:text-sm tabular-nums">
                        <div class="flex justify-between items-center text-merapiText-secondary">
                            <span id="lJeep">Sewa Jeep</span>
                            <strong class="text-merapiText-primary font-bold tabular-nums" id="vJeep">Rp 0</strong>
                        </div>
                    </div>
 
                    <!-- Total Amount -->
                    <div class="pt-4 border-t border-wukirsari-border space-y-2 tabular-nums">
                        <div class="flex justify-between items-center gap-2 text-merapiText-secondary">
                            <span class="text-[14px] font-normal text-merapiText-secondary tracking-normal whitespace-nowrap">Total Biaya Reservasi</span>
                            <strong class="text-base sm:text-2xl font-extrabold text-wukirsari-primary font-display tabular-nums whitespace-nowrap" id="vTotal">Rp 0</strong>
                        </div>
                        <p class="text-[13px] text-merapiText-secondary w-full">Belum termasuk biaya layanan metode pembayaran. Total akhir ditampilkan di langkah pembayaran.</p>
                    </div>

                    <!-- Nominal Pembayaran (hanya tampil jika DP, disembunyikan jika Lunas) -->
                    <div id="rowNominalPembayaran" class="pt-2 border-t border-wukirsari-border/70 flex items-baseline justify-between tabular-nums">
                        <span class="text-xs font-bold text-merapiText-primary">Nominal pembayaran</span>
                        <strong class="text-sm font-bold text-merapiText-primary font-display tabular-nums whitespace-nowrap" id="vDue">Rp 0</strong>
                    </div>

                    <!-- Skema Pembayaran -->
                    <div class="space-y-2 pt-2">
                        <label class="block text-xs font-bold text-merapiText-primary">Pilihan Skema Pembayaran</label>
                        <div class="grid grid-cols-2 gap-2.5 pay tabular-nums">
                            <button type="button" role="radio" aria-checked="true" class="po sel p-3 pr-8 rounded-lg border text-left transition-all cursor-pointer option-card relative" data-p="full">
                                <strong class="block text-xs font-bold text-merapiText-primary">Lunas (100%)</strong>
                                <span class="block text-xs text-merapiText-secondary mt-0.5">Langsung beres</span>
                                <span class="po-check absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 transition-opacity"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                            </button>
                            <button type="button" role="radio" aria-checked="false" class="po p-3 pr-8 rounded-lg border text-left transition-all cursor-pointer option-card relative" data-p="dp">
                                <strong class="block text-xs font-bold text-merapiText-primary">Uang Muka (DP 30%)</strong>
                                <span class="block text-xs text-merapiText-secondary mt-0.5">Sisa di basecamp</span>
                                <span class="po-check absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 transition-opacity"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                            </button>
                        </div>
                    </div>

                    <!-- Tombol Lanjutkan -->
                    <button id="submit" type="button" class="btn-lg w-full rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99]">
                        <span>Lanjut ke Pembayaran</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>

                </div>
            </div>
 
        </div>
    </div>
</div>
 
<div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-wukirsari-border px-4 pt-3 flex items-center justify-between gap-3 z-40 shadow-2xl mbar">
    <div>
        <span class="block text-xs font-semibold text-merapiText-muted">Total Biaya Reservasi</span>
        <strong class="text-lg font-extrabold text-wukirsari-primary font-display money" id="mTotal">Rp 0</strong>
    </div>
    <a href="#pay" class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-wukirsari-primary text-white text-xs font-bold shadow-md whitespace-nowrap">
        Rincian Pembayaran
    </a>
</div>

<div id="pkgConfirm" role="dialog" aria-modal="true" aria-labelledby="pkgConfirmTitle" class="fixed inset-0 z-[60] hidden items-end sm:items-center justify-center p-0 sm:p-4">
    <div id="pkgConfirmBackdrop" class="absolute inset-0 bg-black/50"></div>
    <div data-modal-card data-modal-footer class="relative bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-wukirsari-border w-full max-w-sm p-4 sm:p-6 space-y-4">
        <div class="space-y-1">
            <h3 id="pkgConfirmTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Yakin ingin pindah paket?</h3>
            <p class="text-xs text-merapiText-secondary">Pastikan paket yang dipilih sudah sesuai.</p>
        </div>

        <div class="rounded-2xl bg-wukirsari-cream/70 border border-dashed border-wukirsari-border p-3.5 space-y-2 text-xs">
            <div class="flex justify-between gap-3">
                <span class="text-merapiText-secondary">Dari</span>
                <strong id="pkgFromName" class="text-merapiText-primary text-right"></strong>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-merapiText-secondary">Ke</span>
                <strong id="pkgToName" class="text-wukirsari-primary text-right"></strong>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-merapiText-secondary">Tarif</span>
                <strong id="pkgToPrice" class="text-merapiText-primary text-right tabular-nums"></strong>
            </div>
        </div>

        <p id="pkgConfirmWarn" class="hidden text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2"></p>

        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button" id="pkgConfirmNo" data-modal-close class="min-h-11 py-3 rounded-full border border-wukirsari-border bg-white hover:bg-wukirsari-cream text-merapiText-primary text-sm font-bold transition-all cursor-pointer">
                Batal
            </button>
            <button type="button" id="pkgConfirmYes" class="min-h-11 py-3 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-sm font-bold shadow-md transition-all cursor-pointer active:scale-[0.98]">
                Ya, Pindah
            </button>
        </div>
    </div>
</div>
 
<!-- Toast Popup Notification -->
<div id="toast" class="fixed left-1/2 bottom-24 lg:bottom-8 w-max max-w-[90vw] text-center -translate-x-1/2 bg-merapiText-primary text-white text-xs font-semibold px-5 py-3 rounded-2xl shadow-2xl z-50 transition-all duration-300 opacity-0 pointer-events-none translate-y-6"></div>
 
<style>
/* Shared option-card: normal = border wukirsari-border + white, hover = darker border, selected = primary 2px + sage + check */
.option-card {
    border-color: #E2EAE3;
    background-color: #FFFFFF;
    border-width: 1px;
}
.option-card:hover {
    border-color: #265029;
}
.option-card.sel {
    border-color: #1E3F20 !important;
    background-color: #E8EFE9 !important;
    border-width: 2px !important;
}
.option-card.sel .po-check,
.option-card.sel .check-icon {
    opacity: 1 !important;
}
.err {
    border-color: #ef4444 !important;
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2) !important;
}
#toast.show {
    opacity: 1 !important;
    transform: translate(-50%, 0) !important;
}
 

/* Penyesuaian layout responsif mobile */
html{-webkit-text-size-adjust:100%}
body{overflow-x:hidden}
.mbar{padding-bottom:calc(.75rem + env(safe-area-inset-bottom))}
@media (max-width:640px){
  /* 16px mencegah iOS/Android zoom otomatis saat mengetuk input */
  input,select,textarea{font-size:16px!important}
  /* target sentuh minimal 44px */
  #paxMinus,#paxPlus,#minus,#plus{width:44px!important;height:44px!important;font-size:1.25rem!important}
  .po,.pkg{min-height:56px}
  #submit{min-height:52px}
  #name,#wa{min-height:48px}
  h1{line-height:1.2}
}
@media (max-width:380px){
  .grid.pay{grid-template-columns:1fr!important}
  #vTotal{font-size:1.5rem!important}
}
@media (hover:none){
  .pkg:hover,.po:hover{transform:none}
}
</style>
 
<script type="application/json" id="booking-data">@json($bookingData)</script>
 
<script>
/* Pengaturan diambil dari server */
const bookingDataEl = document.getElementById('booking-data');
const D              = bookingDataEl ? JSON.parse(bookingDataEl.textContent || '{}') : (window.BOOKING_DATA || {});
window.BOOKING_DATA  = D;
const PER_JEEP       = 4;
let PACKAGES         = D.packages || [];
let SESSIONS         = D.slots || [];
 
const $ = s => document.querySelector(s);
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const oldPax = Number(D.oldPax) || 4;
const oldQty = Number(D.oldQty) || Math.ceil(oldPax / PER_JEEP);
const oldPay = (D.oldPay || 'full').toLowerCase();
const state = {
  pkg: D.selectedId ?? (PACKAGES[0] ? PACKAGES[0].id : null),
  qty: oldQty, pax: oldPax, session: D.oldSlotId ? Number(D.oldSlotId) : null, pay: oldPay
};
const curPkg = () => PACKAGES.find(x => String(x.id) === String(state.pkg)) || PACKAGES[0];
const isSunrisePkgObj = p => !!(p && (p.is_sunrise || /sunrise/i.test(p.slug || '') || /sunrise/i.test(p.name || '')));
 
/* Paket wisata */
const pkgsEl = $('#pkgs');

// --- Render kartu paket ---
function renderPackageCards() {
  if (!pkgsEl || !PACKAGES.length) return;
  pkgsEl.innerHTML = PACKAGES.map(p => `
    <button type="button" role="radio" aria-checked="${String(p.id)===String(state.pkg)?'true':'false'}" class="pkg ${String(p.id)===String(state.pkg)?'sel':''} p-4 rounded-lg border border-wukirsari-border bg-white text-left transition-all flex flex-col justify-between gap-3 cursor-pointer hover:border-wukirsari-primary/50 relative group option-card" data-id="${p.id}">
      <div>
        <h3 class="font-bold text-base text-merapiText-primary font-display group-hover:text-wukirsari-primary transition-colors">${esc(p.name)}</h3>
        <div class="text-base font-bold text-merapiText-primary font-display mt-0.5 tabular-nums">${rp(p.price)} <span class="text-[13px] font-normal text-merapiText-secondary">/ jeep</span></div>
      </div>
      ${p.dur ? `<div class="text-xs text-merapiText-secondary flex items-center gap-1 tabular-nums"><svg class="w-3.5 h-3.5 text-merapiText-muted shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span>${esc(p.dur)}</span></div>` : ''}
      <span class="absolute top-3 right-3 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 group-[.sel]:opacity-100 transition-opacity"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
    </button>`).join('');
}
renderPackageCards();

// --- Terapkan perubahan paket (setelah user konfirmasi) ---
function applyPackageChange(newId){
  state.pkg = newId;
  pkgsEl.querySelectorAll('.pkg').forEach(x => x.classList.toggle('sel', String(x.dataset.id) === String(newId)));

  const p = curPkg();
  const isToday = dateEl.value === iso(new Date());
  const now = new Date();
  const nowMin = now.getHours() * 60 + now.getMinutes();

  // Sunrise & jam 04:30 sudah lewat → otomatis geser ke besok
  if (isSunrisePkgObj(p) && isToday && nowMin >= (4 * 60 + 30)) {
    const def = new Date();
    def.setDate(def.getDate() + 1);
    dateEl.value = iso(def);
    calViewDate = new Date(def.getFullYear(), def.getMonth(), def.getDate());
  }

  renderSessions();
  update();
  setStep(2);
}

// --- Modal konfirmasi ---
const pkgModal = $('#pkgConfirm');
let pendingPkgId = null;

function openPkgConfirm(newId){
  const from = curPkg();
  const to = PACKAGES.find(x => String(x.id) === String(newId));
  if (!to) return;

  if (!pkgModal) {
    if (typeof window.showConfirmModal === 'function') {
      window.showConfirmModal({
        title: 'Ganti Paket Wisata',
        message: 'Yakin pindah dari "' + (from ? from.name : '-') + '" ke "' + to.name + '"?',
        type: 'warning',
        confirmText: 'Ya, Pindah Paket',
        cancelText: 'Batal',
        onConfirm: () => applyPackageChange(newId),
      });
    } else if (confirm('Yakin pindah dari "' + (from ? from.name : '-') + '" ke "' + to.name + '"?')) {
      applyPackageChange(newId);
    }
    return;
  }

  pendingPkgId = newId;
  $('#pkgFromName').textContent = from ? from.name : '-';
  $('#pkgToName').textContent   = to.name;
  $('#pkgToPrice').textContent  = rp(to.price) + ' / jeep';

  const warn = $('#pkgConfirmWarn');
  if (isSunrisePkgObj(from) !== isSunrisePkgObj(to)) {
    warn.textContent = isSunrisePkgObj(to)
      ? 'Paket Sunrise hanya tersedia di sesi 04:30 WIB. Sesi yang sudah Anda pilih akan direset.'
      : 'Paket reguler tidak tersedia di sesi Sunrise. Sesi yang sudah Anda pilih akan direset.';
    warn.classList.remove('hidden');
  } else {
    warn.classList.add('hidden');
  }

  pkgModal.classList.remove('hidden');
  pkgModal.classList.add('flex');
}

function closePkgConfirm(){
  if (!pkgModal) return;
  pkgModal.classList.add('hidden');
  pkgModal.classList.remove('flex');
  pendingPkgId = null;
}

if (pkgModal) {
  $('#pkgConfirmYes').onclick = () => {
    const id = pendingPkgId;
    closePkgConfirm();                          // tutup popup lebih dulu
    if (id !== null) applyPackageChange(id);
  };
  $('#pkgConfirmNo').onclick = closePkgConfirm;
  $('#pkgConfirmBackdrop').onclick = closePkgConfirm;
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !pkgModal.classList.contains('hidden')) closePkgConfirm();
  });
}

// --- Klik kartu paket → konfirmasi dulu ---
if (pkgsEl) {
  pkgsEl.addEventListener('click', e => {
    const b = e.target.closest('.pkg'); if (!b) return;
    if (String(b.dataset.id) === String(state.pkg)) return; // paket yang sama, abaikan
    openPkgConfirm(b.dataset.id);
  });
}
 
/* Tanggal & sesi */
const dateEl = $('#date');
const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
function getSmartDefaultDate(pkg){
  const now = new Date();
  const nowMin = now.getHours() * 60 + now.getMinutes();
  const isSunrise = isSunrisePkgObj(pkg);

  if(isSunrise){
    if(nowMin >= (4 * 60 + 30)){
      const def = new Date();
      def.setDate(def.getDate() + 1);
      return iso(def);
    }
    return iso(now);
  } else {
    if(nowMin >= (13 * 60 + 30)){
      const def = new Date();
      def.setDate(def.getDate() + 1);
      return iso(def);
    }
    return iso(now);
  }
}

// Inisialisasi tanggal otomatis cerdas
if (D.defaultDate) {
  dateEl.value = D.defaultDate;
} else if (!dateEl.value || dateEl.value < iso(new Date())) {
  dateEl.value = getSmartDefaultDate(curPkg());
}

function formatIndoDate(dateStr) {
  if (!dateStr) return '-';
  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
  return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
}

let cachedMonthBookings = {};
let latestAvailabilityData = null;
let calViewDate = new Date();
if (dateEl.value) {
  const p = dateEl.value.split('-').map(Number);
  calViewDate = new Date(p[0], p[1] - 1, p[2]);
}
let isCalOpen = true;

const MONTH_NAMES = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

const toggleCalBtn = $('#toggleCalBtn');
const interactiveCal = $('#interactiveCalendar');
const toggleCalText = $('#toggleCalText');
if (toggleCalBtn && interactiveCal) {
  toggleCalBtn.onclick = () => {
    isCalOpen = !isCalOpen;
    const sep = $('#calSeparator');
    if (isCalOpen) {
      interactiveCal.classList.remove('hidden');
      if (sep) sep.classList.remove('hidden');
      toggleCalText.textContent = 'Sembunyikan Kalender';
    } else {
      interactiveCal.classList.add('hidden');
      if (sep) sep.classList.add('hidden');
      toggleCalText.textContent = 'Tampilkan Kalender';
    }
  };
}

function renderInteractiveCalendar() {
  const calTitle = $('#calMonthTitle');
  const calGrid = $('#calGrid');
  if (!calTitle || !calGrid) return;

  const year = calViewDate.getFullYear();
  const month = calViewDate.getMonth();
  calTitle.textContent = `${MONTH_NAMES[month]} ${year}`;

  const today = new Date();
  const todayIso = iso(today);
  const selectedDate = dateEl.value;

  const firstDayIndex = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();

  let html = '';

  for (let i = 0; i < firstDayIndex; i++) {
    html += `<div class="h-10 sm:h-12 rounded-xl bg-transparent"></div>`;
  }

  for (let day = 1; day <= daysInMonth; day++) {
    const dStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    const isPast = dStr < todayIso;
    const isToday = dStr === todayIso;
    const isSelected = dStr === selectedDate;

    let btnClass = 'flex flex-col items-center justify-center p-1 sm:p-1.5 min-h-[44px] sm:h-12 rounded-xl border text-xs font-semibold transition-all relative select-none ';
    let indicatorHtml = '';

    if (isPast) {
      btnClass += 'border-transparent bg-wukirsari-sage/50 text-merapiText-muted cursor-not-allowed';
    } else if (isSelected) {
      btnClass += 'border-wukirsari-primary bg-wukirsari-primary text-white shadow-sm cursor-pointer';
    } else {
      btnClass += 'border-wukirsari-border bg-white hover:border-wukirsari-primary/60 hover:bg-wukirsari-sage/40 text-merapiText-primary cursor-pointer';
    }

    // Ada keterangan (mis. "Pilih"): angka di atas, keterangan di bawah
    if (indicatorHtml) {
      btnClass = btnClass.replace('justify-center', 'justify-between');
    }

    if (isToday && !isSelected) {
      btnClass += ' ring-2 ring-inset ring-wukirsari-primary';
    }

    html += `
      <button type="button" role="gridcell" class="${btnClass}" data-date="${dStr}" ${isPast ? 'disabled' : ''}>
        <span class="text-xs sm:text-xs font-bold leading-none">${day}</span>
        ${indicatorHtml}
      </button>
    `;
  }

  calGrid.innerHTML = html;

  calGrid.querySelectorAll('button[data-date]:not([disabled])').forEach(btn => {
    btn.onclick = () => {
      const picked = btn.getAttribute('data-date');
      dateEl.value = picked;
      const p = picked.split('-').map(Number);
      calViewDate = new Date(p[0], p[1] - 1, p[2]);
      latestAvailabilityData = null;   // buang data tanggal sebelumnya
      renderInteractiveCalendar();     // tampilkan tanggal terpilih langsung
      renderSessions();
      update();
      setStep(2);
    };
  });
}

if ($('#calPrevBtn')) {
  $('#calPrevBtn').onclick = () => {
    calViewDate.setMonth(calViewDate.getMonth() - 1, 1);
    const mStr = `${calViewDate.getFullYear()}-${String(calViewDate.getMonth() + 1).padStart(2, '0')}-01`;
    fetchSlotAvailability(mStr, state.qty, false);
    renderInteractiveCalendar();
  };
}
if ($('#calNextBtn')) {
  $('#calNextBtn').onclick = () => {
    calViewDate.setMonth(calViewDate.getMonth() + 1, 1);
    const mStr = `${calViewDate.getFullYear()}-${String(calViewDate.getMonth() + 1).padStart(2, '0')}-01`;
    fetchSlotAvailability(mStr, state.qty, false);
    renderInteractiveCalendar();
  };
}
if ($('#calTodayBtn')) {
  $('#calTodayBtn').onclick = () => {
    const now = new Date();
    calViewDate = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    dateEl.value = iso(now);
    latestAvailabilityData = null;
    renderInteractiveCalendar();
    renderSessions();
    update();
    setStep(2);
  };
}

// Cek sesi sudah lewat: status dari server adalah patokan utama (berdasarkan waktu operasional WIB / Asia/Jakarta)
function isSlotPassed(s){
  return !!s.passed;
}

function renderDateDetectionPanel(data) {
  const titleEl = $('#detDateTitle');
  const subEl = $('#detDateSub');
  const cardsEl = $('#detSessionsCards');
  if (!titleEl || !cardsEl) return;

  // Abaikan data basi dari tanggal lain
  if (data && data.date && data.date !== dateEl.value) return;

  titleEl.textContent = `Jadwal Tanggal: ${formatIndoDate(dateEl.value)}`;

  const hasBookings = data?.has_bookings ?? false;
  const totalBooked = data?.total_booked_jeeps ?? 0;

  if (hasBookings) {
    if (subEl) subEl.textContent = `Terdeteksi ${totalBooked} armada Jeep telah dipesan pada tanggal ini.`;
  } else {
    if (subEl) subEl.textContent = 'Belum ada bookingan pada tanggal ini. Seluruh sesi keberangkatan tersedia penuh.';
  }

  const isSunrisePkg = isSunrisePkgObj(curPkg());
  const slots = data?.slots || SESSIONS || [];
  if (!slots.length) {
    cardsEl.innerHTML = '<div class="col-span-full text-xs text-merapiText-muted">Tidak ada jadwal sesi tersedia.</div>';
    return;
  }

  cardsEl.innerHTML = slots.map(s => {
    const isSunSlot = s.is_sunrise || s.time === '04:30' || /sunrise/i.test(s.label);
    const isMismatched = isSunrisePkg ? !isSunSlot : isSunSlot;
    const isSelected = String(s.id) === String(state.session);
    const passed = isSlotPassed(s);
    const booked = s.booked_jeeps ?? 0;
    const remaining = typeof s.remaining === 'number' ? s.remaining : (s.max_jeeps - booked);
    const isFull = remaining < state.qty;
    const isDisabled = passed || isFull || isMismatched;

    let cardBorder;

    if (passed || isMismatched) {
      cardBorder = 'border-wukirsari-border bg-wukirsari-sage/60 text-merapiText-secondary cursor-not-allowed';
    } else if (isFull) {
      cardBorder = 'border-rose-200 bg-rose-50 text-merapiText-primary cursor-not-allowed';
    } else if (isSelected) {
      cardBorder = 'border-wukirsari-primary bg-wukirsari-sage cursor-pointer option-card sel';
    } else {
      cardBorder = 'border-wukirsari-border bg-white hover:border-wukirsari-primary/60 text-merapiText-primary cursor-pointer option-card';
    }

    // Tampilkan sisa jeep untuk SEMUA jam
    const sisa = Math.max(remaining, 0);
    const maxJ = typeof s.max_jeeps === 'number' ? s.max_jeeps : (sisa + booked);

    let quotaDetail = '';
    if (passed) {
      quotaDetail = `
        <div class="flex items-center justify-between gap-2 text-xs">
          <span class="text-merapiText-secondary font-medium">Sudah lewat</span>
          <span class="text-merapiText-muted">${booked} Jeep dipesan</span>
        </div>`;
    } else if (sisa <= 0) {
      quotaDetail = `
        <div class="flex items-center justify-between gap-2 text-xs">
          <span class="text-rose-700 font-bold">Penuh</span>
          <span class="text-rose-700">${booked} Jeep dipesan</span>
        </div>`;
    } else {
      const warna = 'text-emerald-700';
      quotaDetail = `
        <div class="flex items-center justify-between gap-2 text-xs">
          <span class="text-merapiText-secondary font-medium">Sisa: <strong class="${warna}">${sisa} dari ${maxJ} Jeep</strong></span>
          ${booked > 0 ? `<span class="text-emerald-700">${booked} dipesan</span>` : ''}
        </div>
        ${isFull ? `<div class="text-xs text-rose-700 font-semibold">Kurang untuk ${state.qty} jeep yang dipilih</div>` : ''}`;
    }

    if (isMismatched && !passed) {
      quotaDetail += `<div class="text-xs text-merapiText-muted">${isSunrisePkg ? 'Bukan untuk paket Sunrise' : 'Khusus paket Sunrise'}</div>`;
    }

    return `
      <button type="button" role="radio" aria-checked="${isSelected && !isDisabled ? 'true' : 'false'}" class="w-full text-left p-3 sm:p-3.5 rounded-xl border ${cardBorder} transition-all flex flex-col justify-between gap-2 relative" data-slot-id="${s.id}" ${isDisabled ? 'disabled data-disabled="1"' : ''}>
        <div class="flex items-start justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="font-bold text-xs sm:text-sm text-merapiText-primary font-display">${esc(s.label)}</span>
          </div>
        </div>
        <div>${quotaDetail}</div>
        <span class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 transition-opacity check-icon"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
      </button>
    `;
  }).join('');

  // Kartu sesi adalah satu-satunya pemilih sesi
  cardsEl.querySelectorAll('button[data-slot-id]:not([disabled])').forEach(card => {
    card.onclick = () => {
      state.session = card.getAttribute('data-slot-id');
      renderDateDetectionPanel(latestAvailabilityData || data);
      update();
      setStep(3);
    };
  });
}

let fetchTimer = null;
function fetchSlotAvailability(date, jeeps, updateDateSelection = true){
  if(!date) return;
  clearTimeout(fetchTimer);
  fetchTimer = setTimeout(async () => {
    try {
      const res = await fetch(`{{ route('booking.slot_availability') }}?trip_date=${encodeURIComponent(date)}&jeep_quantity=${encodeURIComponent(jeeps)}`);
      if(!res.ok) return;
      const data = await res.json();
      if(!data || !Array.isArray(data.slots)) return;

      // Data kalender: ganti total, jangan digabung dengan cache lama
      if (data.month_bookings) {
        cachedMonthBookings = data.month_bookings;
      }

      // Sinkronkan daftar paket terbaru jika ada perubahan dari admin tanpa reload
      if (Array.isArray(data.packages) && data.packages.length > 0) {
        if (JSON.stringify(data.packages) !== JSON.stringify(PACKAGES)) {
          PACKAGES = data.packages;
          const stillExist = PACKAGES.find(p => String(p.id) === String(state.pkg));
          if (!stillExist) {
            state.pkg = PACKAGES[0].id;
            toast('Daftar paket diperbarui oleh pengelola. Pilihan paket disesuaikan.');
          }
          renderPackageCards();
          update();
        }
      }

      if (updateDateSelection) {
        // Abaikan respons basi: user sudah pindah ke tanggal lain
        if (date !== dateEl.value) return;

        latestAvailabilityData = data;
        const prevSession = state.session;

        // Perbarui SESSIONS secara langsung dari server
        SESSIONS = data.slots;

        // Cek apakah sesi yang sebelumnya dipilih masih tersedia
        if (prevSession) {
          const curSess = SESSIONS.find(x => String(x.id) === String(prevSession));
          const isSunrisePkg = isSunrisePkgObj(curPkg());
          const isSunSlot = curSess ? (curSess.is_sunrise || curSess.time === '04:30' || /sunrise/i.test(curSess.label)) : false;
          const mismatch = isSunrisePkg ? !isSunSlot : isSunSlot;
          const isFull = curSess && (typeof curSess.remaining === 'number' && curSess.remaining < state.qty);
          const passed = curSess && isSlotPassed(curSess);

          if (!curSess || mismatch || isFull || passed) {
            state.session = null;
            toast('Sesi yang sebelumnya Anda pilih sudah penuh atau tidak lagi tersedia.');
          }
        }

        renderSessionOptions();
        renderDateDetectionPanel(data);
        update();
      }
      renderInteractiveCalendar();
    } catch(e) {
      // Abaikan jika error jaringan/offline
    }
  }, 100);
}

// Menentukan sesi terpilih (state.session) & hint
function renderSessionOptions(){
  const isSunrisePkg = isSunrisePkgObj(curPkg());
  const hint = $('#sessHint');

  const isToday = dateEl.value === iso(new Date());
  const now = new Date();
  const nowMin = now.getHours() * 60 + now.getMinutes();

  // Paket Sunrise: hanya sesi 04:30. Paket reguler: tanpa sesi 04:30.
  const filteredSlots = SESSIONS.filter(s => {
    const isSunSlot = s.is_sunrise || s.time === '04:30' || /sunrise/i.test(s.label);
    return isSunrisePkg ? isSunSlot : !isSunSlot;
  });

  if(filteredSlots.length === 0){
    state.session = null;
    if(hint) hint.textContent = 'Tidak ada sesi yang tersedia untuk paket ini.';
    return;
  }

  const okSlots = filteredSlots.filter(s => {
    const isFull = (typeof s.remaining === 'number' && s.remaining < state.qty);
    return !isSlotPassed(s) && !isFull;
  });

  // Pertahankan pilihan lama jika masih valid, kalau tidak pilih sesi pertama yang tersedia
  const keep = okSlots.find(s => String(s.id) === String(state.session));
  state.session = keep ? keep.id : (okSlots[0] ? okSlots[0].id : null);

  if(!hint) return;
  if(!okSlots.length){
    hint.textContent = isSunrisePkg
      ? 'Sesi Sunrise (04:30 WIB) untuk tanggal ini tidak dapat dipilih (sudah lewat atau kuota habis). Silakan pilih tanggal berikutnya.'
      : 'Semua sesi jadwal reguler untuk tanggal ini sudah lewat atau penuh. Silakan pilih tanggal berikutnya.';
  } else {
    hint.textContent = isSunrisePkg ? 'Paket Sunrise Tour khusus beroperasi pada sesi Sunrise (04:30 WIB).' : '';
  }
}

function renderSessions(){
  renderSessionOptions();
  // Segarkan kartu langsung bila data tanggal yang sama sudah ada
  if (latestAvailabilityData && latestAvailabilityData.date === dateEl.value) {
    renderDateDetectionPanel(latestAvailabilityData);
  } else {
    // Tanggal berganti: tampilkan judul tanggal baru sambil menunggu data
    const titleEl = $('#detDateTitle');
    if (titleEl) titleEl.textContent = `Jadwal Tanggal: ${formatIndoDate(dateEl.value)}`;
    const subEl = $('#detDateSub');
    if (subEl) subEl.textContent = 'Memeriksa ketersediaan armada...';
  }
  if(dateEl.value){
    fetchSlotAvailability(dateEl.value, state.qty);
  }
}

dateEl.addEventListener('change', () => {
  if (dateEl.value) {
    const p = dateEl.value.split('-').map(Number);
    calViewDate = new Date(p[0], p[1] - 1, p[2]);
  }
  latestAvailabilityData = null;
  renderSessions();
  update();
  setStep(2);
});
 
/* Kapasitas & armada */
const minJeepFor = pax => Math.ceil(pax / PER_JEEP);
let qtyManual = false; // true jika pengunjung menambah jeep sendiri melebihi kebutuhan

// Sesuaikan jumlah jeep dengan jumlah penumpang (naik DAN turun)
function syncQtyWithPax(){
  const need = minJeepFor(state.pax);
  state.qty = qtyManual ? Math.max(state.qty, need) : need;
  if (state.qty <= need) qtyManual = false;
  state.qty = Math.min(state.qty, 10);
}

// Setelah jeep berubah, segarkan kartu sesi (kuota "kurang untuk N jeep") dan ringkasan
function afterCapacityChange(){
  renderSessions();
  update();
  setStep(3);
}

$('#paxPlus').onclick = () => {
  if(state.pax < 40){
    state.pax++;
    syncQtyWithPax();
    afterCapacityChange();
  }
};
$('#paxMinus').onclick = () => {
  if(state.pax > 1){
    state.pax--;
    syncQtyWithPax();
    afterCapacityChange();
  }
};
$('#plus').onclick = () => {
  if(state.qty < 10){
    state.qty++;
    if (state.qty > minJeepFor(state.pax)) qtyManual = true;
    afterCapacityChange();
  }
};
$('#minus').onclick = () => {
  const need = minJeepFor(state.pax);
  if(state.qty > need){
    state.qty--;
    if (state.qty <= need) qtyManual = false;
    afterCapacityChange();
  } else {
    toast('Minimal butuh ' + need + ' jeep untuk ' + state.pax + ' orang penumpang (maksimal 4 orang per jeep).');
  }
};

/* Skema pembayaran */
document.querySelectorAll('.po').forEach(b => b.onclick = () => {
  state.pay = b.dataset.p;
  document.querySelectorAll('.po').forEach(x => {
    const on = x === b;
    x.classList.toggle('sel', on);
    x.setAttribute('aria-checked', on ? 'true' : 'false');
  });
  update();
});
 
/* Update ringkasan tagihan */
function update(){
  const p = curPkg();
  if(!p) return;
  const total = p.price * state.qty;
  const due = state.pay === 'dp' ? Math.round(total * 0.3) : total;
 
  $('#qty').textContent = state.qty;
  $('#pax').textContent = state.pax;
  $('#jeepHint').textContent = state.qty + ' Jeep × ' + rp(p.price);
  $('#tPkg').textContent = p.name + ' (' + state.qty + ' Jeep · ' + state.pax + ' Orang)';
 
  const d = dateEl.value ? new Date(dateEl.value + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : 'Belum pilih tanggal';
  const sObj = SESSIONS.find(s => String(s.id) === String(state.session));
  $('#tDate').textContent = d + (sObj ? ' · ' + sObj.label : '');
 
  $('#lJeep').textContent = 'Sewa Jeep' + (state.qty > 1 ? ' (' + state.qty + '×)' : '');
  $('#vJeep').textContent = rp(p.price * state.qty);
 
  $('#vTotal').textContent = rp(total);
  $('#mTotal').textContent = rp(total);
  $('#vDue').textContent = rp(due);

  const rowNominal = $('#rowNominalPembayaran');
  if (rowNominal) {
    if (state.pay === 'dp') {
      rowNominal.classList.remove('hidden');
    } else {
      rowNominal.classList.add('hidden');
    }
  }

}
 
function setStep(n){
  // Stepper UI telah dihapus sesuai permintaan
}
 
/* Toast notifikasi */
let tt;
function toast(msg){
  const t = $('#toast');
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(tt);
  tt = setTimeout(() => t.classList.remove('show'), 3200);
}

// Validasi format nomor WhatsApp
const WA_PHONE_REGEX = /^(?:08[0-9]{8,12}|628[0-9]{7,11}|\+628[0-9]{7,11})$/;

function checkWhatsAppNumber(raw) {
  if (!raw || !raw.trim()) {
    return { status: 'empty' };
  }

  const trimmed = raw.trim();
  if (!WA_PHONE_REGEX.test(trimmed)) {
    return {
      status: 'invalid',
      reason: 'Format tidak valid',
      detail: 'Nomor tidak valid. Contoh: 081228677843'
    };
  }

  // Pertahankan normalisasi +628 / 628 -> 08... sebelum dikirim ke server
  let normalized = trimmed;
  if (normalized.startsWith('+62')) {
    normalized = '0' + normalized.substring(3);
  } else if (normalized.startsWith('62')) {
    normalized = '0' + normalized.substring(2);
  }

  return {
    status: 'valid',
    localNumber: WA_PHONE_REGEX.test(normalized) ? normalized : trimmed,
    reason: 'Format nomor valid',
    detail: 'Nomor valid'
  };
}

function sanitizeWAInput(waEl) {
  if (!waEl) return;
  // Hapus semua karakter selain digit [0-9] dan maksimal satu '+' di awal
  const cur = waEl.selectionStart || waEl.value.length;
  let s = waEl.value.replace(/[^0-9+]/g, '');
  if (s.includes('+') && !s.startsWith('+')) s = s.replace(/\+/g, '');
  if (s.startsWith('+')) s = '+' + s.slice(1).replace(/\+/g, '');
  if (s !== waEl.value) waEl.value = s;
  try { if (cur > 0) waEl.setSelectionRange(Math.min(cur, waEl.value.length), Math.min(cur, waEl.value.length)); } catch(e) {}
}

function updateWhatsAppUI() {
  const waInput = $('#wa');
  const badge = $('#waStatusBadge');
  const icon = $('#waStatusIcon');
  const feedback = $('#waFeedback');
  if (!waInput || !badge) return;
  
  const res = checkWhatsAppNumber(waInput.value);
  
  if (res.status === 'empty') {
    badge.className = 'hidden';
    badge.textContent = '';
    icon.innerHTML = '';
    waInput.classList.remove('border-emerald-500', 'ring-2', 'ring-emerald-500/15', 'border-rose-400', 'ring-rose-400/15', 'border-rose-600');
    feedback.className = 'hidden';
    feedback.textContent = '';
    return;
  }

  if (res.status === 'valid') {
    badge.className = 'inline-flex items-center gap-1 text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 transition-all whitespace-nowrap shrink-0';
    badge.innerHTML = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg><span>Format nomor valid</span>';
    icon.innerHTML = `<svg class="w-5 h-5 text-emerald-700" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>`;
    waInput.classList.remove('border-rose-400', 'ring-rose-400/15', 'err', 'border-rose-600');
    waInput.classList.add('border-emerald-500', 'ring-2', 'ring-emerald-500/15');
    feedback.className = 'block text-[13px] text-merapiText-secondary font-medium transition-colors';
    feedback.textContent = 'Nomor valid';
  } else {
    badge.className = 'hidden';
    badge.textContent = '';
    icon.innerHTML = '';
    waInput.classList.remove('border-emerald-500', 'ring-emerald-500/15', 'ring-2');
    waInput.classList.add('border-rose-600');
    feedback.className = 'block text-[13px] text-rose-700 font-medium transition-colors';
    feedback.textContent = 'Nomor tidak valid. Contoh: 081228677843';
  }
}

$('#wa').addEventListener('input', e => {
  sanitizeWAInput(e.currentTarget);
  updateWhatsAppUI();
});
$('#wa').addEventListener('paste', () => setTimeout(() => {
  sanitizeWAInput($('#wa'));
  updateWhatsAppUI();
}, 0));
$('#wa').addEventListener('blur', () => {
  sanitizeWAInput($('#wa'));
  updateWhatsAppUI();
});

/* Submit form */
$('#submit').onclick = () => {
  const name = $('#name'), wa = $('#wa'), email = $('#email');
  [name, wa, email].filter(Boolean).forEach(x => x.classList.remove('err'));
 
  if(!dateEl.value){
    toast('Pilih tanggal kunjungan trip terlebih dahulu.');
    return $('#interactiveCalendar').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  if(!state.session){
    toast('Pilih sesi waktu keberangkatan yang tersedia.');
    return $('#detSessionsCards').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  if(name.value.trim().length < 3){
    name.classList.add('err');
    toast('Isi nama lengkap pemesan.');
    return name.focus();
  }
  
  const waCheck = checkWhatsAppNumber(wa.value);
  if(waCheck.status !== 'valid'){
    wa.classList.add('err');
    updateWhatsAppUI();
    toast(waCheck.detail || 'Nomor WhatsApp belum valid (harus nomor seluler aktif 10-13 digit).');
    return wa.focus();
  }
 
  if (email) {
    const emailVal = email.value.trim();
    const isGuest = email.dataset.guest === '1';
    if ((isGuest && !emailVal) || (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal))) {
      email.classList.add('err');
      toast('Isi alamat email aktif yang valid agar E-Tiket dapat dikirim ke email Anda.');
      return email.focus();
    }
  }

  const f = $('#bookForm');
  const set = (n, v) => { f.elements[n].value = v; };
 
  set('package_id', curPkg().id);
  set('slot_id', state.session);
  set('trip_date', dateEl.value);
  set('passenger_count', state.pax);
  set('jeep_quantity', state.qty);
  set('arrival_type', 'self_drive');
  set('customer_name', name.value.trim());
  set('customer_phone', waCheck.localNumber || wa.value.trim());
  set('customer_email', email ? email.value.trim() : '');
  set('payment_mode', state.pay === 'dp' ? 'DP' : 'FULL');
  set('notes', $('#notes').value.trim());
 
  const btn = $('#submit');
  btn.disabled = true;
  btn.innerHTML = `<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Memproses E-Tiket…`;
  f.submit();
};
 
$('#notes').addEventListener('input', e => {
  $('#notesCount').textContent = e.target.value.length;
});

if ($('#wa') && $('#wa').value) {
  updateWhatsAppUI();
}
if ($('#notes')) {
  $('#notesCount').textContent = $('#notes').value.length;
}
if (state.pay) {
  document.querySelectorAll('.po').forEach(x => {
    const on = x.dataset.p === state.pay;
    x.classList.toggle('sel', on);
    x.setAttribute('aria-checked', on ? 'true' : 'false');
  });
}
 
renderInteractiveCalendar();

// Reset state tombol submit bila user menekan tombol Back di browser (bfcache HP)
window.addEventListener('pageshow', () => {
  const f = $('#bookForm');
  const btn = $('#submit');
  if (f) f.dataset.submitted = '0';
  if (btn && btn.disabled) {
    btn.disabled = false;
    btn.textContent = 'Lanjut ke Pembayaran';
  }
});
renderSessions();
update();

// Auto-refresh data kuota & sesi secara berkala (setiap 60 detik saat tab aktif)
setInterval(() => {
  if (document.visibilityState === 'visible' && dateEl && dateEl.value) {
    fetchSlotAvailability(dateEl.value, state.qty, true);
  }
}, 60000);

document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible' && dateEl && dateEl.value) {
    fetchSlotAvailability(dateEl.value, state.qty, true);
  }
});
</script>
@endsection