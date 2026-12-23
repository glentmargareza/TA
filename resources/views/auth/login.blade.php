@extends('layouts.app')

@section('title', 'Masuk ke Akun | Jeep Wukirsari Adventure')

@section('content')
<div class="py-12 sm:py-16 bg-wukirsari-cream min-h-[calc(100vh-80px)] flex items-center">
    <div class="max-w-md w-full mx-auto px-4 sm:px-6">

        <!-- Card Container -->
        <div class="bg-white rounded-3xl border border-wukirsari-border p-6 sm:p-8 shadow-sm space-y-6">
            
            <!-- Header Brand -->
            <div class="text-center space-y-2">
                <div class="w-12 h-12 rounded-lg bg-wukirsari-sage text-wukirsari-primary flex items-center justify-center mx-auto shadow-xs font-bold font-display text-sm tracking-wider">
                    JW
                </div>
                <h1 class="text-2xl sm:text-[30px] font-extrabold text-merapiText-primary font-display">
                    Masuk ke Akun
                </h1>
                <p class="text-xs text-merapiText-secondary">
                    Masukkan email dan kata sandi Anda untuk melanjutkan
                </p>
            </div>

            @if(session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-xs font-medium" role="alert">
                <span>{{ session('success') }}</span>
            </div>
            @endif

            @if($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs flex flex-col gap-1 h-auto" role="alert">
                <span class="font-bold">Gagal Masuk</span>
                <span>{{ $errors->first() }}</span>
            </div>
            @endif

            <!-- Form Login Tunggal -->
            <form action="{{ route('login.post') }}" method="POST" class="space-y-4" onsubmit="if(this.dataset.submitted==='1'){return false;} this.dataset.submitted='1'; const b=this.querySelector('button[type=submit]'); if(b){b.disabled=true; b.classList.add('opacity-60','cursor-wait');}">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-merapiText-primary mb-1.5">Alamat Email</label>
                    <input type="email" name="email" id="email" required value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" class="w-full px-3.5 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-merapiText-primary mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input type="password" name="password" id="password" required value="" placeholder="Masukkan kata sandi..." autocomplete="current-password" class="w-full pl-3.5 pr-11 py-2.5 rounded-lg border border-wukirsari-border text-xs focus:border-wukirsari-primary">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" class="btn-icon rounded-full justify-center absolute inset-y-0 right-0 my-auto mr-1 flex items-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" title="Lihat / Sembunyikan Kata Sandi" aria-label="Lihat atau sembunyikan kata sandi" aria-pressed="false">
                            <span class="icon-eye flex items-center">
                                <x-icon name="eye" class="w-4 h-4" />
                            </span>
                            <span class="icon-eye-slash hidden flex items-center">
                                <x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" />
                            </span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="min-h-10 sm:min-h-0 inline-flex items-center gap-2.5 cursor-pointer text-merapiText-secondary select-none">
                        <input type="checkbox" name="remember" class="sr-only peer">
                        <span class="w-4 h-4 rounded-lg border border-wukirsari-border bg-white peer-checked:bg-wukirsari-primary peer-checked:border-wukirsari-primary peer-focus-visible:ring-2 peer-focus-visible:ring-wukirsari-primary/30 flex items-center justify-center transition-colors">
                            <svg class="w-3 h-3 text-white opacity-0 peer-checked:opacity-100" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <span>Ingat saya</span>
                    </label>
                    <span class="text-xs text-merapiText-muted">Sistem Wukirsari Merapi</span>
                </div>

                <button type="submit" id="btnSubmitLogin" class="btn-md w-full rounded-full bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-md shadow-wukirsari-primary/20 transition-all flex items-center justify-center cursor-pointer active:scale-95">
                    <span>Masuk Sekarang</span>
                </button>
            </form>

            <!-- Footer Pendaftaran -->
            <div class="text-center pt-2 border-t border-wukirsari-border">
                <p class="text-xs text-merapiText-secondary">
                    Belum punya akun wisatawan? 
                    <a href="{{ route('register') }}" class="font-bold text-wukirsari-primary hover:underline">Daftar sekarang</a>
                </p>
            </div>

        </div>

    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        
        const eyeIcon = btn.querySelector('.icon-eye');
        const eyeSlashIcon = btn.querySelector('.icon-eye-slash');
        if (eyeIcon && eyeSlashIcon) {
            eyeIcon.classList.toggle('hidden', isPass);
            eyeSlashIcon.classList.toggle('hidden', !isPass);
        }
        
        btn.setAttribute('title', isPass ? 'Sembunyikan Kata Sandi' : 'Lihat Kata Sandi');
        btn.setAttribute('aria-pressed', isPass ? 'true' : 'false');
    }
</script>
@endsection
