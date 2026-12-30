@extends('layouts.auth')

@section('title', 'Masuk ke Akun | Jeep Wukirsari Adventure')
@section('visual_heading', 'Lanjutkan Rencana Trip Merapi Anda')
@section('visual_description', 'Akses riwayat reservasi, status pembayaran, dan QR e-tiket yang siap dipindai di loket Basecamp Wukirsari.')

@section('top_right_link')
    <a href="{{ route('register') }}" class="min-h-[44px] inline-flex items-center text-sm font-semibold text-wukirsari-primary hover:underline">
        Belum punya akun? Daftar
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <header class="space-y-1.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-wukirsari-primary">Portal Akun</p>
        <h1 class="text-2xl sm:text-[30px] font-extrabold text-merapiText-primary font-display leading-tight">
            Masuk ke Akun
        </h1>
        <p class="text-sm text-merapiText-secondary leading-relaxed">
            Gunakan email dan kata sandi Anda untuk melihat pesanan atau melanjutkan reservasi.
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

    @if(session('error'))
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm font-medium flex items-start gap-2.5" role="alert">
        <x-icon name="warning" class="w-4 h-4 shrink-0 mt-0.5 text-rose-700" />
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm flex items-start gap-2.5" role="alert">
        <x-icon name="warning" class="w-4 h-4 shrink-0 mt-0.5 text-rose-700" />
        <div class="space-y-0.5">
            <span class="block font-bold">Gagal Masuk</span>
            <span class="block">{{ $errors->first() }}</span>
        </div>
    </div>
    @endif

    <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Alamat Email</label>
            <input type="email"
                   name="email"
                   id="email"
                   required
                   value="{{ old('email') }}"
                   placeholder="nama@email.com"
                   autocomplete="email"
                   inputmode="email"
                   class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-merapiText-primary mb-1.5">Kata Sandi</label>
            <div class="relative">
                <input type="password"
                       name="password"
                       id="password"
                       required
                       value=""
                       placeholder="Masukkan kata sandi"
                       autocomplete="current-password"
                       class="w-full min-h-[44px] pl-4 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary placeholder:text-merapiText-muted focus:border-wukirsari-primary focus:ring-2 focus:ring-wukirsari-primary/15 transition-colors">
                <button type="button"
                        onclick="togglePasswordVisibility('password', this)"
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

        <div class="flex items-center justify-between gap-3">
            <label for="remember" class="min-h-[44px] inline-flex items-center gap-2.5 cursor-pointer text-sm text-merapiText-secondary select-none">
                <input type="checkbox"
                       id="remember"
                       name="remember"
                       {{ old('remember') ? 'checked' : '' }}
                       class="w-4 h-4 rounded accent-wukirsari-primary border-merapiText-muted cursor-pointer">
                <span>Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit"
                id="btnSubmitLogin"
                data-loading-text="Memeriksa akun..."
                class="btn-md w-full rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
            <span>Masuk Sekarang</span>
        </button>
    </form>

    <div class="pt-5 border-t border-wukirsari-border text-center lg:text-left">
        <p class="text-sm text-merapiText-secondary">
            Belum punya akun wisatawan?
            <a href="{{ route('register') }}" class="min-h-[44px] inline-flex items-center font-bold text-wukirsari-primary hover:underline ml-1">
                Daftar sekarang
            </a>
        </p>
    </div>
</div>
@endsection
