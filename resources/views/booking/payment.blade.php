@extends('layouts.app')

@section('title', 'Pembayaran Booking ' . $booking->booking_code . ' | Jeep Wukirsari')

@section('content')
@php
    $payableAmount = (int) round($booking->paid_amount);
    $activeCashPayment = $booking->payments->where('payment_type', 'CASH')->where('payment_status', 'PENDING')->first();
    $isCashActive = ($activeCashPayment !== null);
    $briFee  = \App\Services\PaymentFeeService::calculate('bri_va', $payableAmount);
    $danaFee = \App\Services\PaymentFeeService::calculate('dana', $payableAmount);
    $cashFee = \App\Services\PaymentFeeService::calculate('cash', $payableAmount);
    $frontendFeeRates = \App\Services\PaymentFeeService::getFrontendRates();
    $csPhone = trim((string) (\App\Services\BasecampService::getSettings()['cs_phone'] ?? ''));
    $paymentErrorMsg = $csPhone !== ''
        ? "Pembayaran belum bisa diproses. Silakan coba lagi, pilih metode lain, atau hubungi basecamp di {$csPhone}."
        : 'Pembayaran belum bisa diproses. Silakan coba lagi, pilih metode lain, atau hubungi basecamp.';

    $briVaPayment = !$isCashActive
        ? $booking->payments->first(function ($p) {
            $method = strtolower((string) ($p->payment_method ?: $p->payment_type));
            return $method === 'bri_va'
                && !empty($p->va_number)
                && in_array($p->payment_status, ['PENDING', 'EXPIRED'], true);
        })
        : null;
    $hasBriVa = ($briVaPayment !== null);
    $isBriVaExpired = $hasBriVa && (
        $briVaPayment->payment_status === 'EXPIRED'
        || ($briVaPayment->expires_at !== null && $briVaPayment->expires_at->isPast())
    );
    $briVaRaw = $hasBriVa ? preg_replace('/\s+/', '', (string) $briVaPayment->va_number) : '';
    $briVaFormatted = $briVaRaw !== '' ? trim(chunk_split($briVaRaw, 4, ' ')) : '-';
    $briGrossAmount = $hasBriVa ? (int) round($briVaPayment->gross_amount) : (int) $briFee['total_amount'];
    $briAdminFeeVal = ($hasBriVa && $briVaPayment->admin_fee !== null) ? (int) round($briVaPayment->admin_fee) : (int) $briFee['admin_fee'];
    $briExpiresIso = ($hasBriVa && $briVaPayment->expires_at) ? $briVaPayment->expires_at->toIso8601String() : '';
    $briRemainingText = '-';
    if ($hasBriVa) {
        if ($isBriVaExpired) {
            $briRemainingText = '00:00';
        } elseif ($briVaPayment->expires_at) {
            $diffSec = max(0, $briVaPayment->expires_at->timestamp - now()->timestamp);
            $briRemainingText = sprintf('%02d:%02d', intdiv($diffSec, 60), $diffSec % 60);
        }
    }
    $initialBriVaPayload = $hasBriVa ? [
        'va_number' => $briVaRaw,
        'gross_amount' => $briGrossAmount,
        'admin_fee' => $briAdminFeeVal,
        'expires_at' => $briExpiresIso,
        'is_expired' => $isBriVaExpired,
    ] : null;
@endphp

