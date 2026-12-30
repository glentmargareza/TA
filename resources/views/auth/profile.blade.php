@extends('layouts.app')

@section('title', 'Profil Akun Wisatawan | Jeep Wukirsari')

@section('content')
<div class="py-8 sm:py-12 bg-wukirsari-cream">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs">
            <span class="font-bold block">{{ session('success') }}</span>
        </div>
        @endif

        @if(session('info'))
        <div class="p-4 bg-sky-50 border border-sky-200 text-sky-800 rounded-2xl text-xs">
            <span class="font-bold block">{{ session('info') }}</span>
        </div>
        @endif

        @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs">
            <span class="font-bold block">{{ session('error') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs">
            <span class="font-bold block">Gagal memperbarui profil:</span>
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Header Profile Card -->
        <div class="bg-white rounded-3xl border border-wukirsari-border p-5 sm:p-7 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-5 sm:gap-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-center gap-4 sm:gap-5 text-center sm:text-left">
                <div class="w-16 h-16 sm:w-18 sm:h-18 rounded-lg bg-wukirsari-sage/80 border border-wukirsari-border/60 text-wukirsari-primary flex items-center justify-center text-2xl sm:text-3xl font-extrabold shadow-2xs font-display shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                        <h1 class="text-[28px] sm:text-4xl font-bold text-merapiText-primary font-display leading-tight">
                            {{ $user->name }}
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-wukirsari-sage text-wukirsari-primary border border-wukirsari-border/70">
                            Wisatawan
                        </span>
                    </div>
                    <div class="text-xs text-merapiText-secondary flex flex-wrap items-center justify-center sm:justify-start gap-x-2 gap-y-0.5 pt-0.5">
                        <span>{{ $user->email }}</span>
                        @if($user->phone)
                        <span class="text-merapiText-muted/60" aria-hidden="true">•</span>
                        <span class="tabular-nums">{{ $user->phone }}</span>
                        @endif
                    </div>
                    <p class="text-xs text-merapiText-muted tabular-nums">
                        Bergabung sejak: {{ $user->created_at->translatedFormat('d M Y') }}
                    </p>
                </div>
            </div>

            <!-- Action Booking & Edit Profil -->
            <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-center md:justify-end pt-3 md:pt-0 border-t border-wukirsari-border/50 md:border-t-0">
                <button type="button" onclick="openEditProfileModal()" class="btn-sm px-4 rounded-full border border-wukirsari-border bg-white text-merapiText-primary hover:border-wukirsari-primary hover:text-wukirsari-primary transition-all cursor-pointer active:scale-95 inline-flex items-center justify-center">
                    Ubah Profil
                </button>
                <a href="{{ route('booking.create') }}" class="btn-sm inline-flex items-center justify-center px-5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs transition-all active:scale-95">
                    Booking Baru
                </a>
            </div>
        </div>

        <!-- Section Riwayat Pemesanan (My Bookings) -->
        <div class="space-y-4 w-full">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex items-center gap-2 shrink-0">
                    <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display whitespace-nowrap">
                        Riwayat Tiket & Pesanan Saya
                    </h2>
                    <span class="text-xs font-bold px-2.5 py-0.5 bg-wukirsari-sage text-wukirsari-primary rounded-full border border-wukirsari-border/60 tabular-nums">
                        {{ $myBookings->count() }}
                    </span>
                </div>
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 text-xs shrink-0">
                    <a href="{{ route('ticket.check') }}" class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-border bg-white text-merapiText-primary hover:text-wukirsari-primary hover:border-wukirsari-primary transition-colors shadow-2xs whitespace-nowrap">
                        Lacak Tiket dengan Kode
                    </a>
                    <button type="button" onclick="openClaimModal()" class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-primary/20 bg-wukirsari-sage/70 hover:bg-wukirsari-primary hover:text-white text-wukirsari-primary transition-all shadow-2xs cursor-pointer whitespace-nowrap">
                        Klaim Booking dengan Kode
                    </button>
                </div>
            </div>

            @if($myBookings->isEmpty())
            <div class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border p-5 sm:p-7 text-center space-y-3 shadow-2xs">
                <div class="space-y-1">
                    <h3 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Belum Ada Riwayat Pemesanan</h3>
                    <p class="text-xs text-merapiText-muted max-w-md mx-auto leading-relaxed">
                        Anda belum memiliki tiket tour jeep. Pilih paket perjalanan lereng Merapi sesuai jadwal yang Anda inginkan.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 justify-center pt-0.5">
                    <a href="{{ route('booking.create') }}" class="btn-sm inline-flex items-center justify-center px-5 rounded-full bg-wukirsari-primary text-white shadow-xs hover:bg-wukirsari-hover transition-all active:scale-95">
                        Pilih Paket & Booking Sekarang
                    </a>
                    <button type="button" onclick="openClaimModal()" class="btn-sm inline-flex items-center justify-center px-5 rounded-full border border-wukirsari-border bg-white text-wukirsari-primary hover:bg-wukirsari-sage/50 transition-all cursor-pointer active:scale-95 shadow-2xs">
                        Klaim Booking dengan Kode
                    </button>
                </div>
            </div>
            @else
            <div id="profileBookingsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($myBookings as $booking)
                @php
                    $bookingBadgeLabel = match($booking->booking_status) {
                        'DP_PAID' => 'DP (Sisa Rp ' . number_format($booking->remaining_amount, 0, ',', '.') . ')',
                        'PENDING' => 'Menunggu Pembayaran',
                        default => null,
                    };
                @endphp
                <div data-booking-item class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border p-4 sm:p-5 shadow-xs hover:border-wukirsari-primary/30 transition-all flex flex-col justify-between space-y-3 tabular-nums{{ $loop->index >= 6 ? ' hidden' : '' }}">
                    <div class="space-y-3">
                        {{-- Header Kartu --}}
                        <div class="flex items-center justify-between border-b border-wukirsari-border/70 pb-2.5 gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-xs uppercase font-bold tracking-wider text-merapiText-muted shrink-0">Kode:</span>
                                <h3 class="text-xs sm:text-sm font-bold font-display tabular-nums tracking-wide text-wukirsari-primary truncate leading-tight">
                                    {{ $booking->booking_code }}
                                </h3>
                            </div>
                            <div class="shrink-0">
                                <x-badge :status="$booking->booking_status" :label="$bookingBadgeLabel" />
                            </div>
                        </div>

                        {{-- Detail Informasi --}}
                        <div class="space-y-1.5 text-xs py-0.5">
                            {{-- Paket Wisata --}}
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-merapiText-muted shrink-0">Paket Wisata</span>
                                <span class="font-bold text-merapiText-primary text-right truncate">{{ $booking->package->name ?? '-' }}</span>
                            </div>

                            {{-- Jadwal Tour (Tanggal & Jam / Sesi) --}}
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-merapiText-muted shrink-0">Jadwal Tour</span>
                                <div class="text-right min-w-0">
                                    <span class="font-semibold text-merapiText-primary leading-tight">
                                        {{ \Carbon\Carbon::parse($booking->trip_date)->translatedFormat('d M Y') }}
                                    </span>
                                    @if($booking->slot)
                                    <span class="text-merapiText-muted block sm:inline sm:ml-1 font-normal leading-tight">
                                        • {{ $booking->slot->slot_label }}
                                    </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Jumlah Armada --}}
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-merapiText-muted shrink-0">Jumlah Armada</span>
                                <span class="font-semibold text-merapiText-primary text-right">
                                    {{ $booking->jeep_quantity }} Jeep <span class="text-merapiText-muted font-normal">({{ $booking->passenger_count }} Orang)</span>
                                </span>
                            </div>

                            {{-- Total Tagihan --}}
                            <div class="flex items-center justify-between gap-3 pt-1.5 border-t border-dashed border-wukirsari-border">
                                <span class="text-merapiText-muted font-medium shrink-0">Total Tagihan</span>
                                <span class="font-bold text-sm text-merapiText-primary text-right money">
                                    Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Kartu --}}
                    <div class="pt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-wukirsari-border/60">
                        <span class="text-xs text-merapiText-muted">
                            {{ $booking->created_at->diffForHumans() }}
                        </span>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($booking->isPendingPayment())
                                <a href="{{ route('booking.payment', $booking->booking_code) }}"
                                   class="btn-sm inline-flex items-center justify-center px-4 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs transition-all active:scale-95 whitespace-nowrap">
                                    Lanjutkan Pembayaran
                                </a>
                            @elseif($booking->isCompleted())
                                <a href="{{ route('booking.success', $booking->booking_code) }}"
                                   class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-border bg-white text-merapiText-primary hover:border-wukirsari-primary hover:text-wukirsari-primary transition-all shadow-2xs active:scale-95 whitespace-nowrap">
                                    Buka E-Tiket
                                </a>
                                @if($booking->canWriteReview($reviewedPackageIds ?? []))
                                <a href="{{ route('reviews.index', array_filter(['action' => 'write', 'package' => $booking->package?->slug])) }}"
                                   class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-primary/20 bg-wukirsari-sage/70 hover:bg-wukirsari-primary hover:text-white text-wukirsari-primary transition-all shadow-2xs active:scale-95 whitespace-nowrap">
                                    Tulis Ulasan
                                </a>
                                @endif
                            @elseif($booking->hasTicketAccess())
                                <a href="{{ route('booking.success', $booking->booking_code) }}"
                                   class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-primary/20 bg-wukirsari-sage/70 hover:bg-wukirsari-primary hover:text-white text-wukirsari-primary transition-all shadow-2xs active:scale-95 whitespace-nowrap">
                                    Buka E-Tiket
                                </a>
                            @elseif($booking->isCancelled())
                                <a href="{{ route('booking.create', $booking->package?->slug ? ['package' => $booking->package->slug] : []) }}"
                                   class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-border bg-white text-merapiText-primary hover:border-wukirsari-primary hover:text-wukirsari-primary transition-all shadow-2xs active:scale-95 whitespace-nowrap">
                                    Pesan Lagi
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            @if($myBookings->count() > 6)
            <div id="showMoreBookingsWrap" class="flex justify-center pt-1">
                <button type="button"
                        id="btnShowMoreBookings"
                        onclick="showMoreBookings()"
                        class="btn-sm px-5 rounded-full border border-wukirsari-border bg-white text-merapiText-primary hover:border-wukirsari-primary hover:text-wukirsari-primary transition-all cursor-pointer active:scale-95 shadow-2xs inline-flex items-center justify-center">
                    Tampilkan lebih banyak
                </button>
            </div>
            @endif
            @endif
        </div>

        <!-- Section Ulasan & Testimoni Saya -->
        <div class="space-y-4 pt-6 border-t border-wukirsari-border w-full">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-base sm:text-lg font-bold text-merapiText-primary font-display">
                        Ulasan & Testimoni Saya
                    </h2>
                    <span class="text-xs font-bold px-2.5 py-0.5 bg-wukirsari-sage text-wukirsari-primary rounded-full border border-wukirsari-border/60 tabular-nums">
                        {{ $myReviews->count() }}
                    </span>
                </div>
                <a href="{{ route('reviews.index', ['action' => 'write']) }}" class="btn-sm inline-flex items-center justify-center px-4 rounded-full border border-wukirsari-border bg-white text-wukirsari-primary hover:border-wukirsari-primary hover:bg-wukirsari-sage/50 transition-colors shadow-2xs whitespace-nowrap">
                    Tulis Ulasan Baru
                </a>
            </div>

            @if($myReviews->isEmpty())
            <div class="bg-white rounded-3xl border border-wukirsari-border p-6 sm:p-8 text-center space-y-3 shadow-2xs">
                <p class="text-xs sm:text-sm text-merapiText-secondary max-w-md mx-auto leading-relaxed">
                    Anda belum menuliskan ulasan. Bagikan cerita keseruan Anda setelah trip offroad lereng Merapi!
                </p>
                <div>
                    <a href="{{ route('reviews.index', ['action' => 'write']) }}" class="btn-sm inline-flex items-center justify-center px-5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white transition-all shadow-xs active:scale-95">
                        Tulis Ulasan Sekarang
                    </a>
                </div>
            </div>
            @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($myReviews as $rev)
                <div class="bg-white rounded-3xl border border-wukirsari-border p-5 shadow-2xs space-y-3 hover:border-wukirsari-primary/40 transition-all flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="text-xs sm:text-sm font-bold text-merapiText-primary font-display block">
                                    {{ $rev->package->name ?? 'Tour Jeep Wukirsari' }}
                                </span>
                                <div class="flex items-center gap-1 mt-1 tabular-nums">
                                    @for($i = 1; $i <= 5; $i++)
                                        <x-icon :name="$i <= $rev->rating ? 'star' : 'star-outline'" class="w-4 h-4 {{ $i <= $rev->rating ? 'text-amber-700' : 'text-slate-500' }} shrink-0" />
                                    @endfor
                                    <span class="text-xs font-bold text-merapiText-primary ml-1">{{ $rev->rating }}.0 / 5.0</span>
                                </div>
                            </div>

                            <!-- Tombol Edit & Delete (40x40px dengan aria-label sesuai spesifikasi) -->
                            <x-admin.action-group class="shrink-0">
                                <button type="button"
                                        onclick="handleEditReviewClick(this)"
                                        data-id="{{ $rev->id }}"
                                        data-rating="{{ $rev->rating }}"
                                        data-city="{{ $rev->city }}"
                                        data-comment="{{ $rev->comment }}"
                                        class="btn-icon w-10 h-10 p-1.5 rounded-xl border border-wukirsari-border bg-white text-wukirsari-primary hover:border-wukirsari-primary hover:bg-wukirsari-sage/40 transition-all cursor-pointer inline-flex items-center justify-center shrink-0 shadow-2xs"
                                        title="Ubah ulasan"
                                        aria-label="Ubah ulasan">
                                    <x-icon name="pencil" class="w-4 h-4 shrink-0" />
                                </button>

                                <form action="{{ route('reviews.destroy', $rev->id) }}"
                                      method="POST"
                                      class="inline"
                                      data-confirm-title="Hapus Ulasan"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus ulasan ini?"
                                      data-confirm-type="danger"
                                      data-confirm-text="Ya, Hapus Ulasan"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn-icon w-10 h-10 p-1.5 rounded-xl border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 hover:border-rose-300 transition-all cursor-pointer inline-flex items-center justify-center shrink-0 shadow-2xs"
                                            title="Hapus ulasan"
                                            aria-label="Hapus ulasan">
                                        <x-icon name="trash" class="w-4 h-4 shrink-0" />
                                    </button>
                                </form>
                            </x-admin.action-group>
                        </div>

                        <p class="text-xs sm:text-sm text-merapiText-secondary italic leading-relaxed">
                            "{{ $rev->comment }}"
                        </p>
                    </div>

                    <div class="pt-2 border-t border-wukirsari-border/60 text-xs text-merapiText-muted flex items-center justify-between">
                        <span>Kota: {{ $rev->city ?? 'Wisatawan' }}</span>
                        <span>{{ $rev->created_at->diffForHumans() }}</span>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

    </div>
