<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class EmailOtpService
{
    public const TTL_SECONDS = 300;        // 5 menit

    public const COOLDOWN_SECONDS = 60;    // 60 detik

    public const MAX_ATTEMPTS = 5;

    public const TRUSTED_DAYS = 30;

    public function send(User $user): bool
    {
        if (! Cache::add($this->cooldownKey($user), now()->addSeconds(self::COOLDOWN_SECONDS)->timestamp, self::COOLDOWN_SECONDS)) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->cacheKey($user), [
            'hash' => Hash::make($code),
            'email' => strtolower(trim((string) $user->email)),
            'attempts' => 0,
        ], self::TTL_SECONDS);

        Mail::send(
            ['html' => 'emails.otp', 'text' => 'emails.otp_text'],
            ['name' => $user->name, 'code' => $code, 'minutes' => (int) (self::TTL_SECONDS / 60)],
            function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Kode Verifikasi (OTP) Jeep Wukirsari');
            }
        );

        return true;
    }

    public function verify(User $user, string $inputCode): bool
    {
        $data = Cache::get($this->cacheKey($user));
        if (! is_array($data)) {
            return false;
        }

        if (($data['email'] ?? '') !== strtolower(trim((string) $user->email))) {
            Cache::forget($this->cacheKey($user));

            return false;
        }

        if (Hash::check($inputCode, (string) ($data['hash'] ?? ''))) {
            Cache::forget($this->cacheKey($user));
            Cache::forget($this->cooldownKey($user));

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return true;
        }

        $attempts = ((int) ($data['attempts'] ?? 0)) + 1;
        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::forget($this->cacheKey($user));
        } else {
            $data['attempts'] = $attempts;
            Cache::put($this->cacheKey($user), $data, self::TTL_SECONDS);
        }

        return false;
    }

    public function hasActiveOtp(User $user): bool
    {
        $data = Cache::get($this->cacheKey($user));

        return is_array($data)
            && ($data['email'] ?? '') === strtolower(trim((string) $user->email));
    }

    public function cooldownRemaining(User $user): int
    {
        $until = Cache::get($this->cooldownKey($user));
        if (! is_numeric($until)) {
            return 0;
        }

        return max(0, (int) $until - now()->timestamp);
    }

    public function deviceCookieName(User $user): string
    {
        return 'trusted_device_'.$user->id;
    }

    public function deviceToken(User $user): string
    {
        // Mengikat token ke password hash sehingga ganti password memutus semua device lama
        return hash_hmac('sha256', $user->id.'|'.$user->password, (string) config('app.key'));
    }

    public function isTrustedDevice(Request $request, User $user): bool
    {
        $cookie = (string) $request->cookie($this->deviceCookieName($user), '');

        return $cookie !== '' && hash_equals($this->deviceToken($user), $cookie);
    }

    public function makeTrustedCookie(User $user, Request $request): SymfonyCookie
    {
        $secure = config('session.secure');
        $isSecure = $secure === null
            ? ($request->isSecure() || app()->environment('production'))
            : ((bool) $secure || $request->isSecure());

        return Cookie::make(
            $this->deviceCookieName($user),
            $this->deviceToken($user),
            self::TRUSTED_DAYS * 24 * 60,
            (string) config('session.path', '/'),
            config('session.domain'),
            $isSecure,
            (bool) config('session.http_only', true),
            false,
            (string) (config('session.same_site') ?: 'lax')
        );
    }

    public function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if ($domain === '') {
            return $email;
        }
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $prefix.str_repeat('*', max(1, mb_strlen($local) - mb_strlen($prefix))).'@'.$domain;
    }

    public function cacheKey(User $user): string
    {
        return 'email_otp:'.$user->id;
    }

    private function cooldownKey(User $user): string
    {
        return 'email_otp_cd:'.$user->id;
    }
}
