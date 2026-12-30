@extends('layouts.auth')

@section('title', 'Verifikasi OTP Email | Jeep Wukirsari Adventure')
@section('visual_heading', 'Satu Langkah Terakhir untuk Keamanan Akun')
@section('visual_description', 'Verifikasi email melindungi data reservasi dan e-tiket Anda saat masuk dari perangkat baru.')

@section('top_right_link')
    <a href="{{ route('login') }}" class="min-h-[44px] inline-flex items-center text-sm font-semibold text-merapiText-secondary hover:text-wukirsari-primary hover:underline">
        Gunakan akun lain
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <header class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-wider text-wukirsari-primary">Verifikasi Keamanan</p>
        <h1 class="text-2xl sm:text-[30px] font-extrabold text-merapiText-primary font-display leading-tight">
            Masukkan Kode OTP
        </h1>
        <p class="text-sm text-merapiText-secondary leading-relaxed">
            Kami mengirim 6 digit kode verifikasi ke
            <strong class="inline-block font-bold text-merapiText-primary bg-wukirsari-sage px-2 py-0.5 rounded-lg break-all">{{ $maskedEmail }}</strong>.
            Kode berlaku <span class="tabular-nums font-semibold text-merapiText-primary">5 menit</span>. Jika belum masuk, periksa folder Spam atau Promosi.
        </p>
    </header>

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium flex items-start gap-2.5" role="status">
        <x-icon name="check" class="w-4 h-4 shrink-0 mt-0.5 text-emerald-700" />
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('info'))
    <div class="p-3.5 bg-sky-50 border border-sky-200 text-sky-800 rounded-xl text-sm font-medium flex items-start gap-2.5" role="status">
        <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5 text-sky-700" />
        <span>{{ session('info') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm font-medium flex items-start gap-2.5" role="alert">
        <x-icon name="warning" class="w-4 h-4 shrink-0 mt-0.5 text-rose-700" />
        <span>{{ $errors->first() }}</span>
    </div>
    @endif

    <form id="otpVerifyForm" action="{{ route('otp.verify') }}" method="POST" class="space-y-5">
        @csrf
        <input type="hidden" name="otp" id="otpHidden" value="">

        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="otpDigit0" class="block text-sm font-semibold text-merapiText-primary">Kode Verifikasi (6 Digit)</label>
                <span class="text-xs text-merapiText-muted">Bisa tempel langsung</span>
            </div>

            <div class="grid grid-cols-6 gap-2 sm:gap-2.5" id="otpInputs">
                @for($i = 0; $i < 6; $i++)
                <input type="text"
                       id="otpDigit{{ $i }}"
                       data-otp-index="{{ $i }}"
                       inputmode="numeric"
                       pattern="[0-9]*"
                       maxlength="{{ $i === 0 ? 6 : 1 }}"
                       autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                       aria-label="Digit {{ $i + 1 }} dari 6"
                       {{ $i === 0 ? 'autofocus' : '' }}
                       class="otp-digit w-full h-12 sm:h-14 rounded-xl border border-wukirsari-border bg-white text-center text-xl sm:text-2xl font-extrabold text-wukirsari-primary tabular-nums focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/20 transition-colors">
                @endfor
            </div>

            <p id="otpClientError" class="hidden text-xs font-semibold text-rose-700" role="alert">
                Lengkapi seluruh 6 digit kode OTP sebelum menekan verifikasi.
            </p>
        </div>

        <button type="submit"
                id="btnVerifyOtp"
                data-loading-text="Memverifikasi..."
                class="btn-md w-full rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
            <span>Verifikasi &amp; Masuk</span>
        </button>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-wukirsari-border text-sm">
        <a href="{{ route('login') }}" class="min-h-[44px] inline-flex items-center gap-1.5 text-merapiText-secondary hover:text-wukirsari-primary hover:underline">
            <x-icon name="arrow-left" class="w-4 h-4 -translate-x-px shrink-0" />
            <span>Salah email? Kembali</span>
        </a>

        <form action="{{ route('otp.resend') }}" method="POST">
            @csrf
            @php $cooldownLeft = max(0, (int) ($cooldownSeconds ?? 60)); @endphp
            <button type="submit"
                    id="btnResendOtp"
                    {{ $cooldownLeft > 0 ? 'disabled' : '' }}
                    data-loading-text="Mengirim..."
                    class="min-h-[44px] inline-flex items-center font-bold text-wukirsari-primary hover:underline cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed tabular-nums">
                {{ $cooldownLeft > 0 ? "Kirim Ulang ({$cooldownLeft}d)" : 'Kirim Ulang Kode' }}
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const boxes = Array.from(document.querySelectorAll('.otp-digit'));
    const hidden = document.getElementById('otpHidden');
    const form = document.getElementById('otpVerifyForm');
    const clientErr = document.getElementById('otpClientError');

    const updateFilledStyle = (box) => {
        box.classList.toggle('bg-wukirsari-sage/45', Boolean(box.value));
        box.classList.toggle('bg-white', !box.value);
    };

    const syncHidden = () => {
        const val = boxes.map((b) => b.value).join('');
        if (hidden) hidden.value = val;
        if (clientErr && val.length === 6) {
            clientErr.classList.add('hidden');
        }
    };

    const fillFrom = (raw, startIdx = 0) => {
        const digits = String(raw || '').replace(/\D/g, '').slice(0, 6);
        if (!digits) return;
        for (let i = 0; i < digits.length && (startIdx + i) < boxes.length; i++) {
            boxes[startIdx + i].value = digits[i];
            updateFilledStyle(boxes[startIdx + i]);
        }
        const focusIdx = Math.min(startIdx + digits.length, boxes.length - 1);
        boxes[focusIdx].focus();
        syncHidden();
    };

    boxes.forEach((box, idx) => {
        box.addEventListener('focus', () => {
            box.select();
        });

        box.addEventListener('input', () => {
            const digits = box.value.replace(/\D/g, '');
            if (digits.length > 1) {
                fillFrom(digits, idx === 0 ? 0 : idx);
                return;
            }
            box.value = digits.slice(0, 1);
            updateFilledStyle(box);
            if (box.value && idx < boxes.length - 1) {
                boxes[idx + 1].focus();
            }
            syncHidden();
        });

        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace') {
                if (!box.value && idx > 0) {
                    boxes[idx - 1].value = '';
                    updateFilledStyle(boxes[idx - 1]);
                    boxes[idx - 1].focus();
                    syncHidden();
                } else {
                    setTimeout(() => {
                        updateFilledStyle(box);
                        syncHidden();
                    }, 0);
                }
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                e.preventDefault();
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                e.preventDefault();
                boxes[idx + 1].focus();
            }
        });

        box.addEventListener('paste', (e) => {
            const text = (e.clipboardData || window.clipboardData).getData('text');
            if (!text) return;
            e.preventDefault();
            fillFrom(text, 0);
        });
    });

    if (form) {
        form.addEventListener('submit', (e) => {
            syncHidden();
            if (!hidden || hidden.value.length !== 6) {
                e.preventDefault();
                if (clientErr) clientErr.classList.remove('hidden');
                const firstEmpty = boxes.find((b) => !b.value) || boxes[0];
                firstEmpty.focus();
            }
        });
    }

    const resendBtn = document.getElementById('btnResendOtp');
    if (resendBtn) {
        let left = {{ max(0, (int) ($cooldownSeconds ?? 60)) }};
        if (left <= 0) {
            resendBtn.disabled = false;
            resendBtn.textContent = 'Kirim Ulang Kode';
        } else {
            const timer = setInterval(() => {
                left -= 1;
                if (left <= 0) {
                    clearInterval(timer);
                    resendBtn.disabled = false;
                    resendBtn.textContent = 'Kirim Ulang Kode';
                } else {
                    resendBtn.textContent = `Kirim Ulang (${left}d)`;
                }
            }, 1000);
        }
    }
})();
</script>
@endpush
