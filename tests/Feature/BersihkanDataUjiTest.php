<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ScheduleSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class BersihkanDataUjiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeBooking(array $attrs = []): Booking
    {
        $package = Package::first();
        $slot = ScheduleSlot::first();

        return Booking::create(array_merge([
            'booking_code' => 'WKR-T'.strtoupper(Str::random(5)),
            'customer_name' => 'Wisatawan E2E 999999',
            'customer_phone' => '081299999999',
            'customer_email' => 'e2e.test.'.Str::random(5).'@example.test',
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => now('Asia/Jakarta')->addDays(5)->format('Y-m-d'),
            'jeep_quantity' => 1,
            'passenger_count' => 2,
            'arrival_type' => 'self_drive',
            'package_subtotal' => 400000,
            'pickup_fee' => 0,
            'total_amount' => 400000,
            'paid_amount' => 120000,
            'remaining_amount' => 280000,
            'payment_mode' => 'DP',
            'booking_status' => 'PENDING',
        ], $attrs));
    }

    public function test_dry_run_does_not_delete_anything(): void
    {
        $booking = $this->makeBooking();
        $user = User::factory()->create([
            'name' => 'Wisatawan E2E 888888',
            'email' => 'uji.dryrun.'.Str::random(5).'@example.test',
            'role' => 'user',
        ]);

        $this->artisan('data:bersihkan-uji')
            ->assertExitCode(0)
            ->expectsOutputToContain('DRY-RUN');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_hapus_deletes_only_candidates_and_preserves_demo_admin_and_default_user(): void
    {
        $testUser = User::factory()->create([
            'name' => 'Wisatawan dp 777777',
            'email' => 'dp.777777.'.Str::random(4).'@example.test',
            'role' => 'user',
        ]);
        $testBooking = $this->makeBooking([
            'customer_name' => 'Wisatawan dp 777777',
            'customer_email' => $testUser->email,
        ]);
        $testPayment = Payment::create([
            'booking_id' => $testBooking->id,
            'transaction_ref' => 'TRX-DEL-'.Str::random(5),
            'payment_stage' => 'DOWN_PAYMENT',
            'payment_type' => 'bri_va',
            'gross_amount' => 120000,
            'payment_status' => 'PENDING',
        ]);
        $testReview = (new Review)->forceFill([
            'user_id' => $testUser->id,
            'package_id' => $testBooking->package_id,
            'rating' => 5,
            'comment' => 'Ulasan data uji',
        ]);
        $testReview->save();
        $testLog = ActivityLog::create([
            'user_id' => $testUser->id,
            'type' => 'BOOKING_NEW',
            'title' => 'Log Uji',
            'message' => 'Booking #'.$testBooking->booking_code,
            'is_read' => false,
        ]);

        $demoBooking = $this->makeBooking([
            'booking_code' => 'WKR-DM'.strtoupper(Str::random(3)),
            'customer_name' => 'Wisatawan E2E 666666',
            'customer_email' => 'demo.guard@example.test',
        ]);

        $defaultUser = User::firstOrCreate(
            ['email' => 'user@gmail.com'],
            ['name' => 'Budi Santoso', 'password' => bcrypt('password'), 'role' => 'user']
        );
        $defaultUserBooking = $this->makeBooking([
            'customer_name' => 'Wisatawan E2E 555555',
            'customer_email' => 'user@gmail.com',
        ]);

        $adminUser = User::where('role', 'admin')->first() ?? User::factory()->create([
            'name' => 'Wisatawan E2E Admin',
            'email' => 'admin.guard.'.Str::random(4).'@example.test',
            'role' => 'admin',
        ]);

        $this->artisan('data:bersihkan-uji --hapus')
            ->assertExitCode(0)
            ->expectsOutputToContain('HAPUS NYATA');

        $this->assertDatabaseMissing('bookings', ['id' => $testBooking->id]);
        $this->assertDatabaseMissing('payments', ['id' => $testPayment->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $testReview->id]);
        $this->assertDatabaseMissing('activity_logs', ['id' => $testLog->id]);
        $this->assertDatabaseMissing('users', ['id' => $testUser->id]);

        $this->assertDatabaseHas('bookings', ['id' => $demoBooking->id]);
        $this->assertDatabaseHas('users', ['id' => $defaultUser->id]);
        $this->assertDatabaseHas('bookings', ['id' => $defaultUserBooking->id]);
        $this->assertDatabaseHas('users', ['id' => $adminUser->id]);
    }

    public function test_command_refuses_in_production_environment(): void
    {
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');
        try {
            $this->artisan('data:bersihkan-uji')
                ->assertExitCode(1)
                ->expectsOutputToContain('hanya boleh dijalankan di environment local atau testing');
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
        }
    }
}
