<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\ScheduleSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminQrScannerTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(bool $active = true): User
    {
        return User::factory()->create([
            'name' => 'Admin Scanner Uji',
            'email' => 'scan-'.Str::lower(Str::random(8)).'@wukirsari.test',
            'role' => 'admin',
            'is_active' => $active,
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
        ]);
    }

    private function makeBooking(string $status = 'DP_PAID'): Booking
    {
        $pkg = Package::firstOrFail();
        $slot = ScheduleSlot::where('is_active', true)->firstOrFail();
        $code = 'WKR-'.strtoupper(Str::random(6));

        return Booking::create([
            'booking_code' => $code,
            'qr_token' => 'tok_'.Str::random(24),
            'package_id' => $pkg->id,
            'slot_id' => $slot->id,
            'trip_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'arrival_type' => 'pickup',
            'pickup_address' => 'Hotel Merapi Uji',
            'customer_name' => 'Wisatawan Scan',
            'customer_phone' => '081234560001',
            'customer_email' => 'scan-guest-'.Str::lower(Str::random(6)).'@example.com',
            'package_subtotal' => 500000,
            'pickup_fee' => 0,
            'total_amount' => 500000,
            'paid_amount' => $status === 'FULL_PAID' ? 500000 : 150000,
            'remaining_amount' => $status === 'FULL_PAID' ? 0 : 350000,
            'payment_mode' => $status === 'FULL_PAID' ? 'FULL' : 'DP',
            'booking_status' => $status,
        ]);
    }

    public function test_lookup_accepts_booking_code_qr_token_and_full_ticket_url_with_token(): void
    {
        $admin = $this->makeAdmin();
        $booking = $this->makeBooking('DP_PAID');

        $inputs = [
            $booking->booking_code,
            $booking->qr_token,
            route('ticket.show', ['code' => $booking->booking_code, 'token' => $booking->qr_token]),
            route('ticket.show', ['code' => $booking->booking_code]).'?utm_source=qr',
        ];

        foreach ($inputs as $input) {
            $res = $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), [
                'token' => $input,
            ]);

            $res->assertOk()
                ->assertJsonPath('status', 'success')
                ->assertJsonPath('code', 'DP_PAID')
                ->assertJsonPath('booking.booking_code', $booking->booking_code)
                ->assertJsonPath('booking.arrival_type', 'pickup');
        }
    }

    public function test_ticket_show_redirects_active_admin_but_not_inactive_admin(): void
    {
        $booking = $this->makeBooking('DP_PAID');

        $activeAdmin = $this->makeAdmin(true);
        $this->actingAs($activeAdmin)
            ->get(route('ticket.show', $booking->booking_code))
            ->assertRedirect(route('admin.scan', $booking->booking_code));

        $inactiveAdmin = $this->makeAdmin(false);
        $this->actingAs($inactiveAdmin)
            ->get(route('ticket.show', $booking->booking_code))
            ->assertOk();
    }

    public function test_scan_qr_settle_transitions_dp_to_full_paid_and_blocks_double_settle(): void
    {
        $admin = $this->makeAdmin();
        $booking = $this->makeBooking('DP_PAID');

        $first = $this->actingAs($admin)->postJson(route('admin.scanner.settle'), [
            'booking_id' => $booking->id,
            'payment_method' => 'CASH',
        ]);
        $first->assertOk()->assertJsonPath('status', 'success');

        $booking->refresh();
        $this->assertSame('FULL_PAID', $booking->booking_status);
        $this->assertEquals(0, (float) $booking->remaining_amount);
        $this->assertSame(1, Payment::where('booking_id', $booking->id)->where('payment_stage', 'SETTLEMENT')->count());

        $second = $this->actingAs($admin)->postJson(route('admin.scanner.settle'), [
            'booking_id' => $booking->id,
            'payment_method' => 'CASH',
        ]);
        $second->assertStatus(409)->assertJsonPath('code', 'ALREADY_SETTLED');
    }

    public function test_settle_ticket_route_supports_qr_token_and_booking_code(): void
    {
        $admin = $this->makeAdmin();
        $booking = $this->makeBooking('DP_PAID');

        $res = $this->actingAs($admin)->post(route('admin.settle_ticket', $booking->qr_token));
        $res->assertRedirect(route('admin.scan', $booking->booking_code));

        $booking->refresh();
        $this->assertSame('FULL_PAID', $booking->booking_status);
    }
}