<div class="py-10 sm:py-14 bg-wukirsari-cream min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <x-stepper :step="2" />

        <!-- NOTIFIKASI FLASH & FEEDBACK -->
        @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-300 text-emerald-900 rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>{{ session('success') }}</div>
        </div>
        @endif

        @if(session('info'))
        <div class="mb-6 p-4 bg-wukirsari-sage/70 border border-wukirsari-primary/30 text-wukirsari-primary rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-3 shadow-xs">
            <svg class="w-5 h-5 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>{{ session('info') }}</div>
        </div>
        @endif

        @if(session('warning'))
        <div class="mb-6 p-4 bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-3 shadow-xs">
            <svg class="w-5 h-5 text-amber-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div>{{ session('warning') }}</div>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 bg-rose-50 border border-rose-300 text-rose-900 rounded-2xl text-xs sm:text-sm font-medium flex items-center gap-3 shadow-xs">
            <svg class="w-5 h-5 text-rose-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>{{ session('error') }}</div>
        </div>
        @endif

        @if(isset($errors) && $errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-300 text-rose-900 rounded-2xl text-xs sm:text-sm shadow-xs">
            <div class="font-bold mb-1 flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Terdapat kesalahan:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- HEADER HALAMAN -->
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-[28px] sm:text-4xl font-extrabold text-merapiText-primary font-display">
                        Pembayaran Reservasi
                    </h1>
                    <p class="text-merapiText-secondary text-sm mt-1">
                        Selesaikan pembayaran dengan aman melalui metode pembayaran resmi Paguyuban Jeep Wukirsari.
                    </p>
                </div>
                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <span class="text-xs font-medium text-merapiText-muted">Kode Booking:</span>
                    <span class="px-3.5 py-1.5 rounded-full bg-wukirsari-sage text-wukirsari-primary font-display tabular-nums tracking-wide font-bold text-xs sm:text-sm">
                        {{ $booking->booking_code }}
                    </span>
                </div>
            </div>
        </div>

        <!-- TATA LETAK 2 KOLOM (DESKTOP) / BERTUMPUK (MOBILE) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <div class="lg:col-span-7 space-y-6">
                
                <div id="paymentMethodGroup" tabindex="-1" role="radiogroup" aria-label="Pilih metode pembayaran" class="grid grid-cols-1 lg:grid-cols-3 gap-3.5">

                    <button type="button" id="tabBtnBri" onclick="switchTab('bri')" role="radio" aria-checked="true"
                         class="p-4 sm:p-5 rounded-3xl border transition-all cursor-pointer text-left bg-white option-card sel relative flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-lg bg-[#00529C] text-white font-extrabold flex items-center justify-center text-xs tracking-wider shrink-0 shadow-xs">
                            BRI
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-merapiText-primary">BRI Virtual Account</span>
                            </div>
                            <p class="text-xs text-merapiText-secondary mt-1 line-clamp-1">
                                Verifikasi otomatis instan
                            </p>
                        </div>
                        <span class="po-check absolute top-3 right-3 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 transition-opacity"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                    </button>

                    <button type="button" id="tabBtnDana" onclick="switchTab('dana')" role="radio" aria-checked="false"
                         class="p-4 sm:p-5 rounded-3xl border transition-all cursor-pointer text-left bg-white option-card relative flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-lg bg-sky-700 text-white font-extrabold flex items-center justify-center text-xs tracking-wider shrink-0 shadow-xs">
                            DANA
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-merapiText-primary">DANA</span>
                            </div>
                            <p class="text-xs text-merapiText-secondary mt-1 line-clamp-1">
                                E-Wallet Digital Instan
                            </p>
                        </div>
                        <span class="po-check absolute top-3 right-3 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 transition-opacity"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                    </button>

                    @php
                        $cashDisabledReason = $booking->cashDisabledReason();
                        $canPayCash = $cashDisabledReason === null;
                    @endphp
                    <button type="button" id="tabBtnCash"
                         @if($canPayCash) onclick="switchTab('cash')" @else disabled title="{{ $cashDisabledReason }}" @endif
                         role="radio" aria-checked="false"
                         class="p-4 sm:p-5 rounded-3xl border transition-all text-left bg-white option-card relative flex items-start gap-3.5 {{ $canPayCash ? 'cursor-pointer' : 'opacity-55 cursor-not-allowed' }}">
                        <div class="w-11 h-11 rounded-lg {{ $canPayCash ? 'bg-emerald-700' : 'bg-slate-600' }} text-white font-extrabold flex items-center justify-center text-xs tracking-wider shrink-0 shadow-xs">
                            CASH
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-merapiText-primary">Bayar Tunai di Loket</span>
                            </div>
                            <p class="text-xs {{ $canPayCash ? 'text-merapiText-secondary' : 'text-rose-700 font-medium' }} mt-1">
                                {{ $canPayCash ? 'Tunai saat tiba di basecamp (1 Jeep, H-0/H-1)' : ($booking->jeep_quantity > 1 ? 'Tidak tersedia untuk >1 Jeep' : 'Hanya untuk jadwal H-0 / H-1') }}
                            </p>
                        </div>
                        <span class="po-check absolute top-3 right-3 w-5 h-5 rounded-full bg-wukirsari-primary text-white flex items-center justify-center opacity-0 transition-opacity"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                    </button>

                </div>

                <div id="paymentStepsPanel" class="bg-white rounded-3xl border border-wukirsari-border p-5 sm:p-6 shadow-xs {{ $hasBriVa ? 'hidden' : '' }}">
                    <div class="hidden lg:flex items-center gap-2 text-xs font-bold text-merapiText-secondary border-b border-wukirsari-border pb-3 mb-4">
                        <svg class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Langkah Pembayaran</span>
                    </div>

                    <button type="button" id="btnTogglePaymentSteps"
                            onclick="togglePaymentStepsAccordion()"
                            aria-expanded="false" aria-controls="paymentStepsBody"
                            class="flex lg:hidden w-full items-center justify-between h-11 px-1 rounded-xl text-left text-sm font-semibold text-merapiText-primary cursor-pointer">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Lihat langkah pembayaran</span>
                        </span>
                        <svg id="chevronPaymentSteps" class="w-4 h-4 text-merapiText-muted transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="paymentStepsBody" class="hidden lg:block mt-3 lg:mt-0">
                        <ol class="space-y-3 text-xs text-merapiText-secondary" id="paymentStepsList">
                            @if(!$hasBriVa)
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">1</span>
                                <span>Klik tombol <strong>Terbitkan Nomor BRI Virtual Account</strong> di bawah.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">2</span>
                                <span>Catat atau salin <strong>Nomor BRIVA</strong> yang muncul.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">3</span>
                                <span>Buka BRImo / ATM BRI / Internet Banking, pilih menu <strong>BRIVA</strong>.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">4</span>
                                <span>Masukkan nomor BRIVA dan bayar tepat nominal yang tertera.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">5</span>
                                <span>E-Tiket akan aktif otomatis setelah pembayaran dikonfirmasi sistem.</span>
                            </li>
                            @endif
                        </ol>
                    </div>
                </div>

                <div id="panelBri" class="bg-white rounded-3xl border border-wukirsari-border p-5 sm:p-7 shadow-xs space-y-6">

                    <!-- Header -->
                    <div class="flex items-center justify-between border-b border-wukirsari-border pb-3">
                        <h2 class="text-base font-bold text-merapiText-primary font-display">
                            <span>BRI Virtual Account</span>
                        </h2>
                    </div>

                    <!-- STATE 1: Belum generate VA -->
                    <div id="boxGenerateBri" class="{{ $hasBriVa ? 'hidden' : '' }}">
                        <div id="paymentErrorAlert" class="hidden mb-4">
                            <x-alert type="danger" :dismissible="false">
                                <span id="paymentErrorMessage"></span>
                            </x-alert>
                        </div>
                        <button type="button" id="btnGenerateBriVa"
                                onclick="generateBriVa()"
                                class="w-full py-4 px-6 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white font-bold text-sm flex items-center justify-center gap-2 shadow-lg shadow-wukirsari-primary/25 transition-all active:scale-98 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span id="btnGenerateBriText">Terbitkan Nomor BRI Virtual Account</span>
                        </button>
                    </div>

                    <!-- STATE 2: VA sudah diterbitkan -->
                    <div id="boxActiveBriVa" class="{{ $hasBriVa ? '' : 'hidden' }} space-y-5">

                        <!-- Nomor VA -->
                        <div class="border-b border-wukirsari-border pb-5">
                            <span class="text-xs text-merapiText-muted block mb-1.5">Nomor BRI Virtual Account</span>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <span id="briVaDisplay" class="text-[17px] min-[375px]:text-xl sm:text-2xl md:text-3xl font-display tracking-wide sm:tracking-wider font-extrabold tabular-nums whitespace-nowrap {{ $isBriVaExpired ? 'text-slate-500' : 'text-merapiText-primary' }}">
                                    {{ $hasBriVa ? $briVaFormatted : '-' }}
                                </span>
                                <button type="button" id="btnCopyBriVa"
                                        data-copy="{{ $briVaRaw }}"
                                        @if($isBriVaExpired) disabled @endif
                                        onclick="if (!this.disabled) copyToClipboard(this.getAttribute('data-copy') || window._briVaRaw || '', 'btnCopyBriVaText')"
                                        class="inline-flex items-center justify-center gap-2 min-w-[44px] lg:min-w-[40px] h-11 lg:h-10 px-4 rounded-full border border-wukirsari-border hover:border-slate-400 bg-white hover:bg-wukirsari-cream text-sm font-semibold text-merapiText-primary shadow-xs transition-all active:scale-95 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none shrink-0">
                                    <svg class="w-4 h-4 text-merapiText-secondary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                    <span id="btnCopyBriVaText">Salin BRIVA</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 tabular-nums">
                            <div class="p-3.5 rounded-lg bg-wukirsari-cream border border-wukirsari-border">
                                <span class="text-xs text-merapiText-muted block">Nominal Tepat</span>
                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <span id="briGrossDisplay" class="text-sm font-extrabold text-wukirsari-primary font-display tabular-nums">
                                        {{ $hasBriVa ? 'Rp ' . number_format($briGrossAmount, 0, ',', '.') : '-' }}
                                    </span>
                                    <button type="button" id="btnCopyBriAmt"
                                            data-copy="{{ $hasBriVa ? $briGrossAmount : '' }}"
                                            @if($isBriVaExpired) disabled @endif
                                            onclick="if (!this.disabled) copyToClipboard(this.getAttribute('data-copy') || window._briGrossRaw || '', 'btnCopyBriAmtText')"
                                            class="inline-flex items-center justify-center min-w-[44px] lg:min-w-[40px] h-11 lg:h-10 px-4 rounded-full text-sm font-semibold text-wukirsari-primary bg-wukirsari-sage/70 hover:bg-wukirsari-sage transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none shrink-0">
                                        <span id="btnCopyBriAmtText">Salin</span>
                                    </button>
                                </div>
                                <span class="text-xs text-merapiText-secondary block mt-1 tabular-nums" id="briGrossSubnote">
                                    (Termasuk biaya admin Rp {{ number_format($briAdminFeeVal, 0, ',', '.') }})
                                </span>
                            </div>
                            <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200">
                                <span class="text-xs text-amber-800 block">Sisa waktu pembayaran</span>
                                <span id="briCountdownTimer" class="text-sm font-extrabold text-amber-900 font-display tracking-wide mt-1 block tabular-nums">{{ $briRemainingText }}</span>
                            </div>
                        </div>

                        <p class="text-[13px] text-merapiText-secondary leading-relaxed">
                            E-Tiket akan aktif otomatis setelah pembayaran diterima.
                        </p>

                        <div id="briExpiredBox" class="{{ $isBriVaExpired ? '' : 'hidden' }} p-4 rounded-2xl bg-rose-50 border border-rose-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            @if($isBriVaExpired)
                            <div class="flex items-center gap-2.5 text-rose-900">
                                <svg class="w-5 h-5 text-rose-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="text-sm font-bold">Waktu pembayaran habis</span>
                            </div>
                            <button type="button" id="btnChooseOtherMethod" onclick="chooseOtherPaymentMethod()"
                                    class="w-full sm:w-auto min-h-[44px] sm:min-h-[40px] px-5 py-2.5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-xs sm:text-sm font-bold transition-all cursor-pointer shrink-0">
                                Pilih Metode Lain
                            </button>
                            @endif
                        </div>

                        <!-- Instruksi Pembayaran (Accordion) -->
                        <div id="briInstructionsWrapper" class="{{ $isBriVaExpired ? 'hidden' : '' }}">
                            <p class="font-bold text-sm text-merapiText-primary mb-3">Cara Pembayaran BRIVA</p>
                            <div class="space-y-2" id="briInstructions">

                                <!-- BRImo -->
                                <div class="border border-wukirsari-border rounded-2xl overflow-hidden">
                                    <button type="button" onclick="toggleBriAccordion('brimo')"
                                            class="w-full min-h-[44px] flex items-center justify-between px-4 py-3 text-sm font-semibold text-merapiText-primary hover:bg-wukirsari-cream transition-colors text-left cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-[#00529C]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                            </svg>
                                            BRImo (Mobile Banking BRI)
                                        </span>
                                        <svg id="chevron-brimo" class="w-4 h-4 text-merapiText-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div id="acc-brimo" class="hidden px-4 pb-4 text-xs text-merapiText-secondary space-y-1 leading-relaxed">
                                        <ol class="list-decimal pl-4 space-y-1">
                                            <li>Buka aplikasi <strong>BRImo</strong> di smartphone Anda.</li>
                                            <li>Pilih menu <strong>Transfer</strong> &rarr; <strong>Virtual Account BRI</strong>.</li>
                                            <li>Masukkan nomor BRIVA yang tertera di atas.</li>
                                            <li>Konfirmasi detail transaksi dan masukkan nominal tepat.</li>
                                            <li>Masukkan PIN BRImo untuk menyelesaikan transaksi.</li>
                                        </ol>
                                    </div>
                                </div>

                                <!-- ATM BRI -->
                                <div class="border border-wukirsari-border rounded-2xl overflow-hidden">
                                    <button type="button" onclick="toggleBriAccordion('atm')"
                                            class="w-full min-h-[44px] flex items-center justify-between px-4 py-3 text-sm font-semibold text-merapiText-primary hover:bg-wukirsari-cream transition-colors text-left cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-[#00529C]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                            </svg>
                                            ATM BRI
                                        </span>
                                        <svg id="chevron-atm" class="w-4 h-4 text-merapiText-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div id="acc-atm" class="hidden px-4 pb-4 text-xs text-merapiText-secondary space-y-1 leading-relaxed">
                                        <ol class="list-decimal pl-4 space-y-1">
                                            <li>Masukkan kartu ATM BRI dan PIN Anda.</li>
                                            <li>Pilih menu <strong>Transaksi Lain</strong> &rarr; <strong>Pembayaran</strong>.</li>
                                            <li>Pilih <strong>BRIVA</strong>.</li>
                                            <li>Masukkan nomor BRIVA di atas, lalu konfirmasi nominal.</li>
                                            <li>Transaksi selesai. Simpan struk sebagai bukti.</li>
                                        </ol>
                                    </div>
                                </div>

                                <!-- Internet Banking -->
                                <div class="border border-wukirsari-border rounded-2xl overflow-hidden">
                                    <button type="button" onclick="toggleBriAccordion('ibank')"
                                            class="w-full min-h-[44px] flex items-center justify-between px-4 py-3 text-sm font-semibold text-merapiText-primary hover:bg-wukirsari-cream transition-colors text-left cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-[#00529C]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                            </svg>
                                            Internet Banking BRI
                                        </span>
                                        <svg id="chevron-ibank" class="w-4 h-4 text-merapiText-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div id="acc-ibank" class="hidden px-4 pb-4 text-xs text-merapiText-secondary space-y-1 leading-relaxed">
                                        <ol class="list-decimal pl-4 space-y-1">
                                            <li>Login ke <strong>ib.bri.co.id</strong>.</li>
                                            <li>Pilih <strong>Pembayaran</strong> &rarr; <strong>BRIVA</strong>.</li>
                                            <li>Masukkan nomor BRIVA dan konfirmasi.</li>
                                            <li>Masukkan password Internet Banking dan mToken untuk otorisasi.</li>
                                        </ol>
                                    </div>
                                </div>

                                <!-- Transfer Bank Lain -->
                                <div class="border border-wukirsari-border rounded-2xl overflow-hidden">
                                    <button type="button" onclick="toggleBriAccordion('other')"
                                            class="w-full min-h-[44px] flex items-center justify-between px-4 py-3 text-sm font-semibold text-merapiText-primary hover:bg-wukirsari-cream transition-colors text-left cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-merapiText-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                            </svg>
                                            Transfer dari Bank / E-Wallet Lain
                                        </span>
                                        <svg id="chevron-other" class="w-4 h-4 text-merapiText-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div id="acc-other" class="hidden px-4 pb-4 text-xs text-merapiText-secondary space-y-1 leading-relaxed">
                                        <ol class="list-decimal pl-4 space-y-1">
                                            <li>Buka aplikasi m-Banking atau Internet Banking bank Anda.</li>
                                            <li>Pilih menu <strong>Transfer Antar Bank</strong>.</li>
                                            <li>Pilih <strong>Bank BRI</strong> (kode: <strong>002</strong>) sebagai bank tujuan.</li>
                                            <li>Masukkan nomor BRIVA sebagai rekening tujuan.</li>
                                            <li>Masukkan nominal tepat, lalu konfirmasi dan selesaikan transfer.</li>
                                        </ol>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>

                </div>

                <div id="panelDana" class="hidden bg-white rounded-3xl border border-wukirsari-border p-6 sm:p-7 shadow-xs space-y-5">
                    <div class="flex items-center justify-between border-b border-wukirsari-border pb-3">
                        <h2 class="text-base font-bold text-merapiText-primary font-display">
                            <span>DANA (E-Wallet Digital)</span>
                        </h2>
                    </div>

                    <div class="p-5 rounded-lg bg-amber-50 border border-amber-200/80 space-y-3">
                        <div>
                            <h3 class="text-sm font-bold text-amber-950">Kanal Pembayaran Belum Tersedia</h3>
                            <p class="text-xs text-amber-900 mt-1 leading-relaxed">
                                Kanal pembayaran digital instan melalui DANA saat ini masih dalam proses aktivasi. Demi kelancaran reservasi Anda, silakan gunakan metode <strong>BRI Virtual Account</strong> atau pilih opsi <strong>Bayar Tunai di Loket Kasir</strong>.
                            </p>
                        </div>
                        
                        <div class="pt-3 border-t border-amber-200/60 flex flex-wrap gap-2.5">
                            <button type="button" onclick="switchTab('bri')" 
                                    class="btn-sm rounded-full bg-wukirsari-primary text-white text-xs font-semibold hover:bg-wukirsari-hover transition-all">
                                Gunakan BRI Virtual Account
                            </button>
                            <button type="button" onclick="switchTab('cash')" 
                                    class="btn-sm rounded-full bg-white border border-wukirsari-border text-merapiText-primary text-xs font-semibold hover:bg-wukirsari-cream transition-all">
                                Pilih Bayar di Loket Kasir
                            </button>
                        </div>
                    </div>
                </div>
                <div id="panelCash" class="hidden bg-white rounded-3xl border border-wukirsari-border p-6 sm:p-7 shadow-xs space-y-6">

                    <div class="flex items-center justify-between border-b border-wukirsari-border pb-3">
                        <h2 class="text-base font-bold text-merapiText-primary font-display">
                            <span>Bayar Tunai di Loket Kasir Basecamp</span>
                        </h2>
                    </div>

                    @if($isCashActive)
                    @php
                        $cashQrData = route('ticket.show', ['code' => $booking->booking_code, 'token' => $booking->qr_token]);
                        $cashQrUrl  = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($cashQrData) . '&color=1E3F20&bgcolor=FFFFFF&margin=4&format=png';
                    @endphp
                    <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200/90 space-y-4">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-2 text-xs font-bold text-amber-900">
                                <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                BELUM LUNAS: Menunggu Pembayaran di Loket
                            </span>
                            <span class="font-mono font-extrabold text-xs text-wukirsari-primary bg-white px-2.5 py-0.5 rounded border border-amber-200">
                                {{ $booking->booking_code }}
                            </span>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-4 bg-white rounded-2xl border border-amber-200/80 p-4">
                            <img src="{{ $cashQrUrl }}" width="140" height="140" alt="QR Check-in Kasir {{ $booking->booking_code }}" class="w-32 h-32 rounded-xl border border-wukirsari-border bg-white p-1.5 shrink-0 object-contain">
                            <div class="space-y-2 text-xs text-amber-950 leading-relaxed text-center sm:text-left">
                                <strong class="block text-sm text-merapiText-primary">QR Check-in Kasir Loket</strong>
                                <p>
                                    Tunjukkan QR ini atau kode booking <strong>{{ $booking->booking_code }}</strong> kepada petugas kasir di basecamp
                                    @if($booking->lock_expires_at)
                                        paling lambat <strong>{{ $booking->lock_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>
                                    @endif
                                    untuk menyelesaikan pembayaran tunai dan menerbitkan E-Tiket resmi.
                                </p>
                                <p class="text-merapiText-secondary">
                                    <strong>Screenshot QR ini</strong> sebagai cadangan. Salinan kode &amp; link halaman ini juga dikirim ke email Anda (cek folder <strong>Spam/Promosi</strong> bila belum muncul di Inbox).
                                </p>
                            </div>
                        </div>
                    </div>
                    @elseif($canPayCash)
                    <form action="{{ route('booking.confirm_cash', $booking->booking_code) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full py-4 px-6 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white font-bold text-sm flex items-center justify-center gap-2 shadow-lg shadow-wukirsari-primary/25 transition-all active:scale-98">
                            <span>Konfirmasi Bayar Tunai di Loket Basecamp</span>
                        </button>
                    </form>
                    @else
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs leading-relaxed">
                        {{ $cashDisabledReason }}
                    </div>
                    @endif
                </div>

            </div>

            <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-28">

                <!-- KARTU: RINGKASAN TAGIHAN -->
                <div class="bg-white rounded-3xl border border-wukirsari-border p-5 sm:p-6 shadow-xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-wukirsari-border pb-3">
                        <h2 class="text-base font-bold text-merapiText-primary font-display flex items-center gap-2 min-w-0">
                            <svg class="w-5 h-5 text-wukirsari-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span>Ringkasan Tagihan</span>
                        </h2>
                        <div class="self-start sm:self-auto shrink-0">
                            @if($booking->booking_status === 'FULL_PAID')
                                <span class="inline-block text-xs px-2.5 py-0.5 rounded-full font-semibold bg-emerald-100 text-emerald-800 whitespace-nowrap tabular-nums">Lunas (100%)</span>
                            @elseif($booking->booking_status === 'DP_PAID')
                                <span class="inline-block text-xs px-2.5 py-0.5 rounded-full font-semibold bg-wukirsari-sage text-wukirsari-primary whitespace-nowrap">DP Terverifikasi</span>
                            @elseif($booking->booking_status === 'WAITING_CONFIRMATION')
                                <span class="inline-block text-xs px-2.5 py-0.5 rounded-full font-semibold bg-sky-100 text-sky-800 whitespace-nowrap">Menunggu Verifikasi</span>
                            @else
                                <span class="inline-block text-xs px-2.5 py-0.5 rounded-full font-semibold bg-amber-100 text-amber-800 whitespace-nowrap">Menunggu Pembayaran</span>
                            @endif
                        </div>
                    </div>

                    <!-- Informasi Paket Wisata -->
                    <div class="flex items-start gap-3.5 p-3.5 rounded-lg bg-wukirsari-cream/60 border border-wukirsari-border">
                        <img src="{{ asset($booking->package->cover_image) }}" width="64" height="64" alt="{{ $booking->package->name }}"
                             class="w-16 h-16 rounded-lg object-cover shrink-0 border border-wukirsari-border"
                             onerror="this.onerror=null; this.src='/img/short_trip.webp';">
                        <div class="flex-1 min-w-0">
                            <span class="text-xs font-bold uppercase tracking-wider text-wukirsari-primary">Paket Wisata</span>
                            <h3 class="text-sm font-bold text-merapiText-primary truncate font-display mt-0.5">
                                {{ $booking->package->name }}
                            </h3>
                            <div class="text-xs text-merapiText-secondary mt-0.5 tabular-nums">
                                {{ $booking->jeep_quantity }} Jeep • {{ $booking->passenger_count }} Penumpang
                            </div>
                        </div>
                    </div>

                    <!-- Jadwal & Opsi Kedatangan -->
                    <div class="grid grid-cols-2 gap-2.5 text-xs tabular-nums">
                        <div class="p-2.5 rounded-lg bg-wukirsari-cream border border-wukirsari-border">
                            <span class="text-merapiText-muted block text-xs">Tanggal Trip</span>
                            <span class="font-bold text-merapiText-primary">
                                {{ $booking->trip_date->format('d M Y') }}
                            </span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-wukirsari-cream border border-wukirsari-border">
                            <span class="text-merapiText-muted block text-xs">Sesi Waktu</span>
                            <span class="font-bold text-merapiText-primary block break-words">
                                {{ $booking->slot->slot_label }}
                            </span>
                        </div>
                    </div>

                    <!-- Rincian Biaya -->
                    <div class="space-y-2 text-xs pt-2 border-t border-wukirsari-border tabular-nums">
                        <div class="flex justify-between gap-2 text-merapiText-secondary">
                            <span>Sewa Jeep ({{ $booking->jeep_quantity }} unit)</span>
                            <span class="font-semibold text-merapiText-primary whitespace-nowrap">Rp {{ number_format($booking->package_subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($booking->pickup_fee > 0)
                        <div class="flex justify-between gap-2 text-merapiText-secondary">
                            <span>Biaya Layanan Antar-Jemput</span>
                            <span class="font-semibold text-merapiText-primary whitespace-nowrap">Rp {{ number_format($booking->pickup_fee, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between gap-2 text-merapiText-secondary">
                            <span>Tiket Masuk</span>
                            <span class="font-semibold text-emerald-700 whitespace-nowrap">Termasuk paket</span>
                        </div>
                        <div class="pt-2 border-t border-wukirsari-border flex justify-between items-baseline gap-2">
                            <span class="font-bold text-merapiText-primary">Total Biaya Reservasi</span>
                            <span class="text-base font-extrabold text-merapiText-primary font-display tabular-nums whitespace-nowrap">
                                Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Kotak Tagihan Wajib Sekarang -->
                    <div class="p-4 rounded-lg bg-wukirsari-sage/40 border border-wukirsari-border space-y-2 tabular-nums">
                        <div class="flex items-center justify-between gap-2 text-xs text-merapiText-secondary">
                            <span>Skema</span>
                            <span class="font-bold text-xs text-wukirsari-primary whitespace-nowrap">
                                {{ $booking->payment_mode === 'FULL' ? 'Pembayaran Lunas (100%)' : 'Uang Muka (DP 30%)' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs text-merapiText-secondary">
                            <span>Nominal Pembayaran</span>
                            <span class="font-semibold text-merapiText-primary whitespace-nowrap">
                                Rp {{ number_format($booking->paid_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs text-merapiText-secondary" id="summaryAdminFeeRow">
                            <span class="flex items-center gap-1.5">
                                <span>Biaya Layanan</span>
                                <span id="summaryAdminMethodBadge" class="text-xs font-bold px-1.5 py-0.5 rounded-lg bg-sky-100 text-sky-800 whitespace-nowrap">BRI VA</span>
                            </span>
                            <span class="font-semibold text-merapiText-primary whitespace-nowrap" id="summaryAdminFeeVal">
                                Rp {{ number_format($briFee['admin_fee'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="pt-2 border-t border-wukirsari-border flex items-baseline justify-between gap-2">
                            <span class="text-xs font-bold text-merapiText-primary">Total Wajib Dibayar</span>
                            <span class="text-lg font-extrabold text-wukirsari-primary font-display whitespace-nowrap" id="summaryTotalFinalVal">
                                Rp {{ number_format($briFee['total_amount'], 0, ',', '.') }}
                            </span>
                        </div>

                        @if($booking->remaining_amount > 0)
                        <div class="pt-2 border-t border-wukirsari-border flex justify-between items-center gap-2 text-xs text-amber-900">
                            <span>Sisa Pembayaran di Loket</span>
                            <span class="font-bold whitespace-nowrap">
                                Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        @endif
                    </div>
                </div>

            </div>

        </div>

    </div>
</div>

<style>
.option-card:focus-visible { outline: 2px solid #1E3F20; outline-offset: 2px; }
.option-card.sel { border: 2px solid #1E3F20 !important; background-color: #E8EFE9 !important; }
.option-card.sel .po-check { opacity: 1 !important; }
</style>

@php
    $paymentConfig = [
        'bookingCode' => $booking->booking_code,
        'chargeUrl' => route('booking.charge', $booking->booking_code),
        'statusUrl' => route('booking.status', $booking->booking_code),
        'activePaymentUrl' => route('booking.active_payment', $booking->booking_code),
        'successUrl' => route('booking.success', $booking->booking_code),
        'csrfToken' => csrf_token(),
        'basePayAmount' => (int) round($booking->paid_amount),
        'feeRates' => $frontendFeeRates,
        'paymentErrorMessage' => $paymentErrorMsg,
        'initialBriVa' => $initialBriVaPayload,
        'hasBriVa' => (bool) $hasBriVa,
        'isCashActive' => (bool) $isCashActive,
        'briAdminFee' => (int) $briFee['admin_fee'],
    ];
@endphp
<script type="application/json" id="payment-config">@json($paymentConfig)</script>

<script>
    var PAYMENT_CONFIG        = JSON.parse(document.getElementById('payment-config').textContent || '{}');
    var BOOKING_CODE          = PAYMENT_CONFIG.bookingCode;
    var CHARGE_URL            = PAYMENT_CONFIG.chargeUrl;
    var STATUS_URL            = PAYMENT_CONFIG.statusUrl;
    var ACTIVE_PAYMENT_URL    = PAYMENT_CONFIG.activePaymentUrl;
    var SUCCESS_URL           = PAYMENT_CONFIG.successUrl;
    var CSRF_TOKEN            = PAYMENT_CONFIG.csrfToken;
    var BASE_PAY_AMOUNT       = PAYMENT_CONFIG.basePayAmount;
    var FEE_RATES             = PAYMENT_CONFIG.feeRates;
    var PAYMENT_ERROR_MESSAGE = PAYMENT_CONFIG.paymentErrorMessage;
    var BRI_ADMIN_FEE         = PAYMENT_CONFIG.briAdminFee;
    var HAS_BRI_VA            = Boolean(PAYMENT_CONFIG.hasBriVa);
    var IS_CASH_ACTIVE        = Boolean(PAYMENT_CONFIG.isCashActive);

    var _briPollInterval  = null;
    var _briCountdownInterval = null;
    var INITIAL_BRI_VA    = PAYMENT_CONFIG.initialBriVa;
    var _briVaIssued      = HAS_BRI_VA;
    window._briVaRaw      = INITIAL_BRI_VA ? String(INITIAL_BRI_VA.va_number || '') : '';
    window._briGrossRaw   = INITIAL_BRI_VA ? String(INITIAL_BRI_VA.gross_amount || '') : '';

    function formatVaNumber(raw) {
        var clean = String(raw || '').replace(/\s+/g, '');
        return clean.replace(/(.{4})(?=.)/g, '$1 ');
    }

    function togglePaymentStepsAccordion() {
        var body    = document.getElementById('paymentStepsBody');
        var btn     = document.getElementById('btnTogglePaymentSteps');
        var chevron = document.getElementById('chevronPaymentSteps');
        if (!body || !btn) return;
        var isOpen = !body.classList.contains('hidden');
        body.classList.toggle('hidden', isOpen);
        btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        if (chevron) chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
    }

    function copyToClipboard(text, elementId) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                showCopiedFeedback(elementId);
            }).catch(function () {
                fallbackCopy(text, elementId);
            });
        } else {
            fallbackCopy(text, elementId);
        }
    }

    function fallbackCopy(text, elementId) {
        var temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
            showCopiedFeedback(elementId);
        } catch (err) {
            console.error('Fallback copy failed', err);
        }
        document.body.removeChild(temp);
    }

    function showCopiedFeedback(elementId) {
        var el = document.getElementById(elementId);
        if (!el) return;
        var originalText = el.innerText;
        el.innerText = 'Tersalin!';
        setTimeout(function () { el.innerText = originalText; }, 2000);
    }

    function switchTab(method) {
        var tabs = {
            bri:  { btn: document.getElementById('tabBtnBri'),  panel: document.getElementById('panelBri') },
            dana: { btn: document.getElementById('tabBtnDana'), panel: document.getElementById('panelDana') },
            cash: { btn: document.getElementById('tabBtnCash'), panel: document.getElementById('panelCash') },
        };

        // Reset all tab buttons
        Object.values(tabs).forEach(function (t) {
            if (!t.btn) return;
            t.btn.classList.remove('sel');
            t.btn.setAttribute('aria-checked', 'false');
            if (t.panel) t.panel.classList.add('hidden');
        });

        // Activate selected
        if (tabs[method]) {
            var btn   = tabs[method].btn;
            var panel = tabs[method].panel;
            if (btn) {
                btn.classList.add('sel');
                btn.setAttribute('aria-checked', 'true');
            }
            if (panel) panel.classList.remove('hidden');
        }

        // Update right-column steps list
        updateStepsList(method);

        var stepsPanel = document.getElementById('paymentStepsPanel');
        if (stepsPanel) {
            stepsPanel.classList.toggle('hidden', method === 'bri' && _briVaIssued);
        }

        // Update right-column fee calculation breakdown
        updateSummaryFees(method);
    }

    function updateSummaryFees(method) {
        var feeRow   = document.getElementById('summaryAdminFeeRow');
        var feeBadge = document.getElementById('summaryAdminMethodBadge');
        var feeVal   = document.getElementById('summaryAdminFeeVal');
        var totalVal = document.getElementById('summaryTotalFinalVal');

        if (!feeRow || !feeVal || !totalVal) return;

        var base = BASE_PAY_AMOUNT;
        var rates = FEE_RATES || {};
        var methodKey = (method === 'bri' ? 'bri_va' : (method === 'dana' ? 'dana' : 'cash'));
        var conf = rates[methodKey] || { type: 'flat', rate: 0, tax_percent: 0 };

        var rawFee = 0;
        if (conf.type === 'percent') {
            rawFee = (base * conf.rate) / 100;
        } else {
            rawFee = conf.rate;
        }
        var tax = 0;
        if (conf.tax_percent > 0) {
            tax = (rawFee * conf.tax_percent) / 100;
        }
        var fee = Math.round(rawFee + tax);
        var finalTotal = base + fee;

        if (feeRow) feeRow.style.display = fee > 0 ? '' : 'none';

        if (method === 'bri') {
            if (feeBadge) {
                feeBadge.textContent = 'BRI VA';
                feeBadge.className = 'text-xs font-bold px-1.5 py-0.5 rounded-lg bg-sky-100 text-sky-800 whitespace-nowrap';
            }
            feeVal.textContent = 'Rp ' + Number(fee).toLocaleString('id-ID');
            feeVal.className = 'font-semibold text-merapiText-primary whitespace-nowrap';
        } else if (method === 'dana') {
            if (feeBadge) {
                feeBadge.textContent = 'DANA 1,5%';
                feeBadge.className = 'text-xs font-bold px-1.5 py-0.5 rounded-lg bg-sky-100 text-sky-800 whitespace-nowrap';
            }
            feeVal.textContent = 'Rp ' + Number(fee).toLocaleString('id-ID');
            feeVal.className = 'font-semibold text-merapiText-primary whitespace-nowrap';
        } else {
            if (feeBadge) {
                feeBadge.textContent = 'Loket';
                feeBadge.className = 'text-xs font-bold px-1.5 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 whitespace-nowrap';
            }
            feeVal.textContent = 'Bebas Biaya (Rp 0)';
            feeVal.className = 'font-bold text-emerald-700 whitespace-nowrap';
        }

        totalVal.textContent = 'Rp ' + Number(finalTotal).toLocaleString('id-ID');
    }

    function updateStepsList(method) {
        var list = document.getElementById('paymentStepsList');
        if (!list) return;

        var steps = {
            bri: HAS_BRI_VA ? [] : [
                'Klik tombol <strong>Terbitkan Nomor BRI Virtual Account</strong> di bawah.',
                'Catat atau salin <strong>Nomor BRIVA</strong> yang muncul.',
                'Buka BRImo / ATM BRI / Internet Banking, pilih menu <strong>BRIVA</strong>.',
                'Masukkan nomor BRIVA dan bayar tepat nominal yang tertera.',
                'E-Tiket akan aktif otomatis setelah pembayaran dikonfirmasi sistem.',
            ],
            dana: [
                'Metode pembayaran DANA belum tersedia saat ini.',
                'Gunakan BRI Virtual Account atau Bayar Tunai di Loket Kasir.',
            ],
            cash: [
                'Datang ke Basecamp paling lambat <strong>30 menit sebelum jadwal</strong>.',
                'Tunjukkan kode booking <strong>' + BOOKING_CODE + '</strong> ke petugas kasir.',
                'Lakukan pembayaran tunai sesuai nominal tagihan.',
                'Petugas kasir akan memvalidasi dan mengarahkan ke Jeep yang ditugaskan.',
            ],
        };

        var items = steps[method] || steps['bri'];
        list.innerHTML = items.map(function (step, i) {
            return '<li class="flex items-start gap-2.5">'
                + '<span class="w-5 h-5 rounded-full bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">' + (i + 1) + '</span>'
                + '<span>' + step + '</span>'
                + '</li>';
        }).join('');
    }

    function toggleBriAccordion(key) {
        var panel   = document.getElementById('acc-' + key);
        var chevron = document.getElementById('chevron-' + key);
        if (!panel) return;
        var isOpen = !panel.classList.contains('hidden');
        panel.classList.toggle('hidden', isOpen);
        if (chevron) chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
    }

    function chooseOtherPaymentMethod() {
        var group = document.getElementById('paymentMethodGroup');
        if (group) {
            group.scrollIntoView({ behavior: 'smooth', block: 'center' });
            group.focus({ preventScroll: true });
        }
    }

    function setBriExpiredState() {
        var vaEl        = document.getElementById('briVaDisplay');
        var copyVaBtn   = document.getElementById('btnCopyBriVa');
        var copyAmtBtn  = document.getElementById('btnCopyBriAmt');
        var timerEl     = document.getElementById('briCountdownTimer');
        var expiredBox  = document.getElementById('briExpiredBox');
        var instrWrap   = document.getElementById('briInstructionsWrapper');

        if (vaEl) {
            vaEl.classList.remove('text-merapiText-primary');
            vaEl.classList.add('text-slate-500');
        }
        if (copyVaBtn) copyVaBtn.disabled = true;
        if (copyAmtBtn) copyAmtBtn.disabled = true;
        if (timerEl) timerEl.textContent = '00:00';
        if (instrWrap) instrWrap.classList.add('hidden');
        if (expiredBox) {
            if (!expiredBox.innerHTML.trim()) {
                expiredBox.innerHTML = '<div class="flex items-center gap-2.5 text-rose-900">'
                    + '<svg class="w-5 h-5 text-rose-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">'
                    + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'
                    + '</svg>'
                    + '<span class="text-sm font-bold">Waktu pembayaran habis</span>'
                    + '</div>'
                    + '<button type="button" id="btnChooseOtherMethod" onclick="chooseOtherPaymentMethod()" class="w-full sm:w-auto min-h-[44px] sm:min-h-[40px] px-5 py-2.5 rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-xs sm:text-sm font-bold transition-all cursor-pointer shrink-0">Pilih Metode Lain</button>';
            }
            expiredBox.classList.remove('hidden');
        }
    }

    function setBriActiveState() {
        var vaEl        = document.getElementById('briVaDisplay');
        var copyVaBtn   = document.getElementById('btnCopyBriVa');
        var copyAmtBtn  = document.getElementById('btnCopyBriAmt');
        var expiredBox  = document.getElementById('briExpiredBox');
        var instrWrap   = document.getElementById('briInstructionsWrapper');

        if (vaEl) {
            vaEl.classList.add('text-merapiText-primary');
            vaEl.classList.remove('text-slate-500');
        }
        if (copyVaBtn) copyVaBtn.disabled = false;
        if (copyAmtBtn) copyAmtBtn.disabled = false;
        if (expiredBox) expiredBox.classList.add('hidden');
        if (instrWrap) instrWrap.classList.remove('hidden');
    }

    function startBriCountdown(expiresAtStr) {
        if (_briCountdownInterval) clearInterval(_briCountdownInterval);
        var expiresAt = new Date(expiresAtStr);
        var timerEl   = document.getElementById('briCountdownTimer');

        function tick() {
            var now  = new Date();
            var diff = Math.max(0, Math.floor((expiresAt - now) / 1000));
            if (!timerEl) return;
            if (diff === 0) {
                clearInterval(_briCountdownInterval);
                if (_briPollInterval) clearInterval(_briPollInterval);
                setBriExpiredState();
                return;
            }
            var m = Math.floor(diff / 60);
            var s = diff % 60;
            timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }
        tick();
        if (Math.floor((expiresAt - new Date()) / 1000) > 0) {
            _briCountdownInterval = setInterval(tick, 1000);
        }
    }

    function startBriPolling() {
        if (_briPollInterval) clearInterval(_briPollInterval);
        _briPollInterval = setInterval(function () {
            fetch(STATUS_URL, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.is_paid || data.booking_status === 'FULL_PAID' || data.booking_status === 'DP_PAID') {
                        clearInterval(_briPollInterval);
                        clearInterval(_briCountdownInterval);
                        window.location.href = data.redirect_url || SUCCESS_URL;
                    }
                    if (data.is_cancelled) {
                        clearInterval(_briPollInterval);
                        clearInterval(_briCountdownInterval);
                        setBriExpiredState();
                    }
                })
                .catch(function () { /* Abaikan gangguan jaringan sementara saat polling */ });
        }, 3000);
    }

    function renderBriDetails(data) {
        var rawVa       = String(data.va_number || '').replace(/\s+/g, '');
        var grossAmount = data.gross_amount || 0;
        var expiresAt   = data.expires_at  || '';

        _briVaIssued = true;
        window._briVaRaw    = rawVa;
        window._briGrossRaw = String(grossAmount);

        var stepsPanel = document.getElementById('paymentStepsPanel');
        if (stepsPanel) stepsPanel.classList.add('hidden');

        // Populate VA number (4-digit visual grouping) & raw copy attribute
        var vaEl = document.getElementById('briVaDisplay');
        if (vaEl) vaEl.textContent = rawVa ? formatVaNumber(rawVa) : 'Sedang diproses...';
        var copyVaBtn = document.getElementById('btnCopyBriVa');
        if (copyVaBtn) copyVaBtn.setAttribute('data-copy', rawVa);

        // Populate nominal & raw copy attribute
        var grossEl = document.getElementById('briGrossDisplay');
        if (grossEl) {
            grossEl.textContent = 'Rp ' + Number(grossAmount).toLocaleString('id-ID');
        }
        var copyAmtBtn = document.getElementById('btnCopyBriAmt');
        if (copyAmtBtn) copyAmtBtn.setAttribute('data-copy', String(grossAmount));
        var subEl = document.getElementById('briGrossSubnote');
        if (subEl) {
            var adminFee = data.admin_fee || BRI_ADMIN_FEE;
            subEl.textContent = '(Termasuk biaya admin Rp ' + Number(adminFee).toLocaleString('id-ID') + ')';
        }

        // Switch to active box
        var boxGen    = document.getElementById('boxGenerateBri');
        var boxActive = document.getElementById('boxActiveBriVa');
        if (boxGen)    boxGen.classList.add('hidden');
        if (boxActive) boxActive.classList.remove('hidden');

        if (expiresAt && new Date(expiresAt) <= new Date()) {
            setBriExpiredState();
        } else {
            setBriActiveState();
            if (expiresAt) startBriCountdown(expiresAt);
            startBriPolling();
        }
    }

    function showPaymentError(message) {
        var alertBox = document.getElementById('paymentErrorAlert');
        var alertMsg = document.getElementById('paymentErrorMessage');
        if (!alertBox || !alertMsg) {
            var panelBri = document.getElementById('panelBri');
            if (!panelBri) return;
            var alertHtml = '<div id="paymentErrorAlert" class="mb-6 p-4 rounded-2xl border bg-rose-50 border-rose-300 text-rose-900 text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-xs" role="alert">'
                + '<div class="flex items-center gap-3">'
                + '<svg class="w-5 h-5 text-rose-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
                + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>'
                + '</svg>'
                + '<span id="paymentErrorMessage"></span>'
                + '</div>'
                + '</div>';
            panelBri.insertAdjacentHTML('afterbegin', alertHtml);
            alertBox = document.getElementById('paymentErrorAlert');
            alertMsg = document.getElementById('paymentErrorMessage');
        }
        if (alertMsg) alertMsg.textContent = message;
        if (alertBox) alertBox.classList.remove('hidden');
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function hidePaymentError() {
        var alertBox = document.getElementById('paymentErrorAlert');
        var alertMsg = document.getElementById('paymentErrorMessage');
        if (alertMsg) alertMsg.textContent = '';
        if (alertBox) alertBox.classList.add('hidden');
    }

    var _briProcessing = false;
    
    function generateBriVa() {
        if (_briProcessing) return;
        
        var btn  = document.getElementById('btnGenerateBriVa');
        var text = document.getElementById('btnGenerateBriText');
        var origText = 'Terbitkan Nomor BRI Virtual Account';
        
        if (btn) btn.disabled = true;
        if (text) text.textContent = 'Memproses...';
        _briProcessing = true;
        hidePaymentError();

        fetch(CHARGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({ payment_method: 'bri_va' }),
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }); })
        .then(function (res) {
            if (res.ok && res.data.status === 'success') {
                renderBriDetails(res.data.data);
            } else if (res.data.status === 'already_paid') {
                window.location.href = res.data.redirect_url || SUCCESS_URL;
            } else {
                var msg = res.data.message || PAYMENT_ERROR_MESSAGE;
                showPaymentError(msg);
                if (btn) btn.disabled = false;
                if (text) text.textContent = origText;
            }
        })
        .catch(function (err) {
            console.error('generateBriVa error:', err);
            showPaymentError(PAYMENT_ERROR_MESSAGE);
            if (btn) btn.disabled = false;
            if (text) text.textContent = origText;
        })
        .finally(function () {
            _briProcessing = false;
        });
    }

    function loadActiveBriOnLoad() {
        fetch(ACTIVE_PAYMENT_URL, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.status === 'success' && res.data && res.data.payment_method === 'bri_va') {
                    // Auto-switch to BRI tab and render details
                    switchTab('bri');
                    renderBriDetails(res.data);
                }
            })
            .catch(function () { /* silently ignore on load */ });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (IS_CASH_ACTIVE) {
            switchTab('cash');
        } else if (HAS_BRI_VA) {
            if (INITIAL_BRI_VA && INITIAL_BRI_VA.is_expired) {
                setBriExpiredState();
            } else {
                if (INITIAL_BRI_VA && INITIAL_BRI_VA.expires_at) {
                    startBriCountdown(INITIAL_BRI_VA.expires_at);
                }
                startBriPolling();
            }
        }
        if (!(INITIAL_BRI_VA && INITIAL_BRI_VA.is_expired)) {
            loadActiveBriOnLoad();
        }
    });
</script>
@endsection
