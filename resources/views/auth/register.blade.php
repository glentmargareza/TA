@extends('layouts.auth')

@section('title', 'Daftar Akun Wisatawan | Jeep Wukirsari Adventure')
@section('visual_heading', 'Mulai Perjalanan Merapi dari Satu Tempat')
@section('visual_description', 'Buat akun wisatawan untuk menyimpan riwayat trip, menerima kode verifikasi keamanan lewat email, dan mengakses e-tiket kapan saja.')

@section('top_right_link')
    <a href="{{ route('login') }}" class="min-h-[44px] inline-flex items-center text-sm font-semibold text-wukirsari-primary hover:underline">
        Sudah punya akun? Masuk
    </a>
@endsection

@section('content')
<div class="space-y-5">
    <header class="space-y-1.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-wukirsari-primary">Akun Wisatawan Baru</p>
        <h1 class="text-2xl sm:text-[30px] font-extrabold text-merapiText-primary font-display leading-tight">
            Daftar Akun
        </h1>
        <p class="text-sm text-merapiText-secondary leading-relaxed">
            Lengkapi data singkat berikut. Setelah mendaftar, kami kirim kode OTP 6 digit ke email Anda.
        </p>
    </header>

    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm flex items-start gap-2.5" role="alert">
        <x-icon name="warning" class="w-4 h-4 shrink-0 mt-0.5 text-rose-700" />
        <div class="space-y-1">
            <span class="block font-bold">Periksa Kembali Data Anda</span>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <form action="{{ route('register.post') }}" method="POST" class="space-y-3.5">
        @csrf

        <div>
            <label for="registerName" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Nama Lengkap</label>
            <input type="text"
                   id="registerName"
                   name="name"
                   required
                   value="{{ old('name') }}"
                   placeholder="Contoh: Rian Pratama"
                   autocomplete="name"
                   class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
        </div>

        <div>
            <label for="registerEmail" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Alamat Email</label>
            <input type="email"
                   id="registerEmail"
                   name="email"
                   required
                   value="{{ old('email') }}"
                   placeholder="nama@email.com"
                   autocomplete="email"
                   inputmode="email"
                   class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
        </div>

        <div>
            <label for="registerPhone" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Nomor WhatsApp Aktif</label>
            <input type="tel"
                   id="registerPhone"
                   name="phone"
                   required
                   value="{{ old('phone') }}"
                   placeholder="081228677843"
                   inputmode="tel"
                   autocomplete="tel"
                   class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary tabular-nums placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label for="registerPassword" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <input type="password"
                           name="password"
                           id="registerPassword"
                           required
                           placeholder="Min. 6 karakter"
                           autocomplete="new-password"
                           class="w-full min-h-[44px] pl-4 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
                    <button type="button"
                            onclick="togglePasswordVisibility('registerPassword', this)"
                            class="btn-icon rounded-xl absolute inset-y-0 right-0 my-auto mr-0.5 inline-flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer"
                            title="Lihat kata sandi"
                            aria-label="Lihat kata sandi"
                            aria-pressed="false">
                        <span class="icon-eye flex items-center">
                            <x-icon name="eye" class="w-4 h-4 shrink-0" />
                        </span>
                        <span class="icon-eye-slash hidden flex items-center">
                            <x-icon name="eye-slash" class="w-4 h-4 shrink-0 text-wukirsari-primary" />
                        </span>
                    </button>
                </div>
            </div>

            <div>
                <label for="registerPasswordConfirmation" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Ulangi Sandi</label>
                <div class="relative">
                    <input type="password"
                           name="password_confirmation"
                           id="registerPasswordConfirmation"
                           required
                           placeholder="Sama dengan sandi"
                           autocomplete="new-password"
                           class="w-full min-h-[44px] pl-4 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
                    <button type="button"
                            onclick="togglePasswordVisibility('registerPasswordConfirmation', this)"
                            class="btn-icon rounded-xl absolute inset-y-0 right-0 my-auto mr-0.5 inline-flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer"
                            title="Lihat konfirmasi kata sandi"
                            aria-label="Lihat konfirmasi kata sandi"
                            aria-pressed="false">
                        <span class="icon-eye flex items-center">
                            <x-icon name="eye" class="w-4 h-4 shrink-0" />
                        </span>
                        <span class="icon-eye-slash hidden flex items-center">
                            <x-icon name="eye-slash" class="w-4 h-4 shrink-0 text-wukirsari-primary" />
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <div class="pt-1">
            <button type="submit"
                    id="btnSubmitRegister"
                    data-loading-text="Membuat akun..."
                    class="btn-md w-full rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
                <span>Daftar Akun Sekarang</span>
            </button>
        </div>
    </form>

    <div class="pt-4 border-t border-wukirsari-border text-center lg:text-left">
        <p class="text-sm text-merapiText-secondary">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="min-h-[44px] inline-flex items-center font-bold text-wukirsari-primary hover:underline ml-1">
                Masuk di sini
            </a>
        </p>
    </div>
</div>
@endsection
