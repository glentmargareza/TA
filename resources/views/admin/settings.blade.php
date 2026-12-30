<x-admin-layout title="Pengaturan Sistem & Operasional | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Pengaturan Sistem & Operasional" subtitle="Kelola informasi akun, identitas usaha, tampilan website beranda, dan aturan operasional trip." />

    @php
        $hasMidtransKey = !empty(config('services.midtrans.server_key'));
        $hasGoogleKey = !empty(config('services.google.maps_api_key') ?: (config('services.google.maps_server_key') ?: (env('GOOGLE_MAPS_API_KEY') ?: (env('GOOGLE_MAPS_SERVER_KEY') ?: env('GOOGLE_MAPS_BROWSER_KEY')))));

        $errorKeys = $errors->keys();
        $initialTab = 'akun';
        if (!empty($errorKeys)) {
            $firstKey = (string) $errorKeys[0];
            $initialTab = match (true) {
                str_starts_with($firstKey, 'hero_'), str_starts_with($firstKey, 'gallery_') => 'beranda',
                in_array($firstKey, ['basecamp_address', 'cs_phone', 'operational_hours', 'google_maps_url'], true) => 'usaha',
                in_array($firstKey, ['dp_percentage', 'max_pax_per_jeep', 'checkin_lead_minutes', 'cancellation_terms'], true) => 'operasional',
                in_array($firstKey, ['payment_channel', 'qris_info', 'bank_account_info', 'notify_booking_new', 'notify_payment_success', 'notify_cancellation', 'notify_wa'], true) => 'pembayaran',
                str_starts_with($firstKey, 'admin_') => 'admin',
                default => 'akun',
            };
        }
        $mapsUrlVal = (string) old('google_maps_url', $basecamp['google_maps_url'] ?? '');
        $hasValidMapsUrl = $mapsUrlVal !== '' && preg_match('/^https?:\/\//i', $mapsUrlVal);
    @endphp

    <main class="p-3.5 sm:p-6 md:p-8 space-y-4 sm:space-y-6 flex-1 w-full min-w-0">

        @if(session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif

        @if(session('error'))
            <x-alert type="danger" :message="session('error')" />
        @endif

        @if($errors->any())
            <x-alert type="danger" :message="$errors->first()" />
        @endif

        <!-- NAVIGASI TAB UTAMA (SWIPEABLE HORIZONTAL DI MOBILE) -->
        <div class="relative">
            <div role="tablist" aria-label="Kategori pengaturan" data-scroll="tabs" class="bg-white p-1.5 rounded-2xl border border-wukirsari-border shadow-2xs flex items-center gap-1 overflow-x-auto no-scrollbar scroll-smooth pr-6">

                <button type="button" onclick="switchSettingsTab('akun')" id="tab-btn-akun"
                        role="tab" aria-controls="tab-content-akun" aria-selected="true" class="settings-tab-btn min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                    <x-icon name="user" class="w-4 h-4 shrink-0" />
                    <span>Profil & Keamanan</span>
                </button>

                <button type="button" onclick="switchSettingsTab('usaha')" id="tab-btn-usaha"
                        role="tab" aria-controls="tab-content-usaha" aria-selected="false" class="settings-tab-btn min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                    <x-icon name="home" class="w-4 h-4 shrink-0" />
                    <span>Identitas Usaha</span>
                </button>

                <button type="button" onclick="switchSettingsTab('beranda')" id="tab-btn-beranda"
                        role="tab" aria-controls="tab-content-beranda" aria-selected="false" class="settings-tab-btn min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                    <x-icon name="photo" class="w-4 h-4 shrink-0" />
                    <span>Tampilan Beranda</span>
                </button>

                <button type="button" onclick="switchSettingsTab('operasional')" id="tab-btn-operasional"
                        role="tab" aria-controls="tab-content-operasional" aria-selected="false" class="settings-tab-btn min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                    <x-icon name="cog" class="w-4 h-4 shrink-0" />
                    <span>Operasional Trip</span>
                </button>

                <button type="button" onclick="switchSettingsTab('pembayaran')" id="tab-btn-pembayaran"
                        role="tab" aria-controls="tab-content-pembayaran" aria-selected="false" class="settings-tab-btn min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                    <x-icon name="cash" class="w-4 h-4 shrink-0" />
                    <span>Pembayaran & Notifikasi</span>
                </button>

                <button type="button" onclick="switchSettingsTab('admin')" id="tab-btn-admin"
                        role="tab" aria-controls="tab-content-admin" aria-selected="false" class="settings-tab-btn min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                    <x-icon name="users" class="w-4 h-4 shrink-0" />
                    <span>Kelola Akun Admin</span>
                </button>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent rounded-r-2xl md:hidden"></div>
        </div>

        <!-- TAB 1: PROFIL & KEAMANAN -->
        <div id="tab-content-akun" role="tabpanel" aria-labelledby="tab-btn-akun" class="settings-tab-content space-y-4 sm:space-y-6">

            <!-- Card 1: Profil Admin -->
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border flex items-start gap-2.5 bg-wukirsari-cream/50">
                    <x-icon name="user" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Profil Administrator</h2>
                        <p class="text-xs text-merapiText-secondary">Kelola identitas akun dan kontak admin yang bertugas.</p>
                    </div>
                </div>

                <form action="{{ route('admin.settings.profile') }}" method="POST" class="p-4 sm:p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="expected_updated_at" value="{{ $user->updated_at?->toISOString() }}">

                    <div class="w-full space-y-4 sm:space-y-5">
                        <div class="flex items-center gap-3.5 pb-4 border-b border-wukirsari-border">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-wukirsari-primary text-white flex items-center justify-center font-bold text-base sm:text-lg font-display shadow-xs shrink-0" aria-hidden="true">
                                {{ strtoupper(substr($user->name ?? 'A', 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-merapiText-primary text-sm truncate">{{ $user->name ?? 'Admin Loket' }}</h3>
                                <p class="text-xs text-merapiText-secondary truncate">{{ $user->email }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <div>
                                <label for="admin_profile_name" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Lengkap Administrator <span class="text-rose-700">*</span></label>
                                <input id="admin_profile_name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="admin_profile_phone" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nomor Handphone / WhatsApp</label>
                                <input id="admin_profile_phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" value="{{ old('phone', $user->phone ?? '081228677843') }}" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div>
                            <label for="admin_profile_email" class="block text-xs font-bold text-merapiText-primary mb-1.5">Email Akun (Login) <span class="text-rose-700">*</span></label>
                            <input id="admin_profile_email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <p class="text-xs text-merapiText-secondary mt-1">Juga digunakan sebagai ID login admin. Mengubah email membutuhkan verifikasi password saat ini di bawah.</p>
                        </div>

                        <div id="email_password_confirm_wrap" class="hidden">
                            <label for="admin_email_current_password" class="block text-xs font-bold text-merapiText-primary mb-1.5">Password Saat Ini (wajib untuk mengubah email) <span class="text-rose-700">*</span></label>
                            <input id="admin_email_current_password" type="password" name="current_password" autocomplete="current-password" placeholder="Masukkan password saat ini" disabled class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Profil Admin</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Card 2: Keamanan & Ganti Password -->
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50 flex items-start gap-2.5">
                    <x-icon name="shield-check" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Ganti Kata Sandi</h2>
                        <p class="text-xs text-merapiText-secondary">Perbarui kata sandi secara berkala untuk menjaga keamanan akun admin.</p>
                    </div>
                </div>

                <form action="{{ route('admin.settings.profile') }}" method="POST" class="p-4 sm:p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="expected_updated_at" value="{{ $user->updated_at?->toISOString() }}">
                    <input type="hidden" name="name" value="{{ $user->name }}">
                    <input type="hidden" name="email" value="{{ $user->email }}">

                    <div class="w-full space-y-3.5 sm:space-y-4">
                        <div>
                            <label for="admin_current_password" class="block text-xs font-bold text-merapiText-primary mb-1.5">Password Saat Ini <span class="text-rose-700">*</span></label>
                            <div class="relative">
                                <input id="admin_current_password" type="password" name="current_password" required autocomplete="current-password" placeholder="Masukkan password saat ini untuk verifikasi" class="w-full min-h-11 pl-3.5 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <button type="button" onclick="toggleSettingsPassword(this)" aria-label="Tampilkan kata sandi" class="btn-icon absolute right-1 top-1/2 -translate-y-1/2 inline-flex items-center justify-center rounded-lg text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-sage/60 transition-colors cursor-pointer">
                                    <span data-eye-show><x-icon name="eye" class="w-4 h-4" /></span>
                                    <span data-eye-hide class="hidden"><x-icon name="eye-slash" class="w-4 h-4" /></span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <div>
                                <label for="admin_new_password" class="block text-xs font-bold text-merapiText-primary mb-1.5">Password Baru (Min. 6 Karakter) <span class="text-rose-700">*</span></label>
                                <div class="relative">
                                    <input id="admin_new_password" type="password" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Password baru" class="w-full min-h-11 pl-3.5 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    <button type="button" onclick="toggleSettingsPassword(this)" aria-label="Tampilkan kata sandi" class="btn-icon absolute right-1 top-1/2 -translate-y-1/2 inline-flex items-center justify-center rounded-lg text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-sage/60 transition-colors cursor-pointer">
                                        <span data-eye-show><x-icon name="eye" class="w-4 h-4" /></span>
                                        <span data-eye-hide class="hidden"><x-icon name="eye-slash" class="w-4 h-4" /></span>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="admin_new_password_confirmation" class="block text-xs font-bold text-merapiText-primary mb-1.5">Konfirmasi Password Baru <span class="text-rose-700">*</span></label>
                                <div class="relative">
                                    <input id="admin_new_password_confirmation" type="password" name="new_password_confirmation" required minlength="6" autocomplete="new-password" placeholder="Ulangi password baru" class="w-full min-h-11 pl-3.5 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    <button type="button" onclick="toggleSettingsPassword(this)" aria-label="Tampilkan kata sandi" class="btn-icon absolute right-1 top-1/2 -translate-y-1/2 inline-flex items-center justify-center rounded-lg text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-sage/60 transition-colors cursor-pointer">
                                        <span data-eye-show><x-icon name="eye" class="w-4 h-4" /></span>
                                        <span data-eye-hide class="hidden"><x-icon name="eye-slash" class="w-4 h-4" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage active:scale-95 text-wukirsari-primary shadow-2xs transition-colors cursor-pointer">
                                <x-icon name="shield-check" class="w-4 h-4 shrink-0" />
                                <span>Perbarui Kata Sandi</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <!-- TAB 2: IDENTITAS USAHA -->
        <div id="tab-content-usaha" role="tabpanel" aria-labelledby="tab-btn-usaha" class="settings-tab-content space-y-4 sm:space-y-6 hidden">
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50 flex items-start gap-2.5">
                    <x-icon name="home" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Identitas Usaha & Basecamp</h2>
                        <p class="text-xs text-merapiText-secondary">Informasi nama paguyuban, alamat titik kumpul, jam buka, dan kontak WhatsApp resmi.</p>
                    </div>
                </div>

                <form action="{{ route('admin.settings.basecamp') }}" method="POST" class="p-4 sm:p-6">
                    @csrf
                    <input type="hidden" name="expected_settings_updated_at" value="{{ $basecamp['updated_at'] ?? '' }}">
                    <div class="w-full space-y-3.5 sm:space-y-4">

                        <div>
                            <label for="basecamp_name" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Resmi Usaha / Paguyuban <span class="text-rose-700">*</span></label>
                            <input id="basecamp_name" type="text" name="name" value="{{ old('name', $basecamp['name'] ?? 'Paguyuban Jeep Wukirsari Adventure') }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <div>
                                <label for="basecamp_cs_phone" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nomor WhatsApp Resmi (CS & Konfirmasi) <span class="text-rose-700">*</span></label>
                                <input id="basecamp_cs_phone" type="tel" inputmode="tel" autocomplete="tel" name="cs_phone" value="{{ old('cs_phone', $basecamp['cs_phone'] ?? '+62 812-2867-7843') }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="basecamp_operational_hours" class="block text-xs font-bold text-merapiText-primary mb-1.5">Jam Operasional Pelayanan Basecamp <span class="text-rose-700">*</span></label>
                                <input id="basecamp_operational_hours" type="text" name="operational_hours" value="{{ old('operational_hours', $basecamp['operational_hours'] ?? '06:00 - 18:00 WIB') }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div>
                            <label for="basecamp_address" class="block text-xs font-bold text-merapiText-primary mb-1.5">Alamat Lengkap Basecamp Wukirsari <span class="text-rose-700">*</span></label>
                            <textarea id="basecamp_address" name="basecamp_address" rows="3" required class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ old('basecamp_address', $basecamp['basecamp_address'] ?? 'Jl. Bebeng - Cangkringan, Wukirsari, Sleman, Yogyakarta') }}</textarea>
                        </div>

                        <div>
                            <label for="basecamp_google_maps_url" class="block text-xs font-bold text-merapiText-primary mb-1.5">Link Peta Titik Kumpul (Google Maps URL)</label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input id="basecamp_google_maps_url" type="url" name="google_maps_url" value="{{ $mapsUrlVal }}" placeholder="https://maps.app.goo.gl/..." oninput="syncMapsTestLink(this.value)" class="flex-1 min-w-0 min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <a id="btnTestMapsUrl"
                                   href="{{ $hasValidMapsUrl ? $mapsUrlVal : '#' }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   aria-disabled="{{ $hasValidMapsUrl ? 'false' : 'true' }}"
                                   class="btn-md sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors whitespace-nowrap shrink-0 {{ $hasValidMapsUrl ? '' : 'opacity-50 pointer-events-none' }}">
                                    <span>Uji Link Peta</span>
                                    <x-icon name="arrow-right" class="w-4 h-4 shrink-0" />
                                </a>
                            </div>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Identitas Usaha</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <!-- TAB 3: TAMPILAN BERANDA -->
        <div id="tab-content-beranda" role="tabpanel" aria-labelledby="tab-btn-beranda" class="settings-tab-content space-y-4 sm:space-y-6 hidden">

            <!-- Form Banner Beranda (Slide 01 - 05 + Headline/Badge) -->
            <form action="{{ route('admin.settings.basecamp') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50">
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Banner Beranda</h2>
                        <p class="text-xs text-merapiText-secondary">Teks utama, foto latar (Slide 01), dan slide destinasi tambahan (02 &ndash; 05).</p>
                    </div>

                    <div class="p-4 sm:p-6 space-y-6">
                        <!-- Teks Hero & Slide 01 -->
                        <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                            <!-- Live Preview -->
                            <div class="lg:col-span-6 space-y-2.5">
                                <h3 class="text-xs sm:text-sm font-bold text-merapiText-primary">Slide 01 - Background Utama Beranda</h3>
                                <div class="relative w-full h-44 sm:h-64 lg:h-72 rounded-xl overflow-hidden bg-slate-900 border border-wukirsari-border">
                                    <img id="preview_hero_bg"
                                         src="{{ !empty($basecamp['hero_background']) ? (str_starts_with($basecamp['hero_background'], 'http') ? $basecamp['hero_background'] : asset($basecamp['hero_background'])) : asset('img/beranda.webp') }}"
                                         alt="Preview Background Beranda"
                                         width="768" height="288"
                                         class="w-full h-full object-cover object-center brightness-90">

                                    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/40 to-transparent flex flex-col justify-end p-4 sm:p-6 text-white pointer-events-none">
                                        <span id="preview_hero_badge" class="text-xs font-semibold text-emerald-200 mb-1">{{ old('hero_badge', $basecamp['hero_badge'] ?? 'Offroad Lereng Merapi') }}</span>
                                        <h4 id="preview_hero_headline" class="text-sm sm:text-xl font-bold font-display leading-snug max-w-xl line-clamp-2 text-white">
                                            {{ old('hero_headline', $basecamp['hero_headline'] ?? 'Jelajahi Keindahan Alam Merapi Bersama Jeep Wukirsari') }}
                                        </h4>
                                        <span class="text-xs text-white/80 mt-1">Pratinjau tampilan beranda</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Kontrol Teks & Foto Slide 01 -->
                            <div class="lg:col-span-6 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                                    <div>
                                        <label for="input_hero_headline" class="block text-xs font-bold text-merapiText-primary mb-1.5">Headline Beranda / Slogan Utama</label>
                                        <input id="input_hero_headline" type="text" name="hero_headline" value="{{ old('hero_headline', $basecamp['hero_headline'] ?? 'Jelajahi Keindahan Alam Merapi Bersama Jeep Wukirsari') }}" oninput="syncHeroPreviewText()" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>
                                    <div>
                                        <label for="input_hero_badge" class="block text-xs font-bold text-merapiText-primary mb-1.5">Label Badge Atas Headline</label>
                                        <input id="input_hero_badge" type="text" name="hero_badge" value="{{ old('hero_badge', $basecamp['hero_badge'] ?? 'Offroad Lereng Merapi') }}" oninput="syncHeroPreviewText()" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                        <label for="input_hero_bg_file" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage active:scale-95 text-wukirsari-primary cursor-pointer transition-colors shadow-2xs">
                                            <x-icon name="upload" class="w-4 h-4 shrink-0" />
                                            <span>Upload dari Perangkat (HP/PC)</span>
                                        </label>
                                        <input type="file" id="input_hero_bg_file" name="hero_background_file" accept="image/png, image/jpeg, image/jpg, image/webp" class="hidden" onchange="previewHeroBgFile(this)">

                                        <button type="button" id="btn_reset_bg_file" onclick="cancelHeroBgFile()" class="hidden btn-sm px-3.5 text-rose-700 hover:bg-rose-50 border border-rose-300 rounded-xl transition-colors cursor-pointer self-start sm:self-auto">
                                            Batal File
                                        </button>
                                    </div>
                                    <p id="label_hero_bg_filename" class="text-xs text-merapiText-secondary">Format didukung: JPG, PNG, WEBP (Maksimal 5 MB)</p>
                                    <p id="err_hero_bg_file" role="alert" class="hidden text-xs font-semibold text-rose-700"></p>
                                </div>

                                <div class="pt-3 border-t border-wukirsari-border space-y-2.5">
                                    <div>
                                        <label for="input_hero_bg_url" class="block text-xs font-semibold text-merapiText-secondary mb-1">URL gambar online (opsional)</label>
                                        <input type="url" name="hero_background" id="input_hero_bg_url" value="{{ old('hero_background', $basecamp['hero_background'] ?? '') }}" placeholder="https://example.com/hero-merapi.jpg" oninput="previewHeroBgUrl(this.value)" class="w-full min-h-11 px-3 py-2 text-xs sm:text-sm rounded-xl border border-wukirsari-border bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>

                                    @if(!empty($basecamp['hero_background']))
                                    <div>
                                        <label class="min-h-11 lg:min-h-0 inline-flex items-center gap-2.5 text-xs text-merapiText-secondary font-medium cursor-pointer">
                                            <input type="checkbox" name="reset_hero_background" value="1" onchange="toggleResetDefaultBg(this)" class="w-5 h-5 rounded border-wukirsari-border accent-wukirsari-primary focus:ring-wukirsari-primary cursor-pointer shrink-0">
                                            <span>Kembalikan ke foto default saat disimpan</span>
                                        </label>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Slide 02 - 05 -->
                        <div class="pt-5 border-t border-wukirsari-border space-y-3.5">
                            <div>
                                <h3 class="text-xs sm:text-sm font-bold text-merapiText-primary">Slide Foto Destinasi Tambahan (02 &ndash; 05)</h3>
                                <p class="text-xs text-merapiText-secondary">Foto yang berganti otomatis saat slider beranda berjalan.</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                                @php
                                    $slidesConfig = [
                                        1 => ['num' => '02', 'default_loc' => 'Spot Sunrise', 'default_img' => 'img/sunrise_trip.webp'],
                                        2 => ['num' => '03', 'default_loc' => 'Jalur Offroad', 'default_img' => 'img/long_trip.webp'],
                                        3 => ['num' => '04', 'default_loc' => 'Museum Kampung Hilang', 'default_img' => 'img/medium_trip_a.webp'],
                                        4 => ['num' => '05', 'default_loc' => 'Manuver Air', 'default_img' => 'img/manuver_air.webp'],
                                    ];
                                @endphp

                                @foreach($slidesConfig as $idx => $cfg)
                                    @php
                                        $slideVal = $basecamp["hero_slide_{$idx}"] ?? null;
                                        $slideSrc = !empty($slideVal) ? (str_starts_with($slideVal, 'http') ? $slideVal : asset($slideVal)) : asset($cfg['default_img']);
                                    @endphp
                                    <div class="p-3.5 rounded-xl bg-wukirsari-cream/60 border border-wukirsari-border/80 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-2 py-0.5 rounded-lg bg-emerald-800 text-white font-bold text-xs">Slide {{ $cfg['num'] }}</span>
                                            <span class="text-xs font-semibold text-merapiText-secondary truncate">{{ $cfg['default_loc'] }}</span>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <div class="relative w-20 h-16 rounded-lg overflow-hidden shrink-0 bg-wukirsari-sage">
                                                <img id="preview_slide_{{ $idx }}" src="{{ $slideSrc }}" alt="Slide {{ $cfg['num'] }}" width="80" height="64" class="w-full h-full object-cover">
                                            </div>
                                            <div class="flex-1 min-w-0 space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <label for="input_slide_{{ $idx }}_file" class="btn-sm inline-flex items-center justify-center gap-1.5 px-3 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage active:scale-95 text-wukirsari-primary cursor-pointer transition-colors">
                                                        <x-icon name="upload" class="w-3.5 h-3.5 shrink-0" />
                                                        <span>Ganti Foto</span>
                                                    </label>
                                                    <button type="button" id="btn_cancel_slide_{{ $idx }}_file" data-slide-index="{{ $idx }}" onclick="cancelExtraSlideFile(this)" class="hidden btn-sm px-2.5 text-rose-700 hover:bg-rose-50 border border-rose-300 rounded-xl transition-colors cursor-pointer">
                                                        Batal
                                                    </button>
                                                </div>
                                                <input type="file" id="input_slide_{{ $idx }}_file" name="hero_slide_{{ $idx }}_file" accept="image/png, image/jpeg, image/jpg, image/webp" class="hidden" data-slide-index="{{ $idx }}" onchange="previewExtraSlideFile(this)">
                                                <p id="label_slide_{{ $idx }}_name" class="text-xs text-merapiText-secondary truncate">Pilih foto dari perangkat</p>
                                                <p id="err_slide_{{ $idx }}_file" role="alert" class="hidden text-xs font-semibold text-rose-700"></p>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="input_slide_{{ $idx }}_url" class="block text-xs font-semibold text-merapiText-secondary mb-1">URL gambar online (opsional)</label>
                                            <input type="url" name="hero_slide_{{ $idx }}" id="input_slide_{{ $idx }}_url" value="{{ old("hero_slide_{$idx}", $slideVal ?? '') }}" placeholder="https://..." data-slide-index="{{ $idx }}" oninput="previewExtraSlideUrl(this)" class="w-full min-h-10 px-3 py-1.5 rounded-lg border border-wukirsari-border bg-white text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        </div>

                                        @if(!empty($slideVal))
                                        <div class="pt-0.5">
                                            <label class="min-h-11 lg:min-h-0 inline-flex items-center gap-2.5 text-xs text-merapiText-secondary font-medium cursor-pointer">
                                                <input type="checkbox" name="reset_hero_slide_{{ $idx }}" value="1" class="w-5 h-5 rounded border-wukirsari-border accent-wukirsari-primary focus:ring-wukirsari-primary cursor-pointer shrink-0">
                                                <span>Kembalikan ke foto default saat disimpan</span>
                                            </label>
                                        </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-4 border-t border-wukirsari-border flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Perubahan Banner Beranda</span>
                            </button>
                        </div>
                    </div>
                </section>
            </form>

            <!-- Galeri 5 Foto Momen Beranda -->
            <form action="{{ route('admin.settings.basecamp') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50">
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Galeri 5 Foto Momen Petualangan</h2>
                        <p class="text-xs text-merapiText-secondary">Foto dokumentasi wisata yang tampil pada bagian "Jelajahi Momen Indah Bersama Kami".</p>
                    </div>

                    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5">
                        <div class="w-full grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                            <div>
                                <label for="input_gallery_title" class="block text-xs font-bold text-merapiText-primary mb-1.5">Judul Galeri Beranda</label>
                                <input id="input_gallery_title" type="text" name="gallery_title" value="{{ old('gallery_title', $basecamp['gallery_title'] ?? 'Jelajahi Momen Indah Bersama Kami') }}" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="input_gallery_subtitle" class="block text-xs font-bold text-merapiText-primary mb-1.5">Subjudul / Deskripsi Galeri</label>
                                <input id="input_gallery_subtitle" type="text" name="gallery_subtitle" value="{{ old('gallery_subtitle', $basecamp['gallery_subtitle'] ?? 'Kumpulan foto perjalanan seru di berbagai rute wisata.') }}" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div class="flex flex-wrap justify-center gap-4 pt-2">
                            @for($i = 1; $i <= 5; $i++)
                            @php
                                $defaultImg = asset("img/{$i}.webp");
                                $currentImg = !empty($basecamp["gallery_image_{$i}"]) ? (str_starts_with($basecamp["gallery_image_{$i}"], 'http') ? $basecamp["gallery_image_{$i}"] : asset($basecamp["gallery_image_{$i}"])) : $defaultImg;
                                $isCustom = !empty($basecamp["gallery_image_{$i}"]);
                                $captionVal = $basecamp["gallery_caption_{$i}"] ?? "Momen Petualangan {$i}";
                            @endphp
                            <div class="w-full sm:w-[calc((100%-1rem)/2)] lg:w-[calc((100%-2rem)/3)] flex flex-col p-3.5 rounded-xl bg-wukirsari-cream/60 border border-wukirsari-border/80 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-800 text-white font-bold text-xs">Foto 0{{ $i }}</span>
                                    <span class="text-xs font-bold {{ $isCustom ? 'text-amber-700' : 'text-merapiText-muted' }}">
                                        {{ $isCustom ? 'Kustom' : 'Default' }}
                                    </span>
                                </div>

                                <div class="relative w-full h-36 sm:h-32 rounded-lg overflow-hidden bg-wukirsari-sage flex items-center justify-center">
                                    <x-icon name="photo" class="w-8 h-8 text-merapiText-muted" />
                                    <img id="preview_gallery_{{ $i }}" src="{{ $currentImg }}" alt="Galeri {{ $i }}" width="320" height="128" class="absolute inset-0 w-full h-full object-cover" onerror="this.classList.add('hidden')">
                                </div>

                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <label for="input_gallery_{{ $i }}_file" class="btn-sm flex-1 inline-flex items-center justify-center gap-1.5 px-3 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage active:scale-95 text-wukirsari-primary cursor-pointer transition-colors">
                                            <x-icon name="upload" class="w-3.5 h-3.5 shrink-0" />
                                            <span>Upload Foto</span>
                                        </label>
                                        <button type="button" id="btn_cancel_gallery_{{ $i }}_file" data-gallery-index="{{ $i }}" onclick="cancelGalleryFile(this)" class="hidden btn-sm px-2.5 text-rose-700 hover:bg-rose-50 border border-rose-300 rounded-xl transition-colors cursor-pointer shrink-0">
                                            Batal
                                        </button>
                                    </div>
                                    <input type="file" id="input_gallery_{{ $i }}_file" name="gallery_image_{{ $i }}_file" accept="image/png, image/jpeg, image/jpg, image/webp" class="hidden" data-gallery-index="{{ $i }}" onchange="previewGalleryFile(this)">
                                    <p id="label_gallery_{{ $i }}_filename" class="text-xs text-merapiText-secondary truncate text-center">JPG, PNG, WEBP (maks 5 MB)</p>
                                    <p id="err_gallery_{{ $i }}_file" role="alert" class="hidden text-xs font-semibold text-rose-700 text-center"></p>
                                </div>

                                <div>
                                    <label for="input_gallery_caption_{{ $i }}" class="block text-xs font-semibold text-merapiText-secondary mb-1">Keterangan foto</label>
                                    <input id="input_gallery_caption_{{ $i }}" type="text" name="gallery_caption_{{ $i }}" value="{{ old("gallery_caption_{$i}", $captionVal) }}" placeholder="Keterangan foto..." class="w-full min-h-10 px-2.5 py-1.5 rounded-lg border border-wukirsari-border bg-white text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                </div>

                                @if($isCustom)
                                <div class="pt-0.5 mt-auto">
                                    <label class="min-h-11 lg:min-h-0 inline-flex items-center gap-2.5 text-xs text-merapiText-secondary font-medium cursor-pointer">
                                        <input type="checkbox" name="reset_gallery_image_{{ $i }}" value="1" data-gallery-index="{{ $i }}" onchange="toggleResetGallery(this)" class="w-5 h-5 rounded border-wukirsari-border accent-wukirsari-primary focus:ring-wukirsari-primary cursor-pointer shrink-0">
                                        <span>Kembalikan ke foto default saat disimpan</span>
                                    </label>
                                </div>
                                @endif
                            </div>
                            @endfor
                        </div>

                        <div class="pt-4 border-t border-wukirsari-border flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Perubahan Galeri</span>
                            </button>
                        </div>
                    </div>
                </section>
            </form>

            <!-- Gambar Halaman Autentikasi (Login, Daftar & OTP) -->
            @php
                $authImgFallback = !empty($basecamp['hero_background'])
                    ? (preg_match('/^https?:\/\//i', $basecamp['hero_background']) ? $basecamp['hero_background'] : asset(ltrim($basecamp['hero_background'], '/')))
                    : asset('img/beranda.webp');
                $authImgCurrent = !empty($basecamp['auth_background'])
                    ? (preg_match('/^https?:\/\//i', $basecamp['auth_background']) ? $basecamp['auth_background'] : asset(ltrim($basecamp['auth_background'], '/')))
                    : $authImgFallback;
            @endphp
            <form action="{{ route('admin.settings.basecamp') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="expected_settings_updated_at" value="{{ $basecamp['updated_at'] ?? '' }}">

                <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50">
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Gambar Halaman Autentikasi</h2>
                        <p class="text-xs text-merapiText-secondary">Foto latar panel visual pada halaman Masuk, Daftar Akun, dan Verifikasi OTP. Jika kosong, otomatis memakai foto beranda.</p>
                    </div>

                    <div class="p-4 sm:p-6">
                        <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                            <div class="lg:col-span-5 space-y-2.5">
                                <h3 class="text-xs sm:text-sm font-bold text-merapiText-primary">Pratinjau Panel Visual Auth</h3>
                                <div class="relative w-full aspect-[4/3] sm:aspect-[16/10] lg:aspect-[4/5] max-h-80 rounded-xl overflow-hidden bg-[#142B16] border border-wukirsari-border">
                                    <img id="preview_auth_bg"
                                         src="{{ $authImgCurrent }}"
                                         alt="Preview Gambar Halaman Autentikasi"
                                         width="480" height="600"
                                         onerror="this.classList.add('opacity-0')"
                                         class="w-full h-full object-cover object-center transition-opacity">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#142B16]/95 via-[#142B16]/40 to-[#142B16]/55 flex flex-col justify-between p-4 text-white pointer-events-none">
                                        <div class="flex items-center gap-2">
                                            <img src="{{ asset('img/logo.webp') }}" alt="" width="28" height="28" class="w-7 h-7 object-contain">
                                            <span class="text-xs font-bold font-display">Jeep Wukirsari</span>
                                        </div>
                                        <div>
                                            <span class="block text-xs italic font-accent text-emerald-200 mb-0.5">Lereng Merapi, Wukirsari</span>
                                            <span class="block text-sm font-extrabold font-display leading-snug">Kembali ke Akun Wisatawan Anda</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="lg:col-span-7 space-y-4">
                                <div class="space-y-2">
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                        <label for="input_auth_bg_file" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage active:scale-95 text-wukirsari-primary cursor-pointer transition-colors shadow-2xs">
                                            <x-icon name="upload" class="w-4 h-4 shrink-0" />
                                            <span>Upload dari Perangkat (HP/PC)</span>
                                        </label>
                                        <input type="file" id="input_auth_bg_file" name="auth_background_file" accept="image/png, image/jpeg, image/jpg, image/webp, image/avif" class="hidden" onchange="previewAuthBgFile(this)">

                                        <button type="button" id="btn_reset_auth_bg_file" onclick="cancelAuthBgFile()" class="hidden btn-sm px-3.5 text-rose-700 hover:bg-rose-50 border border-rose-300 rounded-xl transition-colors cursor-pointer self-start sm:self-auto">
                                            Batal File
                                        </button>
                                    </div>
                                    <p id="label_auth_bg_filename" class="text-xs text-merapiText-secondary">Format didukung: JPG, PNG, WEBP, AVIF (Maksimal 5 MB). Disarankan rasio potret atau lanskap tajam.</p>
                                    <p id="err_auth_bg_file" role="alert" class="hidden text-xs font-semibold text-rose-700"></p>
                                </div>

                                <div class="pt-3 border-t border-wukirsari-border space-y-2.5">
                                    <div>
                                        <label for="input_auth_bg_url" class="block text-xs font-semibold text-merapiText-secondary mb-1">URL gambar online atau path lokal (opsional)</label>
                                        <input type="text" name="auth_background" id="input_auth_bg_url" value="{{ old('auth_background', $basecamp['auth_background'] ?? '') }}" placeholder="https://example.com/merapi.webp atau img/sunrise_trip.webp" oninput="previewAuthBgUrl(this.value)" class="w-full min-h-11 px-3 py-2 text-xs sm:text-sm rounded-xl border border-wukirsari-border bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>

                                    @if(!empty($basecamp['auth_background']))
                                    <div>
                                        <label class="min-h-11 lg:min-h-0 inline-flex items-center gap-2.5 text-xs text-merapiText-secondary font-medium cursor-pointer">
                                            <input type="checkbox" name="reset_auth_background" value="1" onchange="toggleResetAuthBg(this)" class="w-5 h-5 rounded border-wukirsari-border accent-wukirsari-primary focus:ring-wukirsari-primary cursor-pointer shrink-0">
                                            <span>Kembalikan ke foto default beranda saat disimpan</span>
                                        </label>
                                    </div>
                                    @endif
                                </div>

                                <div class="pt-3 border-t border-wukirsari-border flex justify-end">
                                    <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                        <x-icon name="check" class="w-4 h-4 shrink-0" />
                                        <span>Simpan Gambar Autentikasi</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </form>
        </div>

        <!-- TAB 4: OPERASIONAL TRIP -->
        <div id="tab-content-operasional" role="tabpanel" aria-labelledby="tab-btn-operasional" class="settings-tab-content space-y-4 sm:space-y-6 hidden">
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50 flex items-start gap-2.5">
                    <x-icon name="cog" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Ketentuan Operasional & Kebijakan Trip</h2>
                        <p class="text-xs text-merapiText-secondary">Atur batas muatan penumpang, minimal pembayaran DP, dan kebijakan pembatalan.</p>
                    </div>
                </div>

                <form action="{{ route('admin.settings.basecamp') }}" method="POST" class="p-4 sm:p-6">
                    @csrf
                    <input type="hidden" name="expected_settings_updated_at" value="{{ $basecamp['updated_at'] ?? '' }}">
                    <div class="w-full space-y-4 sm:space-y-5">

                        <div class="p-3.5 sm:p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <x-icon name="shield-check" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                                <div>
                                    <h3 class="font-bold text-merapiText-primary text-xs sm:text-sm">Maksimal Kapasitas Penumpang per Jeep</h3>
                                    <p class="text-xs text-merapiText-secondary mt-0.5">Standar resmi keselamatan off-road lereng Merapi.</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-emerald-800 text-white font-bold text-xs font-display shrink-0 self-start sm:self-auto">
                                4 Penumpang / Jeep
                            </span>
                            <input type="hidden" name="max_pax_per_jeep" value="4">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <div>
                                <label for="basecamp_dp_percentage" class="block text-xs font-bold text-merapiText-primary mb-1.5">Persentase Uang Muka (DP Minimum)</label>
                                <select id="basecamp_dp_percentage" name="dp_percentage" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    <option value="30" {{ ($basecamp['dp_percentage'] ?? 30) == 30 ? 'selected' : '' }}>30% dari Total Tagihan (Standar Paguyuban)</option>
                                    <option value="50" {{ ($basecamp['dp_percentage'] ?? 30) == 50 ? 'selected' : '' }}>50% dari Total Tagihan</option>
                                    <option value="100" {{ ($basecamp['dp_percentage'] ?? 30) == 100 ? 'selected' : '' }}>100% Pembayaran Lunas di Awal</option>
                                </select>
                            </div>
                            <div>
                                <label for="basecamp_checkin_lead" class="block text-xs font-bold text-merapiText-primary mb-1.5">Batas Waktu Lapor / Check-In di Loket</label>
                                <div class="flex items-center gap-2">
                                    <input id="basecamp_checkin_lead" type="number" inputmode="numeric" name="checkin_lead_minutes" min="10" max="120" value="{{ old('checkin_lead_minutes', $basecamp['checkin_lead_minutes'] ?? 30) }}" class="w-24 sm:w-28 min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-bold text-merapiText-primary tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    <span class="text-xs text-merapiText-secondary font-semibold">Menit sebelum jam trip</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="basecamp_cancellation_terms" class="block text-xs font-bold text-merapiText-primary mb-1.5">Ketentuan & Kebijakan Pembatalan / Refund</label>
                            <textarea id="basecamp_cancellation_terms" name="cancellation_terms" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ old('cancellation_terms', $basecamp['cancellation_terms'] ?? 'Pembatalan maksimal H-1 sebelum jam keberangkatan dengan pengembalian dana DP 50% atau perubahan jadwal gratis 1x.') }}</textarea>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Pengaturan Operasional</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <!-- TAB 5: PEMBAYARAN & NOTIFIKASI -->
        <div id="tab-content-pembayaran" role="tabpanel" aria-labelledby="tab-btn-pembayaran" class="settings-tab-content space-y-4 sm:space-y-6 hidden">

            <!-- Card 1: Metode Pembayaran -->
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-wukirsari-cream/50">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="cash" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Metode & Kanal Pembayaran</h2>
                            <p class="text-xs text-merapiText-secondary">Konfigurasi rekening kasir, QRIS loket, dan payment gateway.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold self-start sm:self-auto border {{ $hasMidtransKey ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                        {{ $hasMidtransKey ? 'Midtrans Terkonfigurasi' : 'Midtrans Belum Dikonfigurasi' }}
                    </span>
                </div>

                <form action="{{ route('admin.settings.basecamp') }}" method="POST" class="p-4 sm:p-6">
                    @csrf
                    <input type="hidden" name="expected_settings_updated_at" value="{{ $basecamp['updated_at'] ?? '' }}">
                    <div class="w-full space-y-3.5 sm:space-y-4">

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 sm:gap-4">
                            <div>
                                <label for="basecamp_payment_channel" class="block text-xs font-bold text-merapiText-primary mb-1.5">Kanal Payment Gateway Aktif</label>
                                <input id="basecamp_payment_channel" type="text" name="payment_channel" value="{{ old('payment_channel', $basecamp['payment_channel'] ?? 'Midtrans Payment Gateway (QRIS, VA, E-Wallet)') }}" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>

                            <div>
                                <label for="basecamp_qris_info" class="block text-xs font-bold text-merapiText-primary mb-1.5">Konfigurasi & Informasi QRIS</label>
                                <input id="basecamp_qris_info" type="text" name="qris_info" value="{{ old('qris_info', $basecamp['qris_info'] ?? 'QRIS Dinamis Otomatis via Midtrans / QRIS Statis Loket Pangkalan') }}" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div>
                            <label for="basecamp_bank_info" class="block text-xs font-bold text-merapiText-primary mb-1.5">Informasi Rekening Bank Kasir Loket</label>
                            <input id="basecamp_bank_info" type="text" name="bank_account_info" value="{{ old('bank_account_info', $basecamp['bank_account_info'] ?? '') }}" placeholder="Contoh: Nama Bank, Nomor Rekening, atas nama Paguyuban" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <!-- Status Google Places -->
                        <div class="p-3.5 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 {{ $hasGoogleKey ? 'bg-wukirsari-cream border-wukirsari-border' : 'bg-amber-50/70 border-amber-200' }}">
                            <div class="flex items-start gap-2.5">
                                <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5 {{ $hasGoogleKey ? 'text-emerald-800' : 'text-amber-800' }}" />
                                <div>
                                    <span class="font-bold text-merapiText-primary text-xs block">Google Places & Maps API</span>
                                    <span class="text-merapiText-secondary text-xs">
                                        {{ $hasGoogleKey ? 'Places API (New) & Geocoding terhubung.' : 'Google Places belum aktif, menggunakan fallback gratis Photon & OpenStreetMap.' }}
                                    </span>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 sm:py-1 rounded-full text-xs font-bold self-start sm:self-auto shrink-0 {{ $hasGoogleKey ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900 border border-amber-300' }}">
                                {{ $hasGoogleKey ? 'Aktif' : 'Fallback OSM' }}
                            </span>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Konfigurasi Pembayaran</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Card 2: Pengaturan Notifikasi Sistem -->
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50 flex items-start gap-2.5">
                    <x-icon name="bell" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Pemberitahuan & Notifikasi Sistem</h2>
                        <p class="text-xs text-merapiText-secondary">Atur jenis notifikasi yang ingin dicatat ke linimasa dan dikirimkan ke wisatawan.</p>
                    </div>
                </div>

                @php
                    $notifOptions = [
                        ['name' => 'notify_booking_new', 'icon' => 'plus', 'color' => 'text-emerald-800', 'title' => 'Notifikasi Pesanan Tiket Baru', 'desc' => 'Pemberitahuan otomatis saat wisatawan memesan trip.'],
                        ['name' => 'notify_payment_success', 'icon' => 'cash', 'color' => 'text-sky-800', 'title' => 'Notifikasi Pembayaran Masuk', 'desc' => 'Pemberitahuan saat DP atau pelunasan berhasil diverifikasi.'],
                        ['name' => 'notify_cancellation', 'icon' => 'x-mark', 'color' => 'text-rose-800', 'title' => 'Notifikasi Pembatalan Tiket', 'desc' => 'Pemberitahuan saat booking dibatalkan dan kuota jeep dikembalikan.'],
                        ['name' => 'notify_wa', 'icon' => 'whatsapp', 'color' => 'text-teal-800', 'title' => 'Integrasi WhatsApp Wisatawan', 'desc' => 'Kirim tiket resmi & panduan titik kumpul via WA otomatis.'],
                    ];
                @endphp

                <form action="{{ route('admin.settings.basecamp') }}" method="POST" class="p-4 sm:p-6">
                    @csrf
                    <input type="hidden" name="expected_settings_updated_at" value="{{ $basecamp['updated_at'] ?? '' }}">
                    <input type="hidden" name="is_notification_form" value="1">

                    <div class="w-full space-y-4">
                        <div class="divide-y divide-wukirsari-border border border-wukirsari-border rounded-xl overflow-hidden bg-white">
                            @foreach($notifOptions as $opt)
                            @php $isChecked = (bool) ($basecamp[$opt['name']] ?? true); @endphp
                            <label class="p-3.5 sm:p-4 min-h-11 flex items-center justify-between gap-3 cursor-pointer hover:bg-wukirsari-cream/60 transition-colors">
                                <div class="flex items-start gap-2.5 flex-1 min-w-0">
                                    <x-icon :name="$opt['icon']" class="w-4 h-4 shrink-0 mt-0.5 {{ $opt['color'] }}" />
                                    <div class="min-w-0">
                                        <span class="font-bold text-merapiText-primary text-xs sm:text-sm block">{{ $opt['title'] }}</span>
                                        <span class="text-xs text-merapiText-secondary block mt-0.5">{{ $opt['desc'] }}</span>
                                    </div>
                                </div>
                                <span class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" name="{{ $opt['name'] }}" value="1" {{ $isChecked ? 'checked' : '' }} class="sr-only peer" aria-label="{{ $opt['title'] }}">
                                    <span class="w-11 h-6 bg-slate-300 rounded-full transition-colors peer-checked:bg-wukirsari-primary peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500 peer-focus-visible:ring-offset-2 relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:bg-white after:rounded-full after:shadow-xs after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true"></span>
                                </span>
                            </label>
                            @endforeach
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan Pengaturan Notifikasi</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <!-- TAB 6: KELOLA AKUN ADMIN (MULTI-ADMIN & SOFT-DISABLE) -->
        @php
            $adminAccountsList = $adminAccounts ?? collect();
            $activeAdminCount = $adminAccountsList->filter(fn($a) => (bool) ($a->is_active ?? true))->count();
            $inactiveAdminCount = $adminAccountsList->count() - $activeAdminCount;
            $onlineAdminCount = $adminAccountsList->filter(fn($a) => (bool) ($a->is_active ?? true) && $a->isOnline())->count();
        @endphp
        <div id="tab-content-admin" role="tabpanel" aria-labelledby="tab-btn-admin" class="settings-tab-content space-y-4 sm:space-y-6 hidden">
            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="users" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Daftar Akun Administrator</h2>
                            <p class="text-xs text-merapiText-secondary">Online bila aktif dalam 5 menit terakhir. Nonaktifkan akun untuk mencabut akses tanpa menghapus log.</p>
                        </div>
                    </div>
                    <p class="text-xs font-semibold text-merapiText-secondary tabular-nums shrink-0 sm:text-right">
                        {{ $onlineAdminCount }} online &middot; {{ $activeAdminCount }} aktif &middot; {{ $inactiveAdminCount }} nonaktif
                    </p>
                </div>

                <div class="divide-y divide-wukirsari-border">
                    @forelse(($adminAccounts ?? collect()) as $adm)
                        @php
                            $isSelf = $adm->id === $user->id;
                            $admActive = (bool) ($adm->is_active ?? true);
                            $activeCount = ($adminAccounts ?? collect())->filter(fn($a) => (bool) ($a->is_active ?? true))->count();
                            $isLastActive = $admActive && $activeCount <= 1;
                        @endphp
                        <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl {{ $admActive ? 'bg-wukirsari-primary text-white' : 'bg-wukirsari-sage text-merapiText-secondary' }} flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($adm->name ?? 'A', 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-sm text-merapiText-primary truncate">{{ $adm->name }}</span>
                                        @if($admActive)
                                            @if($adm->isOnline())
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                                    Online
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-semibold bg-wukirsari-sage text-merapiText-secondary border border-wukirsari-border">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                                    Offline
                                                </span>
                                            @endif
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-merapiText-secondary truncate">
                                        {{ $adm->email }}{{ $adm->phone ? ' · '.$adm->phone : '' }}
                                        @if($admActive && ! $adm->isOnline() && $adm->last_seen_at)
                                            · Aktif {{ \App\Models\ActivityLog::relativeTime($adm->last_seen_at) }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="shrink-0">
                                @if($isSelf || $isLastActive)
                                    <span class="inline-flex items-center px-3 py-2 rounded-xl text-xs font-semibold bg-wukirsari-cream text-merapiText-muted border border-wukirsari-border">
                                        {{ $isSelf ? 'Sedang login' : 'Admin aktif terakhir' }}
                                    </span>
                                @else
                                    <form action="{{ route('admin.settings.admins.toggle', $adm->id) }}" method="POST"
                                          data-confirm-title="{{ $admActive ? 'Nonaktifkan Akun Admin' : 'Aktifkan Akun Admin' }}"
                                          data-confirm-message="{{ $admActive ? 'Nonaktifkan akses login untuk '.$adm->name.' ('.$adm->email.')? Riwayat audit log tetap tersimpan.' : 'Aktifkan kembali akses login untuk '.$adm->name.' ('.$adm->email.')?' }}"
                                          data-confirm-type="{{ $admActive ? 'danger' : 'success' }}"
                                          data-confirm-text="{{ $admActive ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        <input type="hidden" name="expected_updated_at" value="{{ $adm->updated_at?->toISOString() }}">
                                        <button type="submit" class="w-full sm:w-auto min-h-11 sm:min-h-[38px] px-4 rounded-xl text-xs font-bold border transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $admActive ? 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100 focus-visible:ring-rose-500' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 focus-visible:ring-emerald-600' }}">
                                            {{ $admActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-merapiText-muted">Belum ada akun admin terdaftar.</div>
                    @endforelse
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50 flex items-start gap-2.5">
                    <x-icon name="plus" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Tambah Akun Admin Baru</h2>
                        <p class="text-xs text-merapiText-secondary">Setiap petugas loket disarankan memakai akun sendiri agar setiap aksi tercatat atas namanya.</p>
                    </div>
                </div>

                <form action="{{ route('admin.settings.admins.store') }}" method="POST" class="p-4 sm:p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div>
                            <label for="new_admin_name" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Lengkap <span class="text-rose-700">*</span></label>
                            <input id="new_admin_name" type="text" name="admin_name" value="{{ old('admin_name') }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="new_admin_phone" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nomor WhatsApp</label>
                            <input id="new_admin_phone" type="tel" name="admin_phone" value="{{ old('admin_phone') }}" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label for="new_admin_email" class="block text-xs font-bold text-merapiText-primary mb-1.5">Email Login Admin <span class="text-rose-700">*</span></label>
                        <input id="new_admin_email" type="email" name="admin_email" value="{{ old('admin_email') }}" required class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div>
                            <label for="new_admin_password" class="block text-xs font-bold text-merapiText-primary mb-1.5">Password (Min. 6 Karakter) <span class="text-rose-700">*</span></label>
                            <input id="new_admin_password" type="password" name="admin_password" required minlength="6" autocomplete="new-password" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="new_admin_password_confirmation" class="block text-xs font-bold text-merapiText-primary mb-1.5">Konfirmasi Password <span class="text-rose-700">*</span></label>
                            <input id="new_admin_password_confirmation" type="password" name="admin_password_confirmation" required minlength="6" autocomplete="new-password" class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover active:scale-95 text-white shadow-xs transition-colors cursor-pointer">
                            <x-icon name="plus" class="w-4 h-4 shrink-0" />
                            <span>Tambah Akun Admin</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

    </main>

    <!-- SCRIPT TAB NAVIGATION & IMAGE PREVIEWS -->
    <script>
        const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
        const ALLOWED_IMAGE_EXT = /\.(jpe?g|png|webp)$/i;
        const objectUrlCache = new Map();

        function setPreviewObjectUrl(key, imgEl, file) {
            if (objectUrlCache.has(key)) {
                URL.revokeObjectURL(objectUrlCache.get(key));
            }
            const nextUrl = URL.createObjectURL(file);
            objectUrlCache.set(key, nextUrl);
            if (imgEl) {
                imgEl.src = nextUrl;
                imgEl.classList.remove('hidden');
            }
        }

        function revokePreviewObjectUrl(key) {
            if (objectUrlCache.has(key)) {
                URL.revokeObjectURL(objectUrlCache.get(key));
                objectUrlCache.delete(key);
            }
        }

        function validateImageFile(file, errEl) {
            let msg = '';
            if (file) {
                if (!ALLOWED_IMAGE_EXT.test(file.name)) {
                    msg = 'Format gambar harus JPG, PNG, atau WEBP.';
                } else if (file.size > MAX_IMAGE_BYTES) {
                    msg = 'Ukuran gambar melebihi batas maksimal 5 MB.';
                }
            }
            if (errEl) {
                errEl.textContent = msg;
                errEl.classList.toggle('hidden', !msg);
            }
            return !msg;
        }

        function toggleSettingsPassword(btn) {
            const input = btn?.parentElement?.querySelector('input');
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.querySelector('[data-eye-show]')?.classList.toggle('hidden', isHidden);
            btn.querySelector('[data-eye-hide]')?.classList.toggle('hidden', !isHidden);
        }

        function syncHeroPreviewText() {
            const hl = document.getElementById('input_hero_headline');
            const bg = document.getElementById('input_hero_badge');
            const pHl = document.getElementById('preview_hero_headline');
            const pBg = document.getElementById('preview_hero_badge');
            if (hl && pHl) pHl.textContent = hl.value.trim() || 'Jelajahi Keindahan Alam Merapi Bersama Jeep Wukirsari';
            if (bg && pBg) pBg.textContent = bg.value.trim() || 'Offroad Lereng Merapi';
        }

        function syncMapsTestLink(val) {
            const btn = document.getElementById('btnTestMapsUrl');
            if (!btn) return;
            const trimmed = (val || '').trim();
            const ok = /^https?:\/\/.+/i.test(trimmed);
            btn.href = ok ? trimmed : '#';
            btn.setAttribute('aria-disabled', ok ? 'false' : 'true');
            btn.classList.toggle('opacity-50', !ok);
            btn.classList.toggle('pointer-events-none', !ok);
        }

        function switchSettingsTab(tabName) {
            document.querySelectorAll('.settings-tab-content').forEach(el => el.classList.add('hidden'));
            const target = document.getElementById('tab-content-' + tabName);
            if (target) target.classList.remove('hidden');

            document.querySelectorAll('.settings-tab-btn').forEach(btn => {
                btn.classList.remove('bg-wukirsari-primary', 'text-white', 'shadow-xs', 'font-bold');
                btn.classList.add('text-merapiText-secondary', 'hover:text-merapiText-primary', 'hover:bg-wukirsari-sage', 'font-semibold');
                btn.setAttribute('aria-selected', 'false');
                btn.setAttribute('tabindex', '-1');
            });

            const activeBtn = document.getElementById('tab-btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('text-merapiText-secondary', 'hover:text-merapiText-primary', 'hover:bg-wukirsari-sage', 'font-semibold');
                activeBtn.classList.add('bg-wukirsari-primary', 'text-white', 'shadow-xs', 'font-bold');
                activeBtn.setAttribute('aria-selected', 'true');
                activeBtn.setAttribute('tabindex', '0');
                if (typeof activeBtn.scrollIntoView === 'function') {
                    activeBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }
            }

            if (window.history.replaceState && window.location.hash !== '#' + tabName) {
                window.history.replaceState(null, null, '#' + tabName);
            }
        }

        const fallbackErrorTab = @json($errors->any() ? $initialTab : null);

        function syncSettingsTabFromHash() {
            const hash = window.location.hash.replace('#', '');
            const validTabs = ['akun', 'usaha', 'beranda', 'operasional', 'pembayaran', 'admin'];
            if (fallbackErrorTab && validTabs.includes(fallbackErrorTab) && !validTabs.includes(hash)) {
                switchSettingsTab(fallbackErrorTab);
                return;
            }
            switchSettingsTab(validTabs.includes(hash) ? hash : (fallbackErrorTab || 'akun'));
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (fallbackErrorTab) {
                switchSettingsTab(fallbackErrorTab);
            } else {
                syncSettingsTabFromHash();
            }

            const emailInput = document.getElementById('admin_profile_email');
            const confirmWrap = document.getElementById('email_password_confirm_wrap');
            const confirmPass = document.getElementById('admin_email_current_password');
            const origEmail = @json((string) $user->email);
            const syncEmailConfirm = () => {
                if (!emailInput || !confirmWrap || !confirmPass) return;
                const changed = emailInput.value.trim().toLowerCase() !== origEmail.trim().toLowerCase();
                confirmWrap.classList.toggle('hidden', !changed);
                confirmPass.disabled = !changed;
                confirmPass.required = changed;
            };
            emailInput?.addEventListener('input', syncEmailConfirm);
            syncEmailConfirm();
        });
        window.addEventListener('hashchange', syncSettingsTabFromHash);

        // Slide 01
        const defaultHeroBgSrc = "{{ !empty($basecamp['hero_background']) ? (str_starts_with($basecamp['hero_background'], 'http') ? $basecamp['hero_background'] : asset($basecamp['hero_background'])) : asset('img/beranda.webp') }}";

        function previewHeroBgFile(input) {
            const file = input.files?.[0];
            const errEl = document.getElementById('err_hero_bg_file');
            if (!file) return;
            if (!validateImageFile(file, errEl)) {
                input.value = '';
                return;
            }
            setPreviewObjectUrl('hero_bg', document.getElementById('preview_hero_bg'), file);
            document.getElementById('btn_reset_bg_file')?.classList.remove('hidden');
            const labelName = document.getElementById('label_hero_bg_filename');
            if (labelName) labelName.textContent = 'File dipilih: ' + file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        }

        function cancelHeroBgFile() {
            const input = document.getElementById('input_hero_bg_file');
            const previewImg = document.getElementById('preview_hero_bg');
            const urlInput = document.getElementById('input_hero_bg_url');
            if (input) input.value = '';
            revokePreviewObjectUrl('hero_bg');
            document.getElementById('btn_reset_bg_file')?.classList.add('hidden');
            document.getElementById('err_hero_bg_file')?.classList.add('hidden');
            const labelName = document.getElementById('label_hero_bg_filename');
            if (labelName) labelName.textContent = 'Format didukung: JPG, PNG, WEBP (Maksimal 5 MB)';
            if (previewImg) previewImg.src = (urlInput && urlInput.value.trim().length > 5) ? urlInput.value.trim() : defaultHeroBgSrc;
        }

        function previewHeroBgUrl(url) {
            const fileInput = document.getElementById('input_hero_bg_file');
            if (fileInput?.files?.length) return;
            const previewImg = document.getElementById('preview_hero_bg');
            if (previewImg) previewImg.src = (url && url.trim().length > 5) ? url.trim() : defaultHeroBgSrc;
        }

        function toggleResetDefaultBg(checkbox) {
            const previewImg = document.getElementById('preview_hero_bg');
            if (previewImg) previewImg.src = checkbox.checked ? "{{ asset('img/beranda.webp') }}" : defaultHeroBgSrc;
        }

        // Slide 02 - 05
        const defaultSlideSrcs = {
            1: "{{ !empty($basecamp['hero_slide_1']) ? (str_starts_with($basecamp['hero_slide_1'], 'http') ? $basecamp['hero_slide_1'] : asset($basecamp['hero_slide_1'])) : asset('img/sunrise_trip.webp') }}",
            2: "{{ !empty($basecamp['hero_slide_2']) ? (str_starts_with($basecamp['hero_slide_2'], 'http') ? $basecamp['hero_slide_2'] : asset($basecamp['hero_slide_2'])) : asset('img/long_trip.webp') }}",
            3: "{{ !empty($basecamp['hero_slide_3']) ? (str_starts_with($basecamp['hero_slide_3'], 'http') ? $basecamp['hero_slide_3'] : asset($basecamp['hero_slide_3'])) : asset('img/medium_trip_a.webp') }}",
            4: "{{ !empty($basecamp['hero_slide_4']) ? (str_starts_with($basecamp['hero_slide_4'], 'http') ? $basecamp['hero_slide_4'] : asset($basecamp['hero_slide_4'])) : asset('img/manuver_air.webp') }}",
        };

        function previewExtraSlideFile(input) {
            const idx = input.getAttribute('data-slide-index');
            const file = input.files?.[0];
            if (!file) return;
            if (!validateImageFile(file, document.getElementById('err_slide_' + idx + '_file'))) {
                input.value = '';
                return;
            }
            setPreviewObjectUrl('slide_' + idx, document.getElementById('preview_slide_' + idx), file);
            document.getElementById('btn_cancel_slide_' + idx + '_file')?.classList.remove('hidden');
            const labelName = document.getElementById('label_slide_' + idx + '_name');
            if (labelName) labelName.textContent = file.name;
        }

        function cancelExtraSlideFile(btn) {
            const idx = btn.getAttribute('data-slide-index');
            const input = document.getElementById('input_slide_' + idx + '_file');
            const urlInput = document.getElementById('input_slide_' + idx + '_url');
            const previewImg = document.getElementById('preview_slide_' + idx);
            if (input) input.value = '';
            revokePreviewObjectUrl('slide_' + idx);
            btn.classList.add('hidden');
            document.getElementById('err_slide_' + idx + '_file')?.classList.add('hidden');
            const labelName = document.getElementById('label_slide_' + idx + '_name');
            if (labelName) labelName.textContent = 'Pilih foto dari perangkat';
            if (previewImg) previewImg.src = (urlInput && urlInput.value.trim().length > 5) ? urlInput.value.trim() : defaultSlideSrcs[idx];
        }

        function previewExtraSlideUrl(input) {
            const idx = input.getAttribute('data-slide-index');
            if (document.getElementById('input_slide_' + idx + '_file')?.files?.length) return;
            const previewImg = document.getElementById('preview_slide_' + idx);
            if (previewImg && input.value.trim().length > 5) previewImg.src = input.value.trim();
        }

        // Galeri 01 - 05
        const defaultGallerySrcs = {
            1: "{{ !empty($basecamp['gallery_image_1']) ? (str_starts_with($basecamp['gallery_image_1'], 'http') ? $basecamp['gallery_image_1'] : asset($basecamp['gallery_image_1'])) : asset('img/1.webp') }}",
            2: "{{ !empty($basecamp['gallery_image_2']) ? (str_starts_with($basecamp['gallery_image_2'], 'http') ? $basecamp['gallery_image_2'] : asset($basecamp['gallery_image_2'])) : asset('img/2.webp') }}",
            3: "{{ !empty($basecamp['gallery_image_3']) ? (str_starts_with($basecamp['gallery_image_3'], 'http') ? $basecamp['gallery_image_3'] : asset($basecamp['gallery_image_3'])) : asset('img/3.webp') }}",
            4: "{{ !empty($basecamp['gallery_image_4']) ? (str_starts_with($basecamp['gallery_image_4'], 'http') ? $basecamp['gallery_image_4'] : asset($basecamp['gallery_image_4'])) : asset('img/4.webp') }}",
            5: "{{ !empty($basecamp['gallery_image_5']) ? (str_starts_with($basecamp['gallery_image_5'], 'http') ? $basecamp['gallery_image_5'] : asset($basecamp['gallery_image_5'])) : asset('img/5.webp') }}",
        };

        function previewGalleryFile(input) {
            const index = input.getAttribute('data-gallery-index');
            const file = input.files?.[0];
            if (!file) return;
            if (!validateImageFile(file, document.getElementById('err_gallery_' + index + '_file'))) {
                input.value = '';
                return;
            }
            setPreviewObjectUrl('gallery_' + index, document.getElementById('preview_gallery_' + index), file);
            document.getElementById('btn_cancel_gallery_' + index + '_file')?.classList.remove('hidden');
            const labelName = document.getElementById('label_gallery_' + index + '_filename');
            if (labelName) labelName.textContent = file.name;
        }

        function cancelGalleryFile(btn) {
            const index = btn.getAttribute('data-gallery-index');
            const input = document.getElementById('input_gallery_' + index + '_file');
            const previewImg = document.getElementById('preview_gallery_' + index);
            if (input) input.value = '';
            revokePreviewObjectUrl('gallery_' + index);
            btn.classList.add('hidden');
            document.getElementById('err_gallery_' + index + '_file')?.classList.add('hidden');
            const labelName = document.getElementById('label_gallery_' + index + '_filename');
            if (labelName) labelName.textContent = 'JPG, PNG, WEBP (maks 5 MB)';
            if (previewImg) {
                previewImg.src = defaultGallerySrcs[index];
                previewImg.classList.remove('hidden');
            }
        }

        function toggleResetGallery(checkbox) {
            const index = checkbox.getAttribute('data-gallery-index');
            const previewImg = document.getElementById('preview_gallery_' + index);
            if (previewImg) {
                previewImg.src = checkbox.checked ? "{{ asset('img') }}/" + index + ".webp" : defaultGallerySrcs[index];
                previewImg.classList.remove('hidden');
            }
        }

        // Gambar Halaman Autentikasi
        const authBgFallbackSrc = "{{ $authImgFallback }}";
        const defaultAuthBgSrc = "{{ $authImgCurrent }}";

        function previewAuthBgFile(input) {
            const file = input.files?.[0];
            if (!file) return;
            if (!validateImageFile(file, document.getElementById('err_auth_bg_file'))) {
                input.value = '';
                return;
            }
            const img = document.getElementById('preview_auth_bg');
            if (img) img.classList.remove('opacity-0');
            setPreviewObjectUrl('auth_bg', img, file);
            document.getElementById('btn_reset_auth_bg_file')?.classList.remove('hidden');
            const labelName = document.getElementById('label_auth_bg_filename');
            if (labelName) labelName.textContent = 'File dipilih: ' + file.name;
        }

        function cancelAuthBgFile() {
            const input = document.getElementById('input_auth_bg_file');
            const urlInput = document.getElementById('input_auth_bg_url');
            const previewImg = document.getElementById('preview_auth_bg');
            if (input) input.value = '';
            revokePreviewObjectUrl('auth_bg');
            document.getElementById('btn_reset_auth_bg_file')?.classList.add('hidden');
            document.getElementById('err_auth_bg_file')?.classList.add('hidden');
            const labelName = document.getElementById('label_auth_bg_filename');
            if (labelName) labelName.textContent = 'Format didukung: JPG, PNG, WEBP, AVIF (Maksimal 5 MB). Disarankan rasio potret atau lanskap tajam.';
            if (previewImg) {
                previewImg.classList.remove('opacity-0');
                previewImg.src = (urlInput && urlInput.value.trim().length > 5) ? urlInput.value.trim() : defaultAuthBgSrc;
            }
        }

        function previewAuthBgUrl(url) {
            if (document.getElementById('input_auth_bg_file')?.files?.length) return;
            const previewImg = document.getElementById('preview_auth_bg');
            if (!previewImg) return;
            previewImg.classList.remove('opacity-0');
            const val = (url || '').trim();
            if (!val) {
                previewImg.src = defaultAuthBgSrc;
            } else if (/^https?:\/\//i.test(val)) {
                previewImg.src = val;
            } else if (val.length > 5) {
                previewImg.src = "{{ url('/') }}/" + val.replace(/^\/+/, '');
            }
        }

        function toggleResetAuthBg(checkbox) {
            const previewImg = document.getElementById('preview_auth_bg');
            if (!previewImg) return;
            previewImg.classList.remove('opacity-0');
            previewImg.src = checkbox.checked ? authBgFallbackSrc : defaultAuthBgSrc;
        }
    </script>
</x-admin-layout>
