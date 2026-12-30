<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailOtpTest extends TestCase
{
    use DatabaseTransactions;

    private function captureSentOtp(): ?string
    {
        $captured = null;
        Mail::shouldReceive('raw')->andReturnUsing(function (string $body) use (&$captured) {
            if (preg_match('/\b(\d{6})\b/', $body, $m)) {
                $captured = $m[1];
            }
        });

        return $captured;
    }

    public function test_register_requires_email_otp_before_login(): void
    {
        $captured = null;
        Mail::shouldReceive('send')->once()->andReturnUsing(function ($view, array $data) use (&$captured) {
            $captured = $data['code'] ?? null;
        });

        $res = $this->post(route('register.post'), [
            'name' => 'OTP User',
            'email' => 'otp_reg@example.com',
            'phone' => '081233334444',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $res->assertRedirect(route('otp.show'));
        $this->assertGuest();
        $this->assertNotNull($captured);

        $user = User::where('email', 'otp_reg@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        // OTP disimpan ter-hash di Cache (bukan plaintext)
        $cached = Cache::get(app(EmailOtpService::class)->cacheKey($user));
        $this->assertIsArray($cached);
        $this->assertNotSame($captured, $cached['hash']);
        $this->assertTrue(Hash::check($captured, $cached['hash']));

        // Verifikasi OTP berhasil -> login + cookie perangkat tepercaya
        $verifyRes = $this->post(route('otp.verify'), ['otp' => $captured]);
        $verifyRes->assertRedirect(route('home'));
        $verifyRes->assertCookie(app(EmailOtpService::class)->deviceCookieName($user));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_login_skips_otp_on_trusted_device_and_requires_otp_on_new_device(): void
    {
        Mail::fake();
        $otpService = app(EmailOtpService::class);

        $user = User::create([
            'name' => 'Trusted User',
            'email' => 'trusted@example.com',
            'phone' => '081255556666',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        // Perangkat tepercaya -> langsung login tanpa OTP
        $trustedRes = $this->withCookie($otpService->deviceCookieName($user), $otpService->deviceToken($user))
            ->post(route('login.post'), [
                'email' => 'trusted@example.com',
                'password' => 'secret123',
            ]);
        $trustedRes->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        // Logout & login dari perangkat baru (tanpa cookie) -> diminta OTP
        $this->post(route('logout'));
        $this->assertGuest();

        $newDeviceRes = $this->withCookie($otpService->deviceCookieName($user), '')
            ->post(route('login.post'), [
                'email' => 'trusted@example.com',
                'password' => 'secret123',
            ]);
        $newDeviceRes->assertRedirect(route('otp.show'));
        $this->assertGuest();
    }

    public function test_five_wrong_otp_attempts_invalidates_code(): void
    {
        Mail::fake();
        $otpService = app(EmailOtpService::class);

        $user = User::create([
            'name' => 'Brute Test',
            'email' => 'brute_otp@example.com',
            'phone' => '081277778888',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);

        $otpService->send($user);
        $this->assertNotNull(Cache::get($otpService->cacheKey($user)));

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($otpService->verify($user, '000000'));
        }

        $this->assertNull(Cache::get($otpService->cacheKey($user)));
    }

    public function test_otp_email_template_renders_large_code_without_scripts(): void
    {
        $html = view('emails.otp', [
            'name' => 'Budi Santoso',
            'code' => '482913',
            'minutes' => 5,
        ])->render();

        $this->assertStringContainsString('Budi Santoso', $html);
        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('font-size:40px', $html);
        $this->assertStringContainsString('5 menit', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_midtrans_demo_email_skips_otp_only_for_verified_regular_user(): void
    {
        Mail::fake();
        config(['services.midtrans.demo_email' => 'demo.midtrans@wukirsari.com']);

        $demoUser = User::create([
            'name' => 'Reviewer Midtrans',
            'email' => 'demo.midtrans@wukirsari.com',
            'phone' => '081200009999',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);
        $demoUser->forceFill(['email_verified_at' => now()])->save();

        // Login dari perangkat baru (tanpa cookie) langsung masuk tanpa OTP
        $res = $this->post(route('login.post'), [
            'email' => 'demo.midtrans@wukirsari.com',
            'password' => 'secret123',
        ]);
        $res->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($demoUser);

        $this->post(route('logout'));
        $this->assertGuest();

        // Admin tidak boleh bypass OTP meskipun email disamakan dengan MIDTRANS_DEMO_EMAIL
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin.bypass@wukirsari.com',
            'phone' => '081200008888',
            'role' => 'admin',
            'password' => Hash::make('secret123'),
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        config(['services.midtrans.demo_email' => 'admin.bypass@wukirsari.com']);

        $adminRes = $this->post(route('login.post'), [
            'email' => 'admin.bypass@wukirsari.com',
            'password' => 'secret123',
        ]);
        $adminRes->assertRedirect(route('otp.show'));
        $this->assertGuest();
    }
}
