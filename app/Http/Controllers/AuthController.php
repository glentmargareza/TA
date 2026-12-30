<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir login tunggal (Universal untuk Wisatawan & Admin)
     */
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return $this->redirectAuthenticatedUser($request, $user);
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi login
     */
    public function login(Request $request, EmailOtpService $otpService)
    {
        if (Auth::check()) {
            /** @var User $authUser */
            $authUser = Auth::user();

            return $this->redirectAuthenticatedUser($request, $authUser);
        }

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $normalizedEmail = Str::lower(trim((string) $credentials['email']));
        $remember = $request->filled('remember');

        // Kunci pembatas berdasarkan email+IP dan email saja (tahan rotasi IP)
        $emailKey = 'login_email:'.$normalizedEmail;
        $key = $normalizedEmail.'|'.$request->ip();

        // Maksimal 5 percobaan per IP dalam 60 detik, atau 15 per email dalam 5 menit
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($emailKey, 15)) {
            $wait = max(RateLimiter::availableIn($key), RateLimiter::availableIn($emailKey));

            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan login. Silakan coba lagi setelah '
                    .$wait.' detik.',
            ])->onlyInput('email');
        }

        // Ambil pending booking sebelum session diregenerasi
        $pendingBookingCode = $request->session()->get('pending_booking_code');

        if (Auth::validate(['email' => $normalizedEmail, 'password' => $credentials['password']])) {
            // Hapus hitungan percobaan jika kredensial valid
            RateLimiter::clear($key);
            RateLimiter::clear($emailKey);

            /** @var User $user */
            $user = User::where('email', $normalizedEmail)->firstOrFail();

            if ($user->role === 'admin' && $user->is_active === false) {
                return back()->withErrors([
                    'email' => 'Akun admin Anda sedang dinonaktifkan. Silakan hubungi admin utama.',
                ])->onlyInput('email');
            }

            $demoEmail = strtolower(trim((string) config('services.midtrans.demo_email', '')));
            $isMidtransDemoAccount = $demoEmail !== ''
                && $user->role === 'user'
                && $user->email_verified_at !== null
                && hash_equals($demoEmail, strtolower(trim((string) $user->email)));

            // Jika email sudah terverifikasi DAN perangkat tepercaya (atau akun demo review Midtrans), langsung masuk
            if ($user->email_verified_at !== null && ($otpService->isTrustedDevice($request, $user) || $isMidtransDemoAccount)) {
                Auth::login($user, $remember);
                $this->clearOtpSession($request);
                $request->session()->regenerate();

                $trustedCookie = $otpService->makeTrustedCookie($user, $request);

                if ($user->isAdmin()) {
                    return redirect()->intended(route('admin.dashboard'))
                        ->withCookie($trustedCookie)
                        ->with('success', "Selamat datang di Panel Admin Loket, {$user->name}!");
                }

                $this->claimGuestBookingFromSession($user, $pendingBookingCode);

                return redirect()->intended(route('home'))
                    ->withCookie($trustedCookie)
                    ->with('success', "Halo {$user->name}, berhasil masuk ke akun Anda!");
            }

            // Perangkat baru atau email belum terverifikasi -> minta OTP email tanpa menimpa OTP aktif di sesi yang sama
            $alreadyPendingSameUser = (int) $request->session()->get('otp_pending_user_id') === (int) $user->id
                && $otpService->hasActiveOtp($user);

            $request->session()->put([
                'otp_pending_user_id' => $user->id,
                'otp_remember' => $remember,
                'otp_pending_booking_code' => $pendingBookingCode,
            ]);

            if ($alreadyPendingSameUser) {
                return redirect()->route('otp.show')
                    ->with('info', 'Kode OTP yang sebelumnya dikirim masih berlaku (5 menit). Silakan periksa email Anda.');
            }

            $sent = $otpService->send($user);
            if ($sent) {
                $infoMessage = $user->email_verified_at === null
                    ? 'Akun Anda belum terverifikasi. Kami mengirim kode OTP 6 digit ke email Anda.'
                    : 'Kami mengirim kode OTP 6 digit ke email Anda untuk verifikasi perangkat baru.';
            } else {
                $wait = max(1, $otpService->cooldownRemaining($user));
                $infoMessage = $otpService->hasActiveOtp($user)
                    ? 'Kode OTP baru saja dikirim ke email Anda. Silakan masukkan kode tersebut atau tunggu '.$wait.' detik untuk kirim ulang.'
                    : 'Permintaan OTP sedang dalam masa jeda. Silakan tunggu '.$wait.' detik sebelum mengirim ulang kode.';
            }

            return redirect()->route('otp.show')
                ->with('info', $infoMessage);
        }

        // Catat percobaan login yang gagal
        RateLimiter::hit($key, 60);
        RateLimiter::hit($emailKey, 300);

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    /**
     * Tampilkan formulir pendaftaran akun wisatawan baru
     */
    public function showRegister(Request $request)
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return $this->redirectAuthenticatedUser($request, $user);
        }

        return view('auth.register');
    }

    /**
     * Proses pendaftaran akun wisatawan
     */
    public function register(Request $request, EmailOtpService $otpService)
    {
        if (Auth::check()) {
            /** @var User $authUser */
            $authUser = Auth::user();

            return $this->redirectAuthenticatedUser($request, $authUser);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6|confirmed',
        ]);

        // Simpan kode booking guest dari session sebelum registrasi
        $pendingBookingCode = $request->session()->get('pending_booking_code');

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower(trim($validated['email'])),
            'phone' => $validated['phone'],
            'role' => 'user',
            'password' => Hash::make($validated['password']),
        ]);

        $request->session()->put([
            'otp_pending_user_id' => $user->id,
            'otp_remember' => false,
            'otp_pending_booking_code' => $pendingBookingCode,
        ]);
        $sent = $otpService->send($user);

        return redirect()->route('otp.show')
            ->with('info', $sent
                ? 'Pendaftaran hampir selesai! Masukkan kode OTP 6 digit yang kami kirim ke email Anda.'
                : 'Pendaftaran hampir selesai! Gunakan kode OTP yang baru saja dikirim ke email Anda.');
    }

    /**
     * Tampilkan halaman verifikasi OTP email (register / login perangkat baru)
     */
    public function showVerifyOtp(Request $request, EmailOtpService $otpService)
    {
        if (Auth::check()) {
            /** @var User $authUser */
            $authUser = Auth::user();

            return $this->redirectAuthenticatedUser($request, $authUser);
        }

        $userId = $request->session()->get('otp_pending_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            $this->clearOtpSession($request);

            return redirect()->route('login')
                ->with('info', 'Sesi verifikasi OTP tidak ditemukan. Silakan masuk kembali.');
        }

        if ($user->role === 'admin' && $user->is_active === false) {
            $this->clearOtpSession($request);

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun admin Anda sedang dinonaktifkan. Silakan hubungi admin utama.']);
        }

        return view('auth.verify-otp', [
            'maskedEmail' => $otpService->maskEmail((string) $user->email),
            'cooldownSeconds' => $otpService->cooldownRemaining($user),
        ]);
    }

    /**
     * Verifikasi kode OTP email dan aktifkan sesi login + cookie perangkat tepercaya
     */
    public function verifyOtp(Request $request, EmailOtpService $otpService)
    {
        if (Auth::check()) {
            /** @var User $authUser */
            $authUser = Auth::user();

            return $this->redirectAuthenticatedUser($request, $authUser);
        }

        $validated = $request->validate([
            'otp' => 'required|digits:6',
        ], [
            'otp.required' => 'Kode OTP 6 digit wajib diisi.',
            'otp.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $userId = $request->session()->get('otp_pending_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            $this->clearOtpSession($request);

            return redirect()->route('login')
                ->with('error', 'Sesi verifikasi OTP sudah berakhir. Silakan masuk kembali.');
        }

        if ($user->role === 'admin' && $user->is_active === false) {
            $this->clearOtpSession($request);

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun admin Anda sedang dinonaktifkan. Silakan hubungi admin utama.']);
        }

        if (! $otpService->verify($user, $validated['otp'])) {
            return back()->withErrors([
                'otp' => 'Kode OTP salah atau sudah kedaluwarsa. Periksa email Anda atau kirim ulang kode baru.',
            ]);
        }

        $remember = (bool) $request->session()->get('otp_remember', false);
        $pendingBookingCode = $request->session()->get('otp_pending_booking_code');

        Auth::login($user, $remember);
        $this->clearOtpSession($request);
        $request->session()->regenerate();

        $trustedCookie = $otpService->makeTrustedCookie($user, $request);

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'))
                ->withCookie($trustedCookie)
                ->with('success', "Selamat datang di Panel Admin Loket, {$user->name}!");
        }

        $this->claimGuestBookingFromSession($user, $pendingBookingCode);

        return redirect()->intended(route('home'))
            ->withCookie($trustedCookie)
            ->with('success', "Verifikasi berhasil! Selamat datang, {$user->name}.");
    }

    /**
     * Kirim ulang kode OTP email (tunduk cooldown 60 detik)
     */
    public function resendOtp(Request $request, EmailOtpService $otpService)
    {
        if (Auth::check()) {
            /** @var User $authUser */
            $authUser = Auth::user();

            return $this->redirectAuthenticatedUser($request, $authUser);
        }

        $userId = $request->session()->get('otp_pending_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            $this->clearOtpSession($request);

            return redirect()->route('login')
                ->with('error', 'Sesi verifikasi OTP sudah berakhir. Silakan masuk kembali.');
        }

        if ($user->role === 'admin' && $user->is_active === false) {
            $this->clearOtpSession($request);

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun admin Anda sedang dinonaktifkan. Silakan hubungi admin utama.']);
        }

        if (! $otpService->send($user)) {
            $wait = max(1, $otpService->cooldownRemaining($user));

            return back()->withErrors([
                'otp' => "Tunggu {$wait} detik sebelum meminta kode OTP baru.",
            ]);
        }

        return back()->with('success', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    private function clearOtpSession(Request $request): void
    {
        $request->session()->forget([
            'otp_pending_user_id',
            'otp_remember',
            'otp_pending_booking_code',
        ]);
    }

    private function redirectAuthenticatedUser(Request $request, User $user)
    {
        $this->clearOtpSession($request);

        if ($user->role === 'admin' && $user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun admin Anda sedang dinonaktifkan. Silakan hubungi admin utama.',
            ]);
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    }

    /**
     * Halaman profil akun
     */
    public function profile()
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Siapkan varian format nomor telepon untuk pencarian yang toleran terhadap format (+62 / 0 / 62)
        $phoneVariants = [];
        if (! empty($user->phone)) {
            $rawPhone = trim($user->phone);
            $cleanDigits = preg_replace('/[^0-9]/', '', $rawPhone);
            $phoneVariants[] = $rawPhone;
            if ($cleanDigits) {
                $phoneVariants[] = $cleanDigits;
                if (str_starts_with($cleanDigits, '0')) {
                    $phoneVariants[] = '62'.substr($cleanDigits, 1);
                    $phoneVariants[] = '+62'.substr($cleanDigits, 1);
                } elseif (str_starts_with($cleanDigits, '62')) {
                    $phoneVariants[] = '0'.substr($cleanDigits, 2);
                    $phoneVariants[] = '+'.$cleanDigits;
                }
            }
        }

        // Ambil riwayat pemesanan yang cocok dengan email atau varian nomor hp user
        $myBookings = Booking::with(['package', 'slot'])
            ->where(function ($q) use ($user, $phoneVariants) {
                $q->where('customer_email', $user->email);
                if (! empty($phoneVariants)) {
                    $q->orWhereIn('customer_phone', array_unique($phoneVariants));
                }
            })
            ->orderBy('id', 'desc')
            ->get();

        $myReviews = Review::with('package')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $reviewedPackageIds = $myReviews->pluck('package_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        return view('auth.profile', compact('user', 'myBookings', 'myReviews', 'reviewedPackageIds'));
    }

    /**
     * Update profil akun
     */
    public function updateProfile(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email,'.$user->id,
            'phone' => 'required|string|max:20',
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $emailChanged = strtolower(trim($validated['email'])) !== strtolower(trim((string) $user->email));
        if ($emailChanged && (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password))) {
            return redirect()->route('profile')->withErrors([
                'current_password' => 'Masukkan kata sandi saat ini untuk mengubah alamat email.',
            ]);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $passwordChanged = false;
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $passwordChanged = true;
        }

        $user->save();

        if ($passwordChanged) {
            Auth::logoutOtherDevices($validated['password']);
            if (! $emailChanged && $user->email_verified_at !== null) {
                $freshUser = $user->fresh();
                if ($freshUser) {
                    return redirect()->route('profile')
                        ->withCookie(app(EmailOtpService::class)->makeTrustedCookie($freshUser, $request))
                        ->with('success', 'Profil Anda berhasil diperbarui!');
                }
            }
        }

        return redirect()->route('profile')->with('success', 'Profil Anda berhasil diperbarui!');
    }

    /**
     * Klaim booking guest secara manual dari halaman profil.
     *
     * Validasi keamanan:
     * - Booking harus ada dan kode valid.
     * - customer_email atau customer_phone harus cocok dengan akun yang login.
     * - Mencegah klaim oleh akun yang tidak berhak.
     * - Idempoten: booking yang sudah terhubung tidak diproses ulang.
     */
    public function claimBooking(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate([
            'booking_code' => 'required|string|max:30',
        ]);

        $code = strtoupper(trim($request->input('booking_code')));

        $booking = Booking::where('booking_code', $code)->first();

        if (! $booking) {
            return redirect()->route('profile')
                ->with('error', "Kode booking '{$code}' tidak ditemukan. Periksa kembali kode booking Anda.");
        }

        $emailMatch = ! empty($booking->customer_email) && strtolower(trim($booking->customer_email)) === strtolower(trim($user->email));
        $phoneMatch = $this->phonesMatch($booking->customer_phone, $user->phone);

        // Jika booking sudah terhubung ke email akun ini
        if ($emailMatch) {
            return redirect()->route('profile')
                ->with('info', "Booking {$code} sudah terdaftar di riwayat pesanan Anda.");
        }

        // Cegah klaim booking jika sudah milik akun lain yang terdaftar
        if (! empty($booking->customer_email) && User::where('email', $booking->customer_email)->where('id', '!=', $user->id)->exists()) {
            Log::warning('Booking claim ditolak: booking sudah milik akun lain', [
                'user_id' => $user->id,
                'booking_code' => $code,
            ]);

            return redirect()->route('profile')
                ->with('error', "Booking {$code} tidak dapat diklaim karena sudah terdaftar atas nama akun lain.");
        }

        // Keamanan: Validasi bahwa pemesan memang pemilik data (harus cocok nomor HP atau email)
        if (! $phoneMatch) {
            Log::warning('Booking claim ditolak: data kontak tidak cocok', [
                'user_id' => $user->id,
                'booking_code' => $code,
            ]);

            return redirect()->route('profile')
                ->with('error', "Booking {$code} tidak dapat diklaim. Nomor HP atau email pada pesanan tidak cocok dengan akun Anda.");
        }

        // Hubungkan booking ke user
        $booking->customer_email = $user->email;
        $booking->save();

        return redirect()->route('profile')
            ->with('success', "Booking {$code} berhasil dihubungkan ke akun Anda!");
    }

    /**
     * Klaim booking guest otomatis dari session setelah login/register.
     */
    private function claimGuestBookingFromSession(User $user, ?string $bookingCode = null): void
    {
        $code = $bookingCode ?: session('pending_booking_code');

        if (! $code) {
            return;
        }

        try {
            $booking = Booking::where('booking_code', $code)->first();

            if (! $booking) {
                session()->forget('pending_booking_code');

                return;
            }

            // Jika email booking sudah cocok, cukup bersihkan session
            if ($booking->customer_email && strtolower(trim($booking->customer_email)) === strtolower(trim($user->email))) {
                session()->forget('pending_booking_code');

                return;
            }

            // Validasi kepemilikan:
            // Klaim aman jika:
            // 1. Nomor HP booking cocok dengan nomor HP user, ATAU
            // 2. Email booking kosong (guest murni tanpa email) dan email belum terdaftar di akun lain
            $phoneMatch = $this->phonesMatch($booking->customer_phone, $user->phone);
            $emailBelongsToOther = ! empty($booking->customer_email) && User::where('email', $booking->customer_email)->where('id', '!=', $user->id)->exists();

            if ($phoneMatch && ! $emailBelongsToOther) {
                $booking->customer_email = $user->email;
                if (empty($booking->customer_phone) && ! empty($user->phone)) {
                    $booking->customer_phone = $user->phone;
                }
                $booking->save();

                Log::info('Booking guest diklaim otomatis setelah login/register', [
                    'user_id' => $user->id,
                    'booking_code' => $code,
                ]);
            }

            session()->forget('pending_booking_code');
        } catch (\Throwable $e) {
            Log::error('Gagal klaim booking guest dari session: '.$e->getMessage(), [
                'user_id' => $user->id,
                'booking_code' => $code,
            ]);
        }
    }

    /**
     * Helper untuk membandingkan format nomor telepon Indonesia secara fleksibel (+62, 0, 62)
     */
    private function phonesMatch(?string $phone1, ?string $phone2): bool
    {
        if (empty($phone1) || empty($phone2)) {
            return false;
        }

        $clean1 = preg_replace('/[^0-9]/', '', $phone1);
        $clean2 = preg_replace('/[^0-9]/', '', $phone2);

        if (empty($clean1) || empty($clean2)) {
            return false;
        }

        // Normalisasi format awal 08... -> 628...
        if (str_starts_with($clean1, '0')) {
            $clean1 = '62'.substr($clean1, 1);
        }
        if (str_starts_with($clean2, '0')) {
            $clean2 = '62'.substr($clean2, 1);
        }

        return $clean1 === $clean2;
    }

    /**
     * Proses logout
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->role === 'admin') {
            DB::table('users')->where('id', $user->id)->update(['last_seen_at' => null]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar dari akun.');
    }
}
