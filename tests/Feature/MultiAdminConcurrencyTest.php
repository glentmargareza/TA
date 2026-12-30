<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Jeep;
use App\Models\Package;
use App\Models\Payment;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Services\BasecampService;
use App\Services\BookingAssignmentService;
use App\Services\SecurityMaintenanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class MultiAdminConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $name = 'Admin Uji', bool $active = true): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => 'adm-'.Str::lower(Str::random(8)).'@wukirsari.test',
            'role' => 'admin',
            'is_active' => $active,
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
        ]);
    }

    private function makeBooking(string $status = 'DP_PAID', ?ScheduleSlot $slot = null, ?string $tripDate = null): Booking
    {
        $pkg = Package::first() ?? Package::create([
            'name' => 'Paket Uji Konkurensi',
            'slug' => 'paket-uji-'.Str::lower(Str::random(6)),
            'price_per_jeep' => 450000,
            'duration_minutes' => 90,
            'description' => 'Deskripsi uji',
            'is_active' => true,
        ]);

        $slot = $slot ?? ScheduleSlot::first() ?? ScheduleSlot::create([
            'slot_label' => 'Sesi Uji '.Str::random(4),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'max_jeeps' => 10,
            'is_active' => true,
        ]);

        $total = 450000;
        $paid = $status === 'DP_PAID' ? 135000 : ($status === 'FULL_PAID' ? $total : 0);
        $remaining = max(0, $total - $paid);

        return Booking::create([
            'booking_code' => 'WKR-T'.strtoupper(Str::random(5)),
            'customer_name' => 'Wisatawan Uji',
            'customer_phone' => '081234567890',
            'customer_email' => 'guest@example.test',
            'package_id' => $pkg->id,
            'slot_id' => $slot->id,
            'trip_date' => $tripDate ?? now('Asia/Jakarta')->addDays(5)->toDateString(),
            'jeep_quantity' => 1,
            'passenger_count' => 4,
            'arrival_type' => 'self_drive',
            'package_subtotal' => $total,
            'pickup_fee' => 0,
            'total_amount' => $total,
            'paid_amount' => $paid,
            'remaining_amount' => $remaining,
            'payment_mode' => $status === 'DP_PAID' ? 'DP' : 'FULL',
            'booking_status' => $status,
        ]);
    }

    public function test_double_settlement_returns_409_and_does_not_create_duplicate_payment(): void
    {
        $adminA = $this->makeAdmin('Admin A');
        $adminB = $this->makeAdmin('Admin B');
        $booking = $this->makeBooking('DP_PAID');

        $first = $this->actingAs($adminA)->postJson(route('admin.scanner.settle'), [
            'booking_id' => $booking->id,
            'payment_method' => 'CASH',
        ]);
        $first->assertStatus(200)->assertJson(['status' => 'success']);

        $second = $this->actingAs($adminB)->postJson(route('admin.scanner.settle'), [
            'booking_id' => $booking->id,
            'payment_method' => 'CASH',
        ]);
        $second->assertStatus(409)->assertJson([
            'status' => 'error',
            'code' => 'ALREADY_SETTLED',
        ]);

        $this->assertSame(
            1,
            Payment::where('booking_id', $booking->id)->where('payment_stage', 'SETTLEMENT')->count()
        );
    }

    public function test_cancel_booking_logs_actual_admin_and_blocks_double_cancel(): void
    {
        $admin = $this->makeAdmin('Budi Petugas');
        $booking = $this->makeBooking('PENDING');

        $this->actingAs($admin)
            ->post(route('admin.cancel', $booking->id))
            ->assertSessionHas('success');

        $log = ActivityLog::where('type', 'BOOKING_CANCELLED')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringContainsString('Budi Petugas', $log->message);

        $this->actingAs($admin)
            ->post(route('admin.cancel', $booking->id))
            ->assertSessionHas('error');
    }

    public function test_assign_driver_blocks_double_assignment_on_same_date_and_slot(): void
    {
        $admin = $this->makeAdmin('Admin Dispatch');
        $slot = ScheduleSlot::create([
            'slot_label' => 'Sesi Konflik '.Str::random(4),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'max_jeeps' => 5,
            'is_active' => true,
        ]);
        $date = now('Asia/Jakarta')->addDays(10)->toDateString();

        $booking1 = $this->makeBooking('DP_PAID', $slot, $date);
        $booking2 = $this->makeBooking('DP_PAID', $slot, $date);

        $driver = Driver::create([
            'full_name' => 'Driver Konflik '.Str::random(4),
            'phone_number' => '081200001111',
            'license_number' => 'SIM-'.Str::random(6),
            'is_active' => true,
        ]);
        $jeep = Jeep::create([
            'plate_number' => 'UJ-'.random_int(100, 999),
            'model_name' => "Jeep Uji ({$driver->full_name})",
            'status' => 'READY',
        ]);

        $this->actingAs($admin)->post(route('admin.assign', $booking1->id), [
            'driver_id' => $driver->id,
            'jeep_id' => $jeep->id,
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.assign', $booking2->id), [
            'driver_id' => $driver->id,
            'jeep_id' => $jeep->id,
        ])->assertSessionHas('error');

        $this->assertFalse(BookingAssignment::where('booking_id', $booking2->id)->exists());
    }

    public function test_auto_assign_avoids_same_jeep_and_driver_in_same_slot(): void
    {
        $slot = ScheduleSlot::create([
            'slot_label' => 'Sesi Auto '.Str::random(4),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'max_jeeps' => 5,
            'is_active' => true,
        ]);
        $date = now('Asia/Jakarta')->addDays(12)->toDateString();

        $booking1 = $this->makeBooking('DP_PAID', $slot, $date);
        $booking2 = $this->makeBooking('DP_PAID', $slot, $date);

        $a1 = BookingAssignmentService::autoAssign($booking1);
        $a2 = BookingAssignmentService::autoAssign($booking2);

        $this->assertNotNull($a1);
        if ($a2) {
            $this->assertNotSame($a1->jeep_id, $a2->jeep_id);
            $this->assertNotSame($a1->driver_id, $a2->driver_id);
        }
    }

    public function test_optimistic_locking_rejects_stale_schedule_package_expense_and_settings(): void
    {
        $admin = $this->makeAdmin('Admin Editor');

        // Schedule
        $slot = ScheduleSlot::create([
            'slot_label' => 'Sesi Lama',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'max_jeeps' => 5,
            'is_active' => true,
        ]);
        $staleSlotTime = $slot->updated_at->copy()->subMinutes(5)->toISOString();
        $this->actingAs($admin)->put(route('admin.schedules.update', $slot->id), [
            'slot_label' => 'Sesi Timpa',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'max_jeeps' => 5,
            'expected_updated_at' => $staleSlotTime,
        ])->assertSessionHas('error');
        $this->assertSame('Sesi Lama', $slot->fresh()->slot_label);

        // Package
        $pkg = Package::create([
            'name' => 'Paket Lama',
            'slug' => 'paket-lama-'.Str::lower(Str::random(6)),
            'price_per_jeep' => 350000,
            'duration_minutes' => 90,
            'description' => 'Awal',
            'is_active' => true,
        ]);
        $stalePkgTime = $pkg->updated_at->copy()->subMinutes(5)->toISOString();
        $this->actingAs($admin)->put(route('admin.packages.update', $pkg->id), [
            'name' => 'Paket Timpa',
            'price_per_jeep' => 400000,
            'duration_minutes' => 90,
            'description' => 'Timpa',
            'expected_updated_at' => $stalePkgTime,
        ])->assertSessionHas('error');
        $this->assertSame('Paket Lama', $pkg->fresh()->name);

        // Expense
        $expense = Expense::create([
            'user_id' => $admin->id,
            'name' => 'BBM Lama',
            'category' => array_key_first(Expense::CATEGORIES),
            'date' => now()->toDateString(),
            'amount' => 100000,
        ]);
        $staleExpTime = $expense->updated_at->copy()->subMinutes(5)->toISOString();
        $this->actingAs($admin)->put(route('admin.expenses.update', $expense->id), [
            'name' => 'BBM Timpa',
            'category' => array_key_first(Expense::CATEGORIES),
            'date' => now()->toDateString(),
            'amount' => 200000,
            'expected_updated_at' => $staleExpTime,
        ])->assertSessionHas('error');
        $this->assertSame('BBM Lama', $expense->fresh()->name);

        // Basecamp Settings (isolated temp file)
        $tmpSettings = sys_get_temp_dir().'/basecamp_test_'.Str::random(8).'.json';
        BasecampService::useSettingsFilePath($tmpSettings);
        try {
            BasecampService::saveSettings(['name' => 'Basecamp Awal']);
            $staleSettingsTime = now()->subMinutes(10)->toISOString();

            $this->actingAs($admin)->post(route('admin.settings.basecamp'), [
                'name' => 'Basecamp Timpa',
                'expected_settings_updated_at' => $staleSettingsTime,
            ])->assertSessionHas('error');

            $this->assertSame('Basecamp Awal', BasecampService::getSettings()['name']);
        } finally {
            BasecampService::useSettingsFilePath(null);
            @unlink($tmpSettings);
        }
    }

    public function test_store_expense_writes_valid_activity_log_with_actor(): void
    {
        $admin = $this->makeAdmin('Admin Keuangan');

        $this->actingAs($admin)->post(route('admin.expenses.store'), [
            'name' => 'Beli Oli Uji',
            'category' => array_key_first(Expense::CATEGORIES),
            'date' => now()->toDateString(),
            'amount' => 75000,
        ])->assertRedirect(route('admin.expenses'));

        $log = ActivityLog::where('title', 'Pengeluaran Dicatat')->orderByDesc('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringContainsString('Beli Oli Uji', $log->message);
    }

    public function test_multi_admin_account_creation_soft_disable_and_guards(): void
    {
        $adminA = $this->makeAdmin('Admin Utama');

        // Cannot disable self
        $this->actingAs($adminA)
            ->post(route('admin.settings.admins.toggle', $adminA->id))
            ->assertSessionHas('error');
        $this->assertTrue((bool) $adminA->fresh()->is_active);

        // Create second admin
        $emailB = 'adminb-'.Str::lower(Str::random(6)).'@wukirsari.test';
        $this->actingAs($adminA)->post(route('admin.settings.admins.store'), [
            'admin_name' => 'Admin Kedua',
            'admin_email' => $emailB,
            'admin_phone' => '081299998888',
            'admin_password' => 'secret123',
            'admin_password_confirmation' => 'secret123',
        ])->assertRedirect(route('admin.settings').'#admin');

        $adminB = User::where('email', $emailB)->firstOrFail();
        $this->assertTrue($adminB->isAdmin());

        // Disable second admin
        $this->actingAs($adminA)
            ->post(route('admin.settings.admins.toggle', $adminB->id))
            ->assertSessionHas('success');
        $this->assertFalse((bool) $adminB->fresh()->is_active);

        // Disabled admin cannot access admin routes
        $this->actingAs($adminB->fresh())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        // Disabled admin cannot login
        $this->post(route('login.post'), [
            'email' => $emailB,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        // Re-enable second admin restores access
        $this->actingAs($adminA)
            ->post(route('admin.settings.admins.toggle', $adminB->id))
            ->assertSessionHas('success');
        $this->assertTrue((bool) $adminB->fresh()->is_active);
    }

    public function test_cannot_disable_last_active_admin_even_from_another_actor(): void
    {
        // Nonaktifkan seluruh admin aktif lain di dalam transaksi test
        User::where('role', 'admin')->update(['is_active' => false]);
        $onlyAdmin = $this->makeAdmin('Admin Terakhir', true);

        // Guard self & last active admin
        $this->actingAs($onlyAdmin)
            ->post(route('admin.settings.admins.toggle', $onlyAdmin->id))
            ->assertSessionHas('error');

        $this->assertTrue((bool) $onlyAdmin->fresh()->is_active);
        $this->assertSame(1, User::where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_admin_online_offline_presence_updates_and_clears_on_logout(): void
    {
        $admin = $this->makeAdmin('Admin Hadir', true);
        $this->assertFalse($admin->isOnline());

        // Mengakses halaman admin memperbarui last_seen_at menjadi Online tanpa mengubah updated_at
        $originalUpdatedAt = $admin->updated_at->getTimestamp();
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
        $admin->refresh();

        $this->assertTrue($admin->isOnline());
        $this->assertSame($originalUpdatedAt, $admin->updated_at->getTimestamp());

        // Logout langsung mengubah status menjadi Offline
        $this->actingAs($admin)->post(route('logout'))->assertRedirect(route('home'));
        $this->assertFalse($admin->fresh()->isOnline());
    }

    public function test_backup_respects_mutex_lock_when_another_admin_runs_maintenance(): void
    {
        $lock = Cache::lock('db-maintenance-lock', 60);
        $this->assertTrue($lock->get());

        try {
            $service = app(SecurityMaintenanceService::class);
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('sedang berjalan oleh admin lain');
            $service->createDatabaseBackup();
        } finally {
            $lock->release();
        }
    }
}
