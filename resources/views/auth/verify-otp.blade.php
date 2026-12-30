@extends('layouts.app')

@section('title', 'Verifikasi OTP Email | Jeep Wukirsari Adventure')

@section('content')
<div class="py-12 sm:py-16 bg-wukirsari-cream min-h-[calc(100dvh-64px)] sm:min-h-[calc(100dvh-80px)] flex items-center">
    <div class="max-w-md w-full mx-auto px-4 sm:px-6">
        <div class="bg-white rounded-3xl border border-wukirsari-border p-4 sm:p-8 shadow-sm space-y-6">
            <div class="text-center space-y-2">
                <img src="{{ asset('img/logo.webp') }}" alt="Logo Jeep Wukirsari" width="64" height="50" class="w-16 h-16 mx-auto object-contain">
                <h1 class="text-2xl sm:text-[28px] font-extrabold text-merapiText-primary font-display">
                    Verifikasi Kode OTP
                </h1>
                <p class="text-xs text-merapiText-secondary leading-relaxed">
                    Masukkan 6 digit kode verifikasi yang kami kirim ke <strong class="text-merapiText-primary">{{ $maskedEmail }}</strong>. Kode berlaku 5 menit. Jika tidak ada di Inbox, periksa folder <strong>Spam</strong> atau <strong>Promosi</strong>.
                </p>
            </div>

            @if(session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-xs font-medium" role="status">
                {{ session('success') }}
            </div>
            @endif

            @if(session('info'))
            <div class="p-3.5 bg-sky-50 border border-sky-200 text-sky-800 rounded-lg text-xs font-medium" role="status">
                {{ session('info') }}
            </div>
            @endif

            @if($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs font-medium" role="alert">
                {{ $errors->first() }}
            </div>
            @endif

            <form id="otpVerifyForm" action="{{ route('otp.verify') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="otp" id="otpHidden" value="">

                <div>
                    <label for="otpDigit0" class="block text-xs font-semibold text-merapiText-primary mb-2 text-center">Kode OTP (6 Digit)</label>
                    <div class="grid grid-cols-6 gap-1.5 sm:gap-2.5" id="otpInputs">
                        @for($i = 0; $i < 6; $i++)
                        <input type="text"
                               id="otpDigit{{ $i }}"
                               data-otp-index="{{ $i }}"
                               inputmode="numeric"
                               pattern="[0-9]*"
                               maxlength="{{ $i === 0 ? 6 : 1 }}"
                               autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                               aria-label="Digit {{ $i + 1 }}"
                               {{ $i === 0 ? 'autofocus' : '' }}
                               class="otp-digit w-full h-12 sm:h-14 rounded-xl border border-wukirsari-border bg-wukirsari-cream/40 text-center text-xl sm:text-2xl font-extrabold text-wukirsari-primary tabular-nums focus:border-wukirsari-primary focus:bg-white focus:ring-2 focus:ring-wukirsari-primary/20 transition-all">
                        @endfor
                    </div>
                </div>

                <button type="submit" id="btnVerifyOtp" class="btn-md w-full rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-md shadow-wukirsari-primary/20 transition-all flex items-center justify-center cursor-pointer active:scale-95">
                    <span>Verifikasi &amp; Masuk</span>
                </button>
            </form>

            <div class="flex items-center justify-between pt-3 border-t border-wukirsari-border text-xs">
                <a href="{{ route('login') }}" class="min-h-[44px] sm:min-h-0 inline-flex items-center text-merapiText-secondary hover:underline">Kembali ke Login</a>
                <form action="{{ route('otp.resend') }}" method="POST">
                    @csrf
                    @php $cooldownLeft = max(0, (int) ($cooldownSeconds ?? 60)); @endphp
                    <button type="submit" id="btnResendOtp" {{ $cooldownLeft > 0 ? 'disabled' : '' }} class="min-h-[44px] sm:min-h-0 inline-flex items-center font-bold text-wukirsari-primary hover:underline cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed tabular-nums">
                        {{ $cooldownLeft > 0 ? "Kirim Ulang ({$cooldownLeft}d)" : 'Kirim Ulang Kode' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const boxes = Array.from(document.querySelectorAll('.otp-digit'));
    const hidden = document.getElementById('otpHidden');
    const form = document.getElementById('otpVerifyForm');
    const btnSubmit = document.getElementById('btnVerifyOtp');

    const syncHidden = () => {
        if (hidden) hidden.value = boxes.map(b => b.value).join('');
    };

    const fillFrom = (raw, startIdx = 0) => {
        const digits = String(raw || '').replace(/\D/g, '').slice(0, 6);
        if (!digits) return;
        for (let i = 0; i < digits.length && (startIdx + i) < boxes.length; i++) {
            boxes[startIdx + i].value = digits[i];
        }
        const focusIdx = Math.min(startIdx + digits.length, boxes.length - 1);
        boxes[focusIdx].focus();
        syncHidden();
    };

    boxes.forEach((box, idx) => {
        box.addEventListener('input', () => {
            const digits = box.value.replace(/\D/g, '');
            if (digits.length > 1) {
                fillFrom(digits, idx === 0 ? 0 : idx);
                return;
            }
            box.value = digits.slice(0, 1);
            if (box.value && idx < boxes.length - 1) {
                boxes[idx + 1].focus();
            }
            syncHidden();
        });

        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && idx > 0) {
                boxes[idx - 1].value = '';
                boxes[idx - 1].focus();
                syncHidden();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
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
                const firstEmpty = boxes.find(b => !b.value) || boxes[0];
                firstEmpty.focus();
                return;
            }
            if (form.dataset.submitted === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitted = '1';
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-60', 'cursor-wait');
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
@endsection