</div>

<div id="claimBookingModal" role="dialog" aria-modal="true" aria-labelledby="claimBookingModalTitle" onclick="if(event.target === this) closeClaimModal()" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
    <div data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full shadow-2xl border border-wukirsari-border flex flex-col overflow-hidden">
        <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-white shrink-0">
            <div class="min-w-0">
                <h2 id="claimBookingModalTitle" class="text-base font-bold text-merapiText-primary font-display">Klaim Booking Saya</h2>
                <p class="text-xs text-merapiText-secondary">Hubungkan tiket booking ke akun profil Anda</p>
            </div>
            <button type="button" onclick="closeClaimModal()" class="btn-icon rounded-full hover:bg-wukirsari-sage text-merapiText-secondary hover:text-merapiText-primary inline-flex items-center justify-center transition-colors cursor-pointer shrink-0" aria-label="Tutup modal">
                <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
            </button>
        </div>

        <form action="{{ route('booking.claim') }}" method="POST" class="flex flex-col flex-1 min-h-0">
            @csrf
            <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                <div>
                    <label for="claimBookingCode" class="block text-xs font-semibold text-merapiText-primary mb-1.5">Kode Booking *</label>
                    <input type="text" id="claimBookingCode" name="booking_code" required placeholder="Contoh: WKR-XXXXXXXX" maxlength="20"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs font-display tracking-widest uppercase focus:border-wukirsari-primary tabular-nums"
                        oninput="this.value = this.value.toUpperCase()">
                    <p class="text-xs text-merapiText-muted mt-1.5 leading-relaxed">
                        Kode booking tercantum di halaman konfirmasi atau pesan WhatsApp yang Anda terima saat memesan.
                    </p>
                </div>
            </div>
            <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-wukirsari-border bg-wukirsari-cream/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 shrink-0">
                <button type="button" onclick="closeClaimModal()" class="min-h-11 px-5 py-2.5 rounded-full border border-wukirsari-border bg-white text-merapiText-secondary hover:bg-wukirsari-cream text-xs font-semibold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-11 px-6 py-2.5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-xs font-bold transition-all shadow-xs cursor-pointer active:scale-95">
                    Klaim Booking
                </button>
            </div>
        </form>
    </div>
