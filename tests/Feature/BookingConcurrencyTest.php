<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentWebhookController;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\ScheduleSlot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY123');
    }

    private function makePackage(): Package
    {
        return Package::where('slug', 'not like', '%sunrise%')->where('is_active', true)->first()
            ?? Package::create([
                'name' => 'Short Trip Uji',
                'slug' => 'short-trip-uji-'.Str::lower(Str::random(5)),
                'price_per_jeep' => 450000,
                'duration_minutes' => 90,
                'description' => 'Deskripsi uji',
                'is_active' => true,
            ]);
    }

    private function makeSlot(int $maxJeeps = 1): ScheduleSlot
    {
        return ScheduleSlot::create([
            'slot_label' => 'Sesi Reguler Uji '.Str::random(4),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'max_jeeps' => $maxJeeps,
            'is_active' => true,
        ]);
    }

    private function makeBooking(Package $pkg, ScheduleSlot $slot, string $date, array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'booking_code' => 'WKR-B'.strtoupper(Str::random(5)),
            'customer_name' => 'Rina Wisatawan',
            'customer_phone' => '0812'.random_int(10000000, 99999999),
            'customer_email' => 'rina-'.Str::lower(Str::random(5)).'@example.test',
            'package_id' => $pkg->id,
            'slot_id' => $slot->id,
            'trip_date' => $date,
            'jeep_quantity' => 1,
            'passenger_count' => 4,
            'arrival_type' => 'self_drive',
            'package_subtotal' => 450000,
            'pickup_fee' => 0,
            'total_amount' => 450000,
            'paid_amount' => 450000,
            'remaining_amount' => 0,
            'payment_mode' => 'FULL',
            'booking_status' => 'PENDING',
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ], $overrides));
    }

    private function signedWebhookPayload(string $orderId, int $gross, string $status = 'settlement'): array
    {
        $statusCode = '200';
        $grossStr = number_format($gross, 2, '.', '');
        $serverKey = (string) config('services.midtrans.server_key');
        $sig = hash('sha512', $orderId.$statusCode.$grossStr.$serverKey);

        return [
            'order_id' => $orderId,
            'transaction_id' => 'TRX-'.Str::random(10),
            'status_code' => $statusCode,
            'gross_amount' => $grossStr,
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ];
    }

    public function test_late_payment_on_cancelled_booking_with_full_slot_logs_conflict_without_overbooking(): void
    {
        $pkg = $this->makePackage();
        $slot = $this->makeSlot(1);
        $date = now('Asia/Jakarta')->addDays(7)->toDateString();

        // User A expired / cancelled
        $bookingA = $this->makeBooking($pkg, $slot, $date, [
            'booking_status' => 'CANCELLED',
            'lock_expires_at' => now('Asia/Jakarta')->subMinutes(10),
        ]);
        $orderIdA = $bookingA->booking_code.'-TRX-'.strtoupper(Str::random(6));
        Payment::create([
            'booking_id' => $bookingA->id,
            'order_id' => $orderIdA,
            'payment_stage' => 'FULL_PAYMENT',
            'payment_type' => 'BRI_VA',
            'base_amount' => 450000,
            'admin_fee' => 4000,
            'gross_amount' => 454000,
            'payment_status' => 'EXPIRED',
        ]);

        // User B takes the last jeep
        $this->makeBooking($pkg, $slot, $date, ['booking_status' => 'FULL_PAID']);

        // Late webhook arrives for User A
        $result = PaymentWebhookController::syncOrder(
            $orderIdA,
            $this->signedWebhookPayload($orderIdA, 454000)
        );

        $this->assertTrue($result['success']);
        $this->assertSame('late_payment_conflict', $result['status']);
        $this->assertSame('CANCELLED', $bookingA->fresh()->booking_status);
        $this->assertSame('SETTLED', Payment::where('order_id', $orderIdA)->first()->payment_status);

        $log = ActivityLog::where('type', 'PAYMENT_CONFLICT')->orderByDesc('id')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString($bookingA->booking_code, $log->message);
    }

    public function test_late_payment_on_cancelled_booking_reactivates_when_slot_still_available(): void
    {
        $pkg = $this->makePackage();
        $slot = $this->makeSlot(2);
        $date = now('Asia/Jakarta')->addDays(8)->toDateString();

        $bookingA = $this->makeBooking($pkg, $slot, $date, [
            'booking_status' => 'CANCELLED',
            'lock_expires_at' => now('Asia/Jakarta')->subMinutes(5),
        ]);
        $orderIdA = $bookingA->booking_code.'-TRX-'.strtoupper(Str::random(6));
        Payment::create([
            'booking_id' => $bookingA->id,
            'order_id' => $orderIdA,
            'payment_stage' => 'FULL_PAYMENT',
            'payment_type' => 'BRI_VA',
            'base_amount' => 450000,
            'admin_fee' => 4000,
            'gross_amount' => 454000,
            'payment_status' => 'EXPIRED',
        ]);

        $result = PaymentWebhookController::syncOrder(
            $orderIdA,
            $this->signedWebhookPayload($orderIdA, 454000)
        );

        $this->assertTrue($result['success']);
        $this->assertSame('settled', $result['status']);
        $this->assertSame('FULL_PAID', $bookingA->fresh()->booking_status);
    }

    public function test_charge_rejects_expired_booking_and_respects_shared_payment_lock(): void
    {
        $pkg = $this->makePackage();
        $slot = $this->makeSlot(2);
        $date = now('Asia/Jakarta')->addDays(6)->toDateString();

        $expiredBooking = $this->makeBooking($pkg, $slot, $date, [
            'lock_expires_at' => now('Asia/Jakarta')->subMinutes(2),
        ]);

        $this->withSession(['allowed_booking_codes' => [$expiredBooking->booking_code]])
            ->postJson(route('booking.charge', $expiredBooking->booking_code), [
                'payment_method' => 'bri_va',
            ])->assertStatus(409);

        $activeBooking = $this->makeBooking($pkg, $slot, $date);
        $lock = Cache::lock("booking_payment_lock_{$activeBooking->id}", 10);
        $this->assertTrue($lock->get());

        try {
            $this->withSession(['allowed_booking_codes' => [$activeBooking->booking_code]])
                ->postJson(route('booking.charge', $activeBooking->booking_code), [
                    'payment_method' => 'bri_va',
                ])->assertStatus(429);
        } finally {
            $lock->release();
        }
    }

    public function test_finish_does_not_grant_session_access_for_guessed_booking_code(): void
    {
        $pkg = $this->makePackage();
        $slot = $this->makeSlot(2);
        $date = now('Asia/Jakarta')->addDays(9)->toDateString();
        $booking = $this->makeBooking($pkg, $slot, $date, ['booking_status' => 'FULL_PAID']);

        $res = $this->get(route('booking.finish', ['order_id' => $booking->booking_code]));

        $res->assertRedirect(route('ticket.show', $booking->booking_code));
        $allowed = (array) session('allowed_booking_codes', []);
        $this->assertNotContains($booking->booking_code, $allowed);
    }

    public function test_idempotency_key_released_on_validation_error_and_reused_on_retry(): void
    {
        $pkg = $this->makePackage();
        $slot = $this->makeSlot(3);
        $date = now('Asia/Jakarta')->addDays(11)->toDateString();
        $idemKey = (string) Str::uuid();

        // First attempt fails validation (bad phone)
        $this->post(route('booking.store'), [
            'idempotency_key' => $idemKey,
            'package_id' => $pkg->id,
            'slot_id' => $slot->id,
            'trip_date' => $date,
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'customer_name' => 'Rudi Uji',
            'customer_phone' => '12345',
            'customer_email' => 'rudi-'.Str::lower(Str::random(5)).'@example.test',
            'payment_mode' => 'FULL',
        ])->assertSessionHasErrors('customer_phone');

        // Cache lock must be cleared so corrected retry succeeds
        $this->assertNull(Cache::get('booking_idem:'.sha1($idemKey)));

        $phone = '0812'.random_int(10000000, 99999999);
        $email = 'rudi2-'.Str::lower(Str::random(5)).'@example.test';
        $payload = [
            'idempotency_key' => $idemKey,
            'package_id' => $pkg->id,
            'slot_id' => $slot->id,
            'trip_date' => $date,
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'customer_name' => 'Rudi Uji',
            'customer_phone' => $phone,
            'customer_email' => $email,
            'payment_mode' => 'FULL',
        ];

        $res1 = $this->post(route('booking.store'), $payload);
        $created = Booking::where('customer_phone', $phone)->firstOrFail();
        $res1->assertRedirect(route('booking.payment', $created->booking_code));

        // Duplicate submit with same key redirects to the same booking without creating a second row
        $res2 = $this->post(route('booking.store'), $payload);
        $res2->assertRedirect(route('booking.payment', $created->booking_code));
        $this->assertSame(1, Booking::where('customer_phone', $phone)->count());
    }

    public function test_public_ticket_hides_amounts_for_non_owner_and_shows_for_owner(): void
    {
        $pkg = $this->makePackage();
        $slot = $this->makeSlot(2);
        $date = now('Asia/Jakarta')->addDays(12)->toDateString();
        $booking = $this->makeBooking($pkg, $slot, $date, [
            'booking_status' => 'DP_PAID',
            'total_amount' => 450000,
            'paid_amount' => 135000,
            'remaining_amount' => 315000,
        ]);

        // Public stranger without session/token
        $guestRes = $this->get(route('ticket.show', $booking->booking_code));
        $guestRes->assertOk()
            ->assertDontSee('315.000')
            ->assertDontSee('Rina Wisatawan');

        // Owner with valid token
        $ownerRes = $this->get(route('ticket.show', ['code' => $booking->booking_code, 'token' => $booking->qr_token]));
        $ownerRes->assertOk()
            ->assertSee('315.000')
            ->assertSee('Rina Wisatawan');
    }
}
