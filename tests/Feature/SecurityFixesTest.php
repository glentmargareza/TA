<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityFixesTest extends TestCase
{
    use DatabaseTransactions;

    private function makeBooking(array $overrides = []): Booking
    {
        $package = DB::table('packages')->first();
        $slot = DB::table('schedule_slots')->first();

        return Booking::create(array_merge([
            'booking_code' => 'WKR-'.strtoupper(Str::random(6)),
            'customer_name' => 'Wisatawan Uji',
            'customer_phone' => '081234567890',
            'customer_email' => 'owner@example.com',
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => now()->addDays(2)->format('Y-m-d'),
            'jeep_quantity' => 1,
            'passenger_count' => 4,
            'arrival_type' => 'self_drive',
            'package_subtotal' => 450000,
            'pickup_fee' => 0,
            'total_amount' => 450000,
            'paid_amount' => 135000,
            'remaining_amount' => 315000,
            'payment_mode' => 'DP',
            'booking_status' => 'DP_PAID',
        ], $overrides));
    }

    public function test_config_app_has_no_hardcoded_app_key_fallback(): void
    {
        $content = file_get_contents(config_path('app.php'));
        $this->assertStringContainsString("'key' => env('APP_KEY'),", $content);
        $this->assertStringNotContainsString("env('APP_KEY', 'base64:", $content);
    }

    public function test_cek_tiket_blocks_viewing_another_users_booking(): void
    {
        $otherUser = User::create([
            'name' => 'User Lain',
            'email' => 'other@example.com',
            'phone' => '089988776655',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);

        $victimBooking = $this->makeBooking([
            'customer_email' => 'victim@example.com',
            'customer_phone' => '081211112222',
        ]);

        $res = $this->actingAs($otherUser)->get(route('ticket.check', ['code' => $victimBooking->customer_phone]));
        $res->assertStatus(200);
        $res->assertDontSee($victimBooking->booking_code);

        $owner = User::create([
            'name' => 'Pemilik',
            'email' => 'victim@example.com',
            'phone' => '081211112222',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);

        $ownRes = $this->actingAs($owner)->get(route('ticket.check', ['code' => $victimBooking->booking_code]));
        $ownRes->assertStatus(200);
        $ownRes->assertSee($victimBooking->booking_code);
    }

    public function test_settle_dp_rejects_already_paid_booking(): void
    {
        $admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin_sec_'.Str::random(4).'@example.com',
            'phone' => '081200000001',
            'role' => 'admin',
            'password' => Hash::make('secret123'),
        ]);

        $booking = $this->makeBooking([
            'booking_status' => 'FULL_PAID',
            'paid_amount' => 450000,
            'remaining_amount' => 0,
        ]);

        $this->actingAs($admin)->post(route('admin.settle', $booking->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(0, Payment::where('booking_id', $booking->id)->where('payment_stage', 'SETTLEMENT')->count());
    }

    public function test_scan_qr_settle_rejects_pending_booking(): void
    {
        $admin = User::create([
            'name' => 'Admin QR',
            'email' => 'admin_qr_'.Str::random(4).'@example.com',
            'phone' => '081200000002',
            'role' => 'admin',
            'password' => Hash::make('secret123'),
        ]);

        $booking = $this->makeBooking([
            'booking_status' => 'PENDING',
            'paid_amount' => 0,
            'remaining_amount' => 450000,
        ]);

        $this->actingAs($admin)->postJson(route('admin.scanner.settle'), [
            'booking_id' => $booking->id,
            'payment_method' => 'CASH',
        ])->assertStatus(422)
            ->assertJson(['code' => 'INVALID_STATUS']);

        $this->assertEquals('PENDING', $booking->fresh()->booking_status);
    }

    public function test_booking_store_prevents_duplicate_with_same_idempotency_key(): void
    {
        $package = DB::table('packages')->where('is_active', true)->where('slug', 'not like', '%sunrise%')->first();
        $slot = DB::table('schedule_slots')->where('is_active', true)->where('start_time', '!=', '04:30:00')->first();

        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => now()->addDays(3)->format('Y-m-d'),
            'passenger_count' => 2,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => 'Idempotent User',
            'customer_phone' => '081234560001',
            'customer_email' => 'idempotent@example.com',
            'payment_mode' => 'FULL',
        ];

        $this->post(route('booking.store'), $payload)->assertRedirect();
        $this->post(route('booking.store'), $payload)->assertRedirect();

        $this->assertEquals(1, Booking::where('customer_phone', '081234560001')->count());
        $created = Booking::where('customer_phone', '081234560001')->firstOrFail();
        $this->assertFalse(Cache::has("ticket_mail_sent:{$created->id}:PENDING"));
    }

    public function test_expense_receipt_route_requires_admin(): void
    {
        $admin = User::create([
            'name' => 'Admin Exp',
            'email' => 'admin_exp_'.Str::random(4).'@example.com',
            'phone' => '081200000003',
            'role' => 'admin',
            'password' => Hash::make('secret123'),
        ]);
        $customer = User::create([
            'name' => 'Cust Exp',
            'email' => 'cust_exp_'.Str::random(4).'@example.com',
            'phone' => '081200000004',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);

        $relPath = 'expenses/test_receipt_'.Str::random(6).'.txt';
        Storage::disk('local')->put($relPath, 'nota');
        try {
            $expense = Expense::create([
                'user_id' => $admin->id,
                'name' => 'BBM Uji',
                'category' => 'BBM',
                'date' => now()->toDateString(),
                'amount' => 50000,
                'receipt_path' => $relPath,
                'receipt_original_name' => 'nota.txt',
            ]);

            $this->assertSame(route('admin.expenses.receipt', $expense->id), $expense->receipt_url);
            $this->get(route('admin.expenses.receipt', $expense->id))->assertRedirect(route('login'));
            $this->actingAs($customer)->get(route('admin.expenses.receipt', $expense->id))->assertStatus(403);
            $this->actingAs($admin)->get(route('admin.expenses.receipt', $expense->id))->assertStatus(200);
        } finally {
            Storage::disk('local')->delete($relPath);
        }
    }

    public function test_booking_and_ticket_urls_block_unauthorized_users(): void
    {
        $owner = User::create([
            'name' => 'Budi Santoso',
            'email' => 'owner_url_'.Str::random(4).'@example.com',
            'phone' => '081244445555',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        $attacker = User::create([
            'name' => 'Penyerang',
            'email' => 'attacker_url_'.Str::random(4).'@example.com',
            'phone' => '081299998888',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);
        $attacker->forceFill(['email_verified_at' => now()])->save();

        $booking = $this->makeBooking([
            'customer_name' => 'Budi Santoso',
            'customer_email' => $owner->email,
            'customer_phone' => $owner->phone,
            'booking_status' => 'FULL_PAID',
            'paid_amount' => 450000,
            'remaining_amount' => 0,
        ]);

        // Guest tanpa session -> 403 di semua endpoint /booking/{code}/*
        $this->get(route('booking.payment', $booking->booking_code))->assertStatus(403);
        $this->get(route('booking.success', $booking->booking_code))->assertStatus(403);
        $this->getJson(route('booking.status', $booking->booking_code))->assertStatus(403);
        $this->getJson(route('booking.active_payment', $booking->booking_code))->assertStatus(403);
        $this->post(route('booking.confirm_cash', $booking->booking_code))->assertStatus(403);
        $this->postJson(route('booking.charge', $booking->booking_code), ['payment_method' => 'bri_va'])->assertStatus(403);

        // User login lain -> tetap 403
        $this->actingAs($attacker)->get(route('booking.success', $booking->booking_code))->assertStatus(403);

        // /tiket/{code} tanpa token -> nama disamarkan & tombol E-Tiket disembunyikan
        $publicTicket = $this->get(route('ticket.show', $booking->booking_code));
        $publicTicket->assertStatus(200);
        $publicTicket->assertDontSee('Budi Santoso');
        $publicTicket->assertSee('Bu** Sa*****');
        $publicTicket->assertDontSee(route('booking.success', ['code' => $booking->booking_code, 'token' => $booking->qr_token]), false);
        $publicTicket->assertDontSee(route('booking.success', $booking->booking_code), false);

        // /tiket/{code} dengan qr_token valid -> nama lengkap & tombol muncul
        $qrTicket = $this->get(route('ticket.show', ['code' => $booking->booking_code, 'token' => $booking->qr_token]));
        $qrTicket->assertStatus(200);
        $qrTicket->assertSee('Budi Santoso');
        $qrTicket->assertSee('Buka E-Tiket Lengkap');

        // Pemilik terverifikasi -> diizinkan
        $this->actingAs($owner)->get(route('booking.success', $booking->booking_code))->assertStatus(200);
    }

    public function test_cash_rule_for_multi_jeep_and_far_date_plus_admin_scan_confirm(): void
    {
        $admin = User::create([
            'name' => 'Admin Loket',
            'email' => 'admin_cash_'.Str::random(4).'@example.com',
            'phone' => '081200000010',
            'role' => 'admin',
            'password' => Hash::make('secret123'),
        ]);

        // 1. >1 Jeep (H-1) -> Cash ditolak server & tombol Cash disabled di UI
        $multiJeep = $this->makeBooking([
            'booking_status' => 'PENDING',
            'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'jeep_quantity' => 2,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);
        $this->withSession(['allowed_booking_codes' => [$multiJeep->booking_code]])
            ->get(route('booking.payment', $multiJeep->booking_code))
            ->assertStatus(200)
            ->assertSee('Tidak tersedia untuk &gt;1 Jeep', false);
        $this->withSession(['allowed_booking_codes' => [$multiJeep->booking_code]])
            ->post(route('booking.confirm_cash', $multiJeep->booking_code))
            ->assertRedirect(route('booking.payment', $multiJeep->booking_code))
            ->assertSessionHas('error');
        $this->assertEquals(0, Payment::where('booking_id', $multiJeep->id)->where('payment_type', 'CASH')->count());

        // 2. 1 Jeep H-10 -> Cash ditolak server
        $farBooking = $this->makeBooking([
            'booking_status' => 'PENDING',
            'trip_date' => now('Asia/Jakarta')->addDays(10)->format('Y-m-d'),
            'jeep_quantity' => 1,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);
        $this->withSession(['allowed_booking_codes' => [$farBooking->booking_code]])
            ->post(route('booking.confirm_cash', $farBooking->booking_code))
            ->assertRedirect(route('booking.payment', $farBooking->booking_code))
            ->assertSessionHas('error');

        // 3. 1 Jeep H-1 -> Cash diterima, QR Check-in muncul lewat ?token=, & /admin/scan/{code} punya tombol confirm_cash
        $validCash = $this->makeBooking([
            'booking_status' => 'PENDING',
            'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'jeep_quantity' => 1,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);
        $this->withSession(['allowed_booking_codes' => [$validCash->booking_code]])
            ->post(route('booking.confirm_cash', $validCash->booking_code))
            ->assertRedirect(route('booking.payment', $validCash->booking_code));
        $this->assertTrue(Cache::has("ticket_mail_sent:{$validCash->id}:CASH_PENDING"));

        $this->flushSession();
        $this->get(route('booking.payment', ['code' => $validCash->booking_code, 'token' => $validCash->qr_token]))
            ->assertStatus(200)
            ->assertSee('QR Check-in Kasir Loket');

        $this->actingAs($admin)->get(route('admin.scan', $validCash->booking_code))
            ->assertStatus(200)
            ->assertSee(route('admin.confirm_cash', $validCash->id), false)
            ->assertSee('Terima Pembayaran Tunai');
    }

    public function test_pending_booking_warning_blocks_duplicate_and_allows_self_cancel(): void
    {
        $owner = User::create([
            'name' => 'Pemesan Lupa',
            'email' => 'lupa_' . Str::random(4) . '@example.com',
            'phone' => '081277770001',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        $other = User::create([
            'name' => 'User Lain',
            'email' => 'lain_' . Str::random(4) . '@example.com',
            'phone' => '081277770002',
            'role' => 'user',
            'password' => Hash::make('secret123'),
        ]);
        $other->forceFill(['email_verified_at' => now()])->save();

        $pending = $this->makeBooking([
            'customer_email' => $owner->email,
            'customer_phone' => $owner->phone,
            'booking_status' => 'PENDING',
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(25),
        ]);

        // 1. Buka /booking -> banner pengingat & tombol Lanjutkan Pembayaran muncul
        $this->actingAs($owner)->get(route('booking.create'))
            ->assertStatus(200)
            ->assertSee($pending->booking_code)
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee('Batalkan Pesanan');

        // 2. Submit booking ke-2 saat PENDING aktif -> ditolak
        $package = DB::table('packages')->where('is_active', true)->where('slug', 'not like', '%sunrise%')->first();
        $slot = DB::table('schedule_slots')->where('is_active', true)->where('start_time', '!=', '04:30:00')->first();
        $this->actingAs($owner)->post(route('booking.store'), [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => now('Asia/Jakarta')->addDays(3)->format('Y-m-d'),
            'passenger_count' => 2,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => $owner->name,
            'customer_phone' => $owner->phone,
            'customer_email' => $owner->email,
            'payment_mode' => 'FULL',
        ])->assertSessionHasErrors('customer_phone')
            ->assertSessionHas('pending_redirect_code', $pending->booking_code);

        // 3. User lain tidak bisa membatalkan pesanan orang lain -> 403
        $this->actingAs($other)->post(route('booking.cancel_pending', $pending->booking_code))->assertStatus(403);

        // 4. Pemilik bisa membatalkan pesanan PENDING miliknya -> CANCELLED
        $this->actingAs($owner)->post(route('booking.cancel_pending', $pending->booking_code))
            ->assertRedirect(route('booking.create'))
            ->assertSessionHas('success');
        $this->assertEquals('CANCELLED', $pending->fresh()->booking_status);
    }
}