</div>

<div id="editProfileModal" role="dialog" aria-modal="true" aria-labelledby="editProfileModalTitle" onclick="if(event.target === this) closeEditProfileModal()" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 {{ $errors->any() ? '' : 'hidden' }}">
    <div data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl max-w-lg w-full shadow-2xl border border-wukirsari-border flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-white shrink-0">
            <div class="min-w-0">
                <h2 id="editProfileModalTitle" class="text-base font-bold text-merapiText-primary font-display">Ubah Profil Saya</h2>
                <p class="text-xs text-merapiText-secondary">Perbarui informasi data diri atau kata sandi akun</p>
            </div>
            <button type="button" onclick="closeEditProfileModal()" class="btn-icon rounded-full hover:bg-wukirsari-sage text-merapiText-secondary hover:text-merapiText-primary inline-flex items-center justify-center transition-colors cursor-pointer shrink-0" aria-label="Tutup modal">
                <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
            </button>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PUT')
            <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                <div>
                    <label for="profileEditName" class="block text-xs font-semibold text-merapiText-primary mb-1.5">Nama Lengkap *</label>
                    <input type="text" id="profileEditName" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="profileEditEmail" class="block text-xs font-semibold text-merapiText-primary mb-1.5">Alamat Email *</label>
                        <input type="email" id="profileEditEmail" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                    </div>
                    <div>
                        <label for="profileEditPhone" class="block text-xs font-semibold text-merapiText-primary mb-1.5">Nomor WhatsApp / HP *</label>
                        <input type="tel" inputmode="tel" autocomplete="tel" id="profileEditPhone" name="phone" value="{{ old('phone', $user->phone) }}" required placeholder="Contoh: 081228677843" class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs tabular-nums focus:border-wukirsari-primary">
                    </div>
                </div>

                <div class="pt-2 border-t border-wukirsari-border/70">
                    <span class="block text-xs font-bold text-merapiText-primary mb-1">Ganti Kata Sandi (Opsional)</span>
                    <p class="text-xs text-merapiText-muted mb-3">Kosongkan jika tidak ingin mengganti kata sandi.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="profileNewPassword" class="block text-xs font-medium text-merapiText-secondary mb-1">Kata Sandi Baru</label>
                            <input type="password" name="password" id="profileNewPassword" autocomplete="new-password" placeholder="Minimal 6 karakter" class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                        </div>
                        <div>
                            <label for="profileConfirmPassword" class="block text-xs font-medium text-merapiText-secondary mb-1">Konfirmasi Sandi Baru</label>
                            <input type="password" name="password_confirmation" id="profileConfirmPassword" autocomplete="new-password" placeholder="Ketik ulang sandi" class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label for="profileCurrentPassword" class="block text-xs font-medium text-merapiText-secondary mb-1">Kata Sandi Saat Ini (wajib jika mengganti email)</label>
                        <input type="password" name="current_password" id="profileCurrentPassword" autocomplete="current-password" placeholder="Masukkan kata sandi saat ini" class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                    </div>
                </div>
            </div>

            <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-wukirsari-border bg-wukirsari-cream/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 shrink-0">
                <button type="button" onclick="closeEditProfileModal()" class="min-h-11 inline-flex items-center justify-center px-5 py-2.5 rounded-full border border-wukirsari-border bg-white text-merapiText-secondary hover:bg-wukirsari-cream text-xs font-semibold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-11 inline-flex items-center justify-center px-6 py-2.5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-xs font-bold transition-all shadow-xs cursor-pointer active:scale-95">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditProfileModal() {
        const modal = document.getElementById('editProfileModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeEditProfileModal() {
        const modal = document.getElementById('editProfileModal');
        if (modal) modal.classList.add('hidden');
    }

    function openClaimModal() {
        const modal = document.getElementById('claimBookingModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeClaimModal() {
        const modal = document.getElementById('claimBookingModal');
        if (modal) modal.classList.add('hidden');
    }

    function showMoreBookings() {
        const hiddenCards = Array.from(document.querySelectorAll('#profileBookingsGrid [data-booking-item].hidden'));
        hiddenCards.slice(0, 6).forEach((el) => el.classList.remove('hidden'));
        if (hiddenCards.length <= 6) {
            const wrap = document.getElementById('showMoreBookingsWrap');
            if (wrap) wrap.classList.add('hidden');
        }
    }
</script>
@endsection
