<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Package;
use App\Models\ScheduleSlot;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class BookingPaymentTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Helper untuk membuat instance booking terisolasi dalam pengujian.
     */
    protected function createIsolatedBooking(array $attributes = []): Booking
    {
        $package = Package::first();
        $slot = ScheduleSlot::first();

        $code = 'WKR-' . strtoupper(Str::random(6));
        $totalAmount = 500000;
        $paymentMode = $attributes['payment_mode'] ?? 'DP';
        $paidAmount = ($paymentMode === 'DP') ? 150000 : $totalAmount;
        $remainingAmount = $totalAmount - $paidAmount;

        $booking = Booking::create(array_merge([
            'booking_code' => $code,
            'customer_name' => 'Wisatawan Uji',
            'customer_phone' => '0812' . rand(10000000, 99999999),
            'customer_email' => 'wisatawan@example.com',
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => date('Y-m-d', strtotime('+3 days')),
            'jeep_quantity' => 1,
            'passenger_count' => 4,
            'arrival_type' => 'self_drive',
            'package_subtotal' => $totalAmount,
            'pickup_fee' => 0,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_mode' => $paymentMode,
            'booking_status' => 'PENDING',
        ], $attributes));

        $allowed = (array) ($this->defaultSession['allowed_booking_codes'] ?? []);
        if (!in_array($booking->booking_code, $allowed, true)) {
            $allowed[] = $booking->booking_code;
        }
        $this->withSession(['allowed_booking_codes' => $allowed]);

        return $booking;
    }

    /**
     * Memverifikasi halaman publik dapat dimuat tanpa error (HTTP 200) serta proteksi halaman terautentikasi.
     */
    public function test_public_pages_load_successfully(): void
    {
        $responseHome = $this->get('/');
        $responseHome->assertStatus(200);

        $responseBooking = $this->get('/booking');
        $responseBooking->assertStatus(200);

        $responseTerms = $this->get('/syarat-ketentuan');
        $responseTerms->assertStatus(200);
        $responseTerms->assertSee('Syarat', false);

        $responsePrivacy = $this->get('/kebijakan-privasi');
        $responsePrivacy->assertStatus(200);
        $responsePrivacy->assertSee('Kebijakan Privasi', false);

        $responseLogin = $this->get('/login');
        $responseLogin->assertStatus(200);

        $responseRegister = $this->get('/register');
        $responseRegister->assertStatus(200);

        // Halaman yang dilindungi autentikasi wajib dialihkan ke login untuk tamu (guest)
        $responseCekTiketGuest = $this->get('/cek-tiket');
        $responseCekTiketGuest->assertRedirect(route('login'));

        $responseAdminGuest = $this->get('/admin');
        $responseAdminGuest->assertRedirect(route('login'));

        // Jika terautentikasi sebagai Admin, halaman dapat dimuat sukses (HTTP 200)
        $admin = \App\Models\User::where('role', 'admin')->first();
        if ($admin) {
            $this->actingAs($admin)->get('/admin')->assertStatus(200);
            $this->actingAs($admin)->get('/cek-tiket')->assertStatus(200);
        }
    }

    /**
     * Memverifikasi pembuatan reservasi dengan validasi kapasitas keamanan (maks 4 orang per jeep).
     */
    public function test_booking_creation_and_auto_jeep_capacity(): void
    {
        $package = Package::first();
        $slot = ScheduleSlot::where('slot_label', 'not like', '%Sunrise%')->first() ?? ScheduleSlot::first();

        $postData = [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => date('Y-m-d', strtotime('+2 days')),
            'passenger_count' => 7, // 7 orang membutuhkan minimal 2 jeep (ceil(7/4) = 2)
            'jeep_quantity' => 1,   // User input 1, controller wajib otomatis menyesuaikan ke 2
            'arrival_type' => 'self_drive',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567899',
            'customer_email' => 'budi@example.com',
            'payment_mode' => 'DP',
        ];

        $response = $this->post('/booking', $postData);
        $response->assertRedirect();

        // Verifikasi data tersimpan di MySQL dengan status PENDING
        $booking = Booking::where('customer_phone', '081234567899')->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals(2, $booking->jeep_quantity); // Otomatis disesuaikan ke 2
        $this->assertEquals('DP', $booking->payment_mode);
        $this->assertEquals('PENDING', $booking->booking_status);
        $this->assertStringStartsWith('WKR-', $booking->booking_code);

        // Verifikasi pengalihan menuju rute pembayaran baru
        $response->assertRedirect(route('booking.payment', $booking->booking_code));

        // Verifikasi halaman pembayaran dapat diakses dan menampilkan ringkasan
        $responsePayment = $this->get(route('booking.payment', $booking->booking_code));
        $responsePayment->assertStatus(200);
        $responsePayment->assertSee('Pembayaran Reservasi');
        $responsePayment->assertSee($booking->booking_code);
    }

    /**
     * Memverifikasi penolakan webhook dengan signature SHA-512 palsu (HTTP 401).
     */
    public function test_midtrans_webhook_rejects_invalid_signature(): void
    {
        $payload = [
            'order_id' => 'WKR-INVALID123',
            'status_code' => '200',
            'gross_amount' => '450000.00',
            'signature_key' => 'FAKE_HASH_SIGNATURE_KEY',
            'transaction_status' => 'settlement',
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(401);
    }

    /**
     * Memverifikasi penolakan webhook jika terjadi ketidakcocokan nominal tagihan (HTTP 400).
     */
    public function test_midtrans_webhook_rejects_nominal_mismatch(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
        ]);

        $orderId = $booking->booking_code;
        $statusCode = '200';
        $mismatchedAmount = '100000.00'; // Tagihan seharusnya 150.000
        $serverKey = config('services.midtrans.server_key');

        $signature = hash('sha512', $orderId . $statusCode . $mismatchedAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $mismatchedAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'TRX-' . time(),
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(400);
        $response->assertJson(['message' => 'Ketidakcocokan nominal transaksi.']);
    }

    /**
     * Memverifikasi idempotensi webhook: notifikasi settlement berulang tidak menduplikasi pembayaran (HTTP 200).
     */
    public function test_midtrans_webhook_handles_duplicate_idempotently(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
        ]);

        $orderId = $booking->booking_code;
        $statusCode = '200';
        $grossAmount = '150000.00';
        $serverKey = config('services.midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'TRX-IDEMPOTENT-' . time(),
        ];

        // Webhook pertama kali
        $response1 = $this->postJson('/webhook/midtrans', $payload);
        $response1->assertStatus(200);

        $paymentCountAfterFirst = Payment::where('booking_id', $booking->id)->count();
        $this->assertEquals(1, $paymentCountAfterFirst);

        // Webhook kedua kali (duplikat)
        $response2 = $this->postJson('/webhook/midtrans', $payload);
        $response2->assertStatus(200);
        $response2->assertJson(['message' => 'Transaksi sudah diselesaikan sebelumnya.']);

        // Verifikasi tidak ada pencatatan pembayaran ganda
        $paymentCountAfterSecond = Payment::where('booking_id', $booking->id)->count();
        $this->assertEquals(1, $paymentCountAfterSecond);
    }

    /**
     * Memverifikasi webhook settlement untuk skema DP memperbarui status booking menjadi DP_PAID.
     */
    public function test_midtrans_webhook_dp_settlement_updates_to_dp_paid(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
        ]);

        $orderId = $booking->booking_code;
        $statusCode = '200';
        $grossAmount = '150000.00';
        $serverKey = config('services.midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'TRX-DP-' . time(),
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('DP_PAID', $booking->booking_status);
        $this->assertEquals(150000, (int) round($booking->paid_amount));
        $this->assertEquals(350000, (int) round($booking->remaining_amount));
    }

    /**
     * Memverifikasi webhook settlement untuk skema FULL memperbarui status booking menjadi FULL_PAID.
     */
    public function test_midtrans_webhook_full_settlement_updates_to_full_paid(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
        ]);

        $orderId = $booking->booking_code;
        $statusCode = '200';
        $grossAmount = '500000.00';
        $serverKey = config('services.midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'TRX-FULL-' . time(),
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('FULL_PAID', $booking->booking_status);
        $this->assertEquals(500000, (int) round($booking->paid_amount));
        $this->assertEquals(0, (int) round($booking->remaining_amount));
    }

    /**
     * Memverifikasi notifikasi kedaluwarsa terlambat tidak membatalkan booking yang sudah sah/lunas.
     */
    public function test_midtrans_webhook_late_expiry_does_not_cancel_settled_booking(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
            'booking_status' => 'FULL_PAID',
        ]);

        // Catat pembayaran sah yang sudah diselesaikan
        $settledRef = 'TRX-SETTLED-' . Str::random(6);
        Payment::create([
            'booking_id' => $booking->id,
            'transaction_ref' => $settledRef,
            'payment_stage' => 'FULL_PAYMENT',
            'gross_amount' => 500000,
            'payment_type' => 'QRIS',
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
        ]);

        // Simulasikan transaksi lama lain yang sempat dibuat namun kedaluwarsa
        $oldPaymentRef = 'TRX-OLD-' . Str::random(6);
        $oldPayment = Payment::create([
            'booking_id' => $booking->id,
            'transaction_ref' => $oldPaymentRef,
            'payment_stage' => 'FULL_PAYMENT',
            'gross_amount' => 500000,
            'payment_type' => 'BCA_VA',
            'payment_status' => 'PENDING',
        ]);

        $orderId = $booking->booking_code . '-TRX-OLD';
        $statusCode = '200';
        $grossAmount = '500000.00';
        $serverKey = config('services.midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'expire',
            'payment_type' => 'bank_transfer',
            'transaction_id' => $oldPaymentRef,
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(200);

        // Verifikasi status booking tetap FULL_PAID dan tidak dibatalkan
        $booking->refresh();
        $this->assertEquals('FULL_PAID', $booking->booking_status);

        // Verifikasi transaksi lama statusnya menjadi EXPIRED
        $oldPayment->refresh();
        $this->assertEquals('EXPIRED', $oldPayment->payment_status);
    }

    /**
     * Memverifikasi AdminController::settleDp mencatat pelunasan tunai secara atomik.
     */
    public function test_admin_settle_dp_records_atomic_cash_payment(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'booking_status' => 'DP_PAID',
        ]);

        // Catat pembayaran DP online awal
        Payment::create([
            'booking_id' => $booking->id,
            'transaction_ref' => 'TRX-DP-ONLINE',
            'payment_stage' => 'DOWN_PAYMENT',
            'payment_type' => 'QRIS',
            'gross_amount' => 150000,
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
        ]);

        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);

        // Admin kasir basecamp melakukan pelunasan sisa tagihan secara tunai
        $response = $this->actingAs($admin)->post(route('admin.settle', $booking->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals('FULL_PAID', $booking->booking_status);
        $this->assertEquals(0, (int) round($booking->remaining_amount));
        $this->assertEquals(500000, (int) round($booking->paid_amount));

        // Verifikasi pencatatan pembayaran tunai di loket basecamp
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'payment_stage' => 'SETTLEMENT',
            'payment_type' => 'CASH_BASECAMP',
            'gross_amount' => 350000,
            'payment_status' => 'SETTLED',
        ]);
    }

    /**
     * Memverifikasi pengamanan akses e-tiket: booking PENDING dilarang mengakses e-tiket.
     */
    public function test_etiket_access_guard_blocks_pending_booking(): void
    {
        $booking = $this->createIsolatedBooking([
            'booking_status' => 'PENDING',
        ]);

        $response = $this->get(route('booking.success', $booking->booking_code));
        // Wajib dialihkan ke halaman pembayaran
        $response->assertRedirect(route('booking.payment', $booking->booking_code));
        $response->assertSessionHas('warning');
    }

    /**
     * Memverifikasi akses e-tiket sah untuk status FULL_PAID dan DP_PAID.
     */
    public function test_etiket_access_guard_allows_valid_paid_bookings(): void
    {
        // 1. Uji Booking FULL_PAID
        $bookingFull = $this->createIsolatedBooking([
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
            'booking_status' => 'FULL_PAID',
        ]);

        Payment::create([
            'booking_id' => $bookingFull->id,
            'transaction_ref' => 'TRX-FULL-VALID',
            'payment_stage' => 'FULL_PAYMENT',
            'gross_amount' => 500000,
            'payment_type' => 'QRIS',
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
        ]);

        $responseFull = $this->get(route('booking.success', $bookingFull->booking_code));
        $responseFull->assertStatus(200);
        $responseFull->assertSee('E-TIKET WISATA RESMI');
        $responseFull->assertSee('LUNAS (100%)');
        $responseFull->assertSee('Konfirmasi ke WhatsApp CS');

        // 2. Uji Booking DP_PAID
        $bookingDp = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'booking_status' => 'DP_PAID',
        ]);

        Payment::create([
            'booking_id' => $bookingDp->id,
            'transaction_ref' => 'TRX-DP-VALID',
            'payment_stage' => 'DOWN_PAYMENT',
            'gross_amount' => 150000,
            'payment_type' => 'QRIS',
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
        ]);

        $responseDp = $this->get(route('booking.success', $bookingDp->booking_code));
        $responseDp->assertStatus(200);
        $responseDp->assertSee('UANG MUKA TERVERIFIKASI (DP)');
        $responseDp->assertSee('350.000'); // Sisa tagihan di basecamp
    }

    /**
     * Memverifikasi endpoint status booking mengembalikan status PENDING dan nominal akurat.
     */
    public function test_booking_status_endpoint_returns_accurate_state(): void
    {
        $booking = $this->createIsolatedBooking();

        $response = $this->getJson(route('booking.status', $booking->booking_code));
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'booking_code' => $booking->booking_code,
            'booking_status' => 'PENDING',
            'payment_mode' => $booking->payment_mode,
        ]);
    }

    /**
     * Memverifikasi endpoint charge menolak metode pembayaran atau nominal yang tidak valid (HTTP 422).
     */
    public function test_payment_charge_endpoint_validates_input(): void
    {
        $booking = $this->createIsolatedBooking([
            'booking_status' => 'PENDING',
            'total_amount' => 500000,
            'payment_mode' => 'DP',
        ]);

        // Uji coba metode tidak didukung
        $responseInvalidMethod = $this->postJson(route('booking.charge', $booking->booking_code), [
            'payment_method' => 'invalid_channel',
        ]);
        $responseInvalidMethod->assertStatus(422);

        // Uji coba nominal DP di bawah batas minimum 30% (30% dari 500.000 = 150.000)
        $responseInvalidAmount = $this->postJson(route('booking.charge', $booking->booking_code), [
            'payment_method' => 'bca_va',
            'custom_amount' => 1000, // Di bawah batas minimum 30%
        ]);
        $responseInvalidAmount->assertStatus(422);
    }

    /**
     * Memverifikasi endpoint active-payment dapat diakses tanpa eror (HTTP 200).
     */
    public function test_active_payment_endpoint_returns_valid_structure(): void
    {
        $booking = $this->createIsolatedBooking();

        $response = $this->getJson(route('booking.active_payment', $booking->booking_code));
        $response->assertStatus(200);
        $this->assertTrue(in_array($response->json('status'), ['success', 'none']));
    }

    /**
     * Memverifikasi Beranda menampilkan katalog paket wisata dan ulasan dari database.
     */
    public function test_beranda_displays_packages_and_reviews_from_database(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertViewHas('packages');
        $response->assertViewHas('reviews');

        $activePackage = Package::where('is_active', true)->first();
        if ($activePackage) {
            $response->assertSee($activePackage->name);
        }
    }

    /**
     * Memverifikasi Dashboard Admin menampilkan statistik omzet dan pelanggan unik.
     */
    public function test_admin_dashboard_statistics_and_access(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first();
        $this->assertNotNull($admin, 'Akun admin wajib tersedia di database');

        $response = $this->actingAs($admin)->get('/admin');
        $response->assertStatus(200);
        $response->assertViewHas('totalRevenue');
        $response->assertViewHas('totalCustomersCount');
        $response->assertViewHas('readyJeepsCount');
        $response->assertViewHas('todayBookingsCount');
    }

    /**
     * Memverifikasi pengguna non-admin (customer) dilarang mengakses portal admin.
     */
    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $customer = \App\Models\User::where('role', 'customer')->first();
        if (!$customer) {
            $customer = \App\Models\User::create([
                'name' => 'Wisatawan Biasa',
                'email' => 'customer_test_' . time() . '@example.com',
                'password' => bcrypt('password'),
                'role' => 'customer',
            ]);
        }

        $response = $this->actingAs($customer)->get('/admin');
        // Pengguna login non-admin harus ditolak dengan HTTP 403
        $response->assertStatus(403);
    }

    /**
     * Memverifikasi perlindungan endpoint admin (GET, mutasi POST, dan AJAX JSON) untuk guest, non-admin, dan admin.
     */
    public function test_admin_endpoints_enforce_authentication_and_admin_role(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'booking_status' => 'DP_PAID',
        ]);

        $customer = \App\Models\User::where('role', '!=', 'admin')->first() ?? \App\Models\User::factory()->create([
            'role' => 'user',
        ]);
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create([
            'role' => 'admin',
        ]);

        // 1. Guest (belum login): web diarahkan ke login, AJAX/JSON mendapat 401 JSON
        $this->get(route('admin.bookings'))->assertRedirect(route('login'));
        $this->post(route('admin.settle', $booking->id))->assertRedirect(route('login'));
        $this->postJson(route('admin.scanner.lookup'), ['token' => $booking->booking_code])
            ->assertStatus(401)
            ->assertJson(['status' => 'error']);
        $this->postJson(route('admin.scanner.settle'), ['booking_id' => $booking->id, 'payment_method' => 'CASH'])
            ->assertStatus(401)
            ->assertJson(['status' => 'error']);

        // 2. User biasa (sudah login non-admin): web mendapat 403, AJAX/JSON mendapat 403 JSON
        $this->actingAs($customer)->get(route('admin.bookings'))->assertStatus(403);
        $this->actingAs($customer)->post(route('admin.settle', $booking->id))->assertStatus(403);
        $this->actingAs($customer)->post(route('admin.cancel', $booking->id))->assertStatus(403);
        $this->actingAs($customer)->postJson(route('admin.scanner.lookup'), ['token' => $booking->booking_code])
            ->assertStatus(403)
            ->assertJson(['status' => 'error']);
        $this->actingAs($customer)->postJson(route('admin.scanner.settle'), ['booking_id' => $booking->id, 'payment_method' => 'CASH'])
            ->assertStatus(403)
            ->assertJson(['status' => 'error']);

        // Pastikan status booking tidak berubah oleh percobaan non-admin
        $booking->refresh();
        $this->assertEquals('DP_PAID', $booking->booking_status);

        // 3. Admin dapat mengakses endpoint & AJAX dengan normal
        $this->actingAs($admin)->get(route('admin.bookings'))->assertStatus(200);
        $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), ['token' => $booking->booking_code])
            ->assertStatus(200)
            ->assertJson(['code' => 'DP_PAID']);
        $this->actingAs($admin)->post(route('admin.cancel', $booking->id))->assertRedirect();

        $booking->refresh();
        $this->assertEquals('CANCELLED', $booking->booking_status);

        // 4. Halaman login tetap dapat diakses tanpa autentikasi
        auth()->logout();
        $this->get(route('login'))->assertStatus(200);
    }

    /**
     * Memverifikasi pemeriksaan kapasitas slot jadwal mencegah overbooking.
     */
    public function test_booking_slot_availability_check(): void
    {
        $slot = ScheduleSlot::first();
        $this->assertNotNull($slot);

        $tripDate = date('Y-m-d', strtotime('+7 days'));
        $available = $slot->isAvailableFor($tripDate, 1);
        $this->assertTrue($available);

        // Jika kuota diminta melebihi kapasitas max_jeeps (misal max_jeeps + 1)
        $excessAvailable = $slot->isAvailableFor($tripDate, $slot->max_jeeps + 5);
        $this->assertFalse($excessAvailable);
    }

    /**
     * Memverifikasi rumus penjemputan: Biaya Pickup = Tarif Pickup Zone x Jumlah Jeep.
     */
    public function test_pickup_fee_calculation_per_jeep_quantity(): void
    {
        $package = Package::first();
        $slot = ScheduleSlot::where('slot_label', 'not like', '%Sunrise%')->first() ?? ScheduleSlot::first();
        $zone = \App\Models\PickupZone::where('additional_fee', '>', 0)->first();

        $postData = [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => date('Y-m-d', strtotime('+4 days')),
            'passenger_count' => 8, // 8 orang = 2 Jeep
            'jeep_quantity' => 2,
            'arrival_type' => 'pickup',
            'pickup_zone_id' => $zone ? $zone->id : null,
            'pickup_address' => 'Hotel Tentrem Yogyakarta',
            'pickup_lat' => -7.77123,
            'pickup_lng' => 110.36789,
            'customer_name' => 'Keluarga Raharja',
            'customer_phone' => '081299998888',
            'customer_email' => 'raharja@example.com',
            'payment_mode' => 'FULL',
        ];

        $response = $this->post('/booking', $postData);
        $response->assertRedirect();

        $booking = Booking::where('customer_phone', '081299998888')->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals(2, $booking->jeep_quantity);

        // Subtotal sewa 2 Jeep
        $expectedSubtotal = $package->price_per_jeep * 2;
        $this->assertEquals($expectedSubtotal, (float) $booking->package_subtotal);

        // Biaya pickup dihitung per jeep jika layanan antar-jemput diaktifkan
        if ($booking->arrival_type === 'pickup') {
            $this->assertGreaterThan(0, (float) $booking->pickup_fee);
            $expectedTotal = $expectedSubtotal + (float) $booking->pickup_fee;
            $this->assertEquals($expectedTotal, (float) $booking->total_amount);
        } else {
            // Ketika fitur antar-jemput dinonaktifkan oleh tim booking, arrival_type default ke self_drive dengan biaya 0
            $this->assertEquals(0, (float) $booking->pickup_fee);
            $this->assertEquals($expectedSubtotal, (float) $booking->total_amount);
        }
    }

    /**
     * Memverifikasi alokasi otomatis Armada Jeep & Driver saat booking lunas / terkonfirmasi.
     */
    public function test_auto_assignment_of_driver_and_jeep_when_booking_paid(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
            'booking_status' => 'PENDING',
        ]);

        $this->assertEquals(0, $booking->assignments()->count());

        $orderId = $booking->booking_code;
        $statusCode = '200';
        $grossAmount = '500000.00';
        $serverKey = config('services.midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'TRX-AUTO-ASSIGN-' . time(),
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('FULL_PAID', $booking->booking_status);

        // Verifikasi sistem otomatis menugaskan driver & jeep
        $assignment = $booking->assignments()->first();
        $this->assertNotNull($assignment, 'Penugasan Driver & Jeep wajib dibuat otomatis oleh sistem saat booking lunas.');
        $this->assertNotNull($assignment->driver_id);
        $this->assertNotNull($assignment->jeep_id);
        $this->assertNotNull($assignment->driver);
        $this->assertNotNull($assignment->jeep);
    }

    /**
     * Memverifikasi admin dapat melakukan override (ganti manual) driver & jeep jika ada request khusus.
     */
    public function test_admin_can_override_driver_and_jeep_assignment(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);

        $booking = $this->createIsolatedBooking([
            'customer_notes' => 'Request driver ramah untuk lansia',
            'booking_status' => 'FULL_PAID',
        ]);

        // Alokasikan otomatis awal
        \App\Services\BookingAssignmentService::autoAssign($booking);
        $this->assertEquals(1, $booking->assignments()->count());

        $newDriver = \App\Models\Driver::where('is_active', true)->orderBy('id', 'desc')->first();

        // Admin hanya perlu memilih driver, armada jeep otomatis dikelola sistem
        $response = $this->actingAs($admin)->post(route('admin.assign', $booking->id), [
            'driver_id' => $newDriver->id,
        ]);

        $response->assertRedirect();

        $booking->refresh();
        $assignment = $booking->assignments()->first();
        $this->assertNotNull($assignment);
        $this->assertNotNull($assignment->jeep_id);
        $this->assertEquals($newDriver->id, $assignment->driver_id);
    }

    /**
     * Memverifikasi admin dapat mengubah jadwal booking (reschedule) saat terjadi bentrok sesi atau cuaca.
     */
    public function test_admin_can_reschedule_booking_to_resolve_conflict(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);

        $slotA = ScheduleSlot::first();
        $slotB = ScheduleSlot::where('id', '!=', $slotA->id)->first() ?? ScheduleSlot::factory()->create([
            'slot_label' => 'Sesi Sore',
            'start_time' => '15:00',
            'end_time' => '17:00',
            'max_jeeps' => 10,
            'is_active' => true,
        ]);

        $booking = $this->createIsolatedBooking([
            'trip_date' => date('Y-m-d', strtotime('+3 days')),
            'slot_id' => $slotA->id,
            'booking_status' => 'FULL_PAID',
        ]);

        $newDate = date('Y-m-d', strtotime('+5 days'));

        $response = $this->actingAs($admin)->post(route('admin.reschedule', $booking->id), [
            'trip_date' => $newDate,
            'slot_id' => $slotB->id,
            'reason' => 'Bentrok Jadwal / Overbooking Sesi',
            'admin_note' => 'Dipindahkan ke hari Jumat sesi sore',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals($newDate, $booking->trip_date->format('Y-m-d'));
        $this->assertEquals($slotB->id, $booking->slot_id);
        $this->assertStringContainsString('Reschedule:', (string) $booking->customer_notes);
        $this->assertStringContainsString('Bentrok Jadwal', (string) $booking->customer_notes);
    }

    /**
     * Memverifikasi endpoint pengecekan kuota sesi jadwal (AJAX) mengembalikan struktur realtime yang valid.
     */
    public function test_admin_slot_availability_endpoint(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);

        $testDate = date('Y-m-d', strtotime('+2 days'));
        $response = $this->actingAs($admin)->getJson(route('admin.slot-availability', ['date' => $testDate]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'date',
            'slots' => [
                '*' => ['id', 'slot_label', 'start_time', 'end_time', 'time_range', 'max_jeeps', 'booked_jeeps', 'remaining_jeeps', 'is_full']
            ]
        ]);
    }

    /**
     * Memverifikasi paket Sunrise Tour DITOLAK jika memilih sesi reguler (selain 04:30 WIB).
     */
    public function test_sunrise_package_cannot_use_regular_slot(): void
    {
        $sunrisePackage = Package::where('slug', 'like', '%sunrise%')->orWhere('name', 'like', '%Sunrise%')->first();
        $regularSlot = ScheduleSlot::where('slot_label', 'not like', '%Sunrise%')->first();

        $postData = [
            'package_id' => $sunrisePackage->id,
            'slot_id' => $regularSlot->id,
            'trip_date' => date('Y-m-d', strtotime('+3 days')),
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => 'Sunrise Tester',
            'customer_phone' => '081299990001',
            'customer_email' => 'sunrise1@example.com',
            'payment_mode' => 'FULL',
        ];

        $response = $this->post('/booking', $postData);
        $response->assertSessionHasErrors('slot_id');
    }

    /**
     * Memverifikasi paket Reguler (Non-Sunrise) DITOLAK jika memilih sesi Sunrise (04:30 WIB).
     */
    public function test_regular_package_cannot_use_sunrise_slot(): void
    {
        $regularPackage = Package::where('slug', 'not like', '%sunrise%')->where('name', 'not like', '%Sunrise%')->first();
        $sunriseSlot = ScheduleSlot::where('slot_label', 'like', '%Sunrise%')->orWhere('start_time', 'like', '04:30%')->first();

        $postData = [
            'package_id' => $regularPackage->id,
            'slot_id' => $sunriseSlot->id,
            'trip_date' => date('Y-m-d', strtotime('+3 days')),
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => 'Reguler Tester',
            'customer_phone' => '081299990002',
            'customer_email' => 'reguler1@example.com',
            'payment_mode' => 'FULL',
        ];

        $response = $this->post('/booking', $postData);
        $response->assertSessionHasErrors('slot_id');
    }

    /**
     * Memverifikasi paket Sunrise dengan sesi 04:30 WIB BERHASIL dipesan.
     */
    public function test_sunrise_package_with_sunrise_slot_succeeds(): void
    {
        $sunrisePackage = Package::where('slug', 'like', '%sunrise%')->orWhere('name', 'like', '%Sunrise%')->first();
        $sunriseSlot = ScheduleSlot::where('slot_label', 'like', '%Sunrise%')->orWhere('start_time', 'like', '04:30%')->first();

        $postData = [
            'package_id' => $sunrisePackage->id,
            'slot_id' => $sunriseSlot->id,
            'trip_date' => date('Y-m-d', strtotime('+5 days')),
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => 'Sunrise Valid Tester',
            'customer_phone' => '081299990003',
            'customer_email' => 'sunriseok@example.com',
            'payment_mode' => 'DP',
        ];

        $response = $this->post('/booking', $postData);
        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $booking = Booking::where('customer_phone', '081299990003')->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals($sunrisePackage->id, $booking->package_id);
        $this->assertEquals($sunriseSlot->id, $booking->slot_id);
    }

    /**
     * Memverifikasi endpoint publik ketersediaan slot jadwal mengembalikan data yang benar.
     */
    public function test_public_slot_availability_endpoint(): void
    {
        $testDate = date('Y-m-d', strtotime('+3 days'));
        $response = $this->getJson(route('booking.slot_availability', ['trip_date' => $testDate, 'jeep_quantity' => 1]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'date',
            'is_today',
            'slots' => [
                '*' => ['id', 'label', 'time', 'is_sunrise', 'remaining', 'max_jeeps', 'passed', 'available']
            ]
        ]);
    }

    /**
     * Memverifikasi admin dapat memperbarui foto & caption galeri beranda.
     */
    public function test_admin_can_update_gallery_settings(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);

        $postData = [
            'gallery_title' => 'Momen Seru Jeep Merapi 2026',
            'gallery_subtitle' => 'Koleksi dokumentasi petualangan wisatawan pilihan.',
            'gallery_caption_1' => 'Aksi Menembus Kali Gendol',
            'gallery_image_1' => 'https://example.com/gallery_test_1.jpg',
            'gallery_caption_2' => 'Panorama Sunrise Merapi',
        ];

        $response = $this->actingAs($admin)->post(route('admin.settings.basecamp'), $postData);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pastikan tersimpan di file konfigurasi dinamis (terisolasi per tes)
        $settingsFile = \App\Services\BasecampService::settingsFilePath();
        $this->assertFileExists($settingsFile);
        $saved = json_decode(file_get_contents($settingsFile), true);
        $this->assertEquals('Momen Seru Jeep Merapi 2026', $saved['gallery_title']);
        $this->assertEquals('Aksi Menembus Kali Gendol', $saved['gallery_caption_1']);
        $this->assertEquals('https://example.com/gallery_test_1.jpg', $saved['gallery_image_1']);

        // Verifikasi beranda menampilkan foto & judul kustom
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Momen Seru Jeep Merapi 2026');
        $homeResponse->assertSee('Aksi Menembus Kali Gendol');
        $homeResponse->assertSee('https://example.com/gallery_test_1.jpg');
    }

    /**
     * Memverifikasi kalkulasi biaya admin otomatis untuk BRI VA (flat Rp 4.000), DANA (1,5%), dan Cash (Rp 0).
     */
    public function test_payment_fee_service_calculates_correct_fees_for_bri_dana_and_cash(): void
    {
        // 1. Skema Lunas: Rp 550.000
        $fullBri = \App\Services\PaymentFeeService::calculate('bri_va', 550000);
        $this->assertEquals(550000, $fullBri['base_amount']);
        $this->assertEquals(4000, $fullBri['admin_fee']);
        $this->assertEquals(554000, $fullBri['total_amount']);

        $fullDana = \App\Services\PaymentFeeService::calculate('dana', 550000);
        $this->assertEquals(550000, $fullDana['base_amount']);
        $this->assertEquals(8250, $fullDana['admin_fee']); // 1.5% dari 550.000 = 8.250
        $this->assertEquals(558250, $fullDana['total_amount']);

        $fullCash = \App\Services\PaymentFeeService::calculate('cash', 550000);
        $this->assertEquals(550000, $fullCash['base_amount']);
        $this->assertEquals(0, $fullCash['admin_fee']);
        $this->assertEquals(550000, $fullCash['total_amount']);

        // 2. Skema DP: Rp 165.000
        $dpBri = \App\Services\PaymentFeeService::calculate('bri_va', 165000);
        $this->assertEquals(165000, $dpBri['base_amount']);
        $this->assertEquals(4000, $dpBri['admin_fee']);
        $this->assertEquals(169000, $dpBri['total_amount']);

        $dpDana = \App\Services\PaymentFeeService::calculate('dana', 165000);
        $this->assertEquals(165000, $dpDana['base_amount']);
        $this->assertEquals(2475, $dpDana['admin_fee']); // 1.5% dari 165.000 = 2.475
        $this->assertEquals(167475, $dpDana['total_amount']);
    }

    /**
     * Memverifikasi halaman pembayaran menampilkan rincian biaya admin sebelum pelanggan membayar.
     */
    public function test_payment_page_renders_admin_fee_breakdown_correctly(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'FULL',
            'total_amount' => 550000,
            'paid_amount' => 550000,
            'remaining_amount' => 0,
        ]);

        $response = $this->get(route('booking.payment', $booking->booking_code));
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Tagihan');
        $response->assertSee('Biaya Layanan');
        $response->assertSee('BRI VA');
        $response->assertSee('4.000'); // Biaya admin BRI VA
        $response->assertSee('554.000'); // Total akhir dengan admin fee
        $response->assertSee('DANA');
        $response->assertSee('DANA 1,5%');
    }

    /**
     * Memverifikasi webhook Midtrans dengan biaya admin memperbarui booking secara akurat berdasarkan base_amount.
     */
    public function test_midtrans_webhook_settlement_with_admin_fee_correctly_credits_base_amount(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
        ]);

        $orderId = $booking->booking_code . '-TRX-TESTFEE';
        $baseAmount = 150000;
        $adminFee = 4000;
        $grossAmount = 154000;

        // Simpan payment record dengan base_amount dan admin_fee
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'transaction_ref' => $orderId,
            'payment_stage' => 'DOWN_PAYMENT',
            'payment_type' => 'bri_va',
            'payment_method' => 'bri_va',
            'base_amount' => $baseAmount,
            'admin_fee' => $adminFee,
            'gross_amount' => $grossAmount,
            'payment_status' => 'PENDING',
        ]);

        $statusCode = '200';
        $serverKey = config('services.midtrans.server_key');
        $validSignature = hash('sha512', $orderId . $statusCode . ((string) $grossAmount . '.00') . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => (string) $grossAmount . '.00',
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'TRX-FEE-' . time(),
        ];

        $response = $this->postJson('/webhook/midtrans', $payload);
        $response->assertStatus(200);

        $booking->refresh();
        $payment->refresh();

        // Payment status menjadi SETTLED dan gross_amount tetap 154.000
        $this->assertEquals('SETTLED', $payment->payment_status);
        $this->assertEquals(154000, (int) round($payment->gross_amount));
        $this->assertEquals(4000, (int) round($payment->admin_fee));
        $this->assertEquals(150000, (int) round($payment->base_amount));

        // Booking status menjadi DP_PAID dan sisa tagihan dihitung berdasarkan base_amount (bukan dikurangi admin fee)
        $this->assertEquals('DP_PAID', $booking->booking_status);
        $this->assertEquals(150000, (int) round($booking->paid_amount));
        $this->assertEquals(350000, (int) round($booking->remaining_amount));

        // Verifikasi halaman success dapat diakses tanpa redirect loop (HTTP 200)
        $successResponse = $this->get(route('booking.success', $booking->booking_code));
        $successResponse->assertStatus(200);
        $successResponse->assertSee($booking->booking_code);
    }

    /**
     * Memverifikasi halaman success memunculkan E-Ticket tanpa redirect loop untuk transaksi FULL_PAID dengan biaya admin.
     */
    public function test_success_page_renders_without_redirect_loop_for_full_paid_with_admin_fee(): void
    {
        $booking = $this->createIsolatedBooking([
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
            'booking_status' => 'FULL_PAID',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'order_id' => $booking->booking_code . '-TRX-FULLFEE',
            'transaction_ref' => 'TRX-FULLFEE-1',
            'payment_stage' => 'FULL_PAYMENT',
            'payment_type' => 'bri_va',
            'payment_method' => 'bri_va',
            'base_amount' => 500000,
            'admin_fee' => 4000,
            'gross_amount' => 504000,
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
        ]);

        $response = $this->get(route('booking.success', $booking->booking_code));
        $response->assertStatus(200);
        $response->assertSee($booking->booking_code);
        $response->assertSee('QR Code Tiket ' . $booking->booking_code);
        $response->assertSee('Tunjukkan QR ini kepada petugas di basecamp.');
    }

    /**
     * Memverifikasi pilihan bayar tunai DP tetap PENDING, belum menerbitkan E-Ticket, dan idempoten saat dikirim ulang.
     */
    public function test_cash_dp_remains_pending_without_etiket_and_prevents_duplicate(): void
    {
        $booking = $this->createIsolatedBooking([
            'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);

        // 1. Kirim pilihan bayar tunai DP
        $res1 = $this->post(route('booking.confirm_cash', $booking->booking_code));
        $res1->assertRedirect(route('booking.payment', $booking->booking_code));

        $booking->refresh();
        $this->assertEquals('PENDING', $booking->booking_status);
        $this->assertEquals(0, $booking->assignments()->count());

        $cashPayments = Payment::where('booking_id', $booking->id)->where('payment_type', 'CASH')->get();
        $this->assertCount(1, $cashPayments);
        $this->assertEquals('PENDING', $cashPayments->first()->payment_status);
        $this->assertNull($cashPayments->first()->paid_at);

        // E-Ticket belum boleh diakses
        $this->get(route('booking.success', $booking->booking_code))
            ->assertRedirect(route('booking.payment', $booking->booking_code));

        // Halaman payment menampilkan status menunggu konfirmasi loket + kode booking
        $this->get(route('booking.payment', $booking->booking_code))
            ->assertStatus(200)
            ->assertSee('BELUM LUNAS — Menunggu Pembayaran di Loket')
            ->assertSee('QR Check-in Kasir Loket')
            ->assertSee($booking->booking_code);

        // 2. Kirim berulang tidak membuat payment ganda
        $res2 = $this->post(route('booking.confirm_cash', $booking->booking_code));
        $res2->assertRedirect(route('booking.payment', $booking->booking_code));
        $this->assertCount(1, Payment::where('booking_id', $booking->id)->where('payment_type', 'CASH')->get());
    }

    /**
     * Memverifikasi pilihan bayar tunai LUNAS tetap PENDING dan belum menerbitkan E-Ticket.
     */
    public function test_cash_full_remains_pending_without_etiket(): void
    {
        $booking = $this->createIsolatedBooking([
            'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);

        $res = $this->post(route('booking.confirm_cash', $booking->booking_code));
        $res->assertRedirect(route('booking.payment', $booking->booking_code));

        $booking->refresh();
        $this->assertEquals('PENDING', $booking->booking_status);
        $this->assertEquals(0, $booking->assignments()->count());

        $payment = Payment::where('booking_id', $booking->id)->where('payment_type', 'CASH')->first();
        $this->assertNotNull($payment);
        $this->assertEquals('PENDING', $payment->payment_status);
        $this->assertNull($payment->paid_at);

        $this->get(route('booking.success', $booking->booking_code))
            ->assertRedirect(route('booking.payment', $booking->booking_code));
    }

    /**
     * Memverifikasi admin dapat mengonfirmasi tunai DP lalu melunasinya via QR Scanner.
     */
    public function test_admin_confirms_cash_dp_then_settles_via_scanner(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);
        $booking = $this->createIsolatedBooking([
            'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);

        $this->post(route('booking.confirm_cash', $booking->booking_code));

        // Admin konfirmasi DP di loket
        $this->actingAs($admin)->post(route('admin.confirm_cash', $booking->id))->assertRedirect();

        $booking->refresh();
        $this->assertEquals('DP_PAID', $booking->booking_status);
        $this->assertEquals(150000, (int) round($booking->paid_amount));
        $this->assertEquals(350000, (int) round($booking->remaining_amount));
        $this->assertGreaterThanOrEqual(1, $booking->assignments()->count());

        // E-Ticket DP & QR tersedia
        $this->get(route('booking.success', $booking->booking_code))
            ->assertStatus(200)
            ->assertSee($booking->booking_code)
            ->assertSee('QR Code Tiket ' . $booking->booking_code)
            ->assertSee('Tunjukkan QR ini kepada petugas di basecamp.');

        // Pelunasan melalui QR Scanner admin
        $lookup = $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), [
            'token' => route('ticket.show', $booking->booking_code),
        ]);
        $lookup->assertStatus(200)->assertJson(['code' => 'DP_PAID']);

        $settle = $this->actingAs($admin)->postJson(route('admin.scanner.settle'), [
            'booking_id' => $booking->id,
            'payment_method' => 'CASH',
        ]);
        $settle->assertStatus(200)->assertJson(['status' => 'success']);

        $booking->refresh();
        $this->assertEquals('FULL_PAID', $booking->booking_status);
        $this->assertEquals(0, (int) round($booking->remaining_amount));
    }

    /**
     * Memverifikasi admin dapat mengonfirmasi tunai LUNAS sehingga status FULL_PAID dan E-Ticket tersedia.
     */
    public function test_admin_confirms_cash_full_and_issues_full_paid_etiket(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);
        $booking = $this->createIsolatedBooking([
            'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'payment_mode' => 'FULL',
            'total_amount' => 500000,
            'paid_amount' => 500000,
            'remaining_amount' => 0,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);

        $this->post(route('booking.confirm_cash', $booking->booking_code));
        $this->actingAs($admin)->post(route('admin.confirm_cash', $booking->id))->assertRedirect();

        $booking->refresh();
        $this->assertEquals('FULL_PAID', $booking->booking_status);
        $this->assertEquals(0, (int) round($booking->remaining_amount));

        $this->get(route('booking.success', $booking->booking_code))
            ->assertStatus(200)
            ->assertSee('Pembayaran Berhasil')
            ->assertSee($booking->booking_code);
    }

    /**
     * Memverifikasi kuota tertahan sebelum batas waktu tunai, dilepas setelah lewat batas waktu, dan online tetap 30 menit.
     */
    public function test_cash_quota_lock_expiry_and_online_30min_lock(): void
    {
        $slot = ScheduleSlot::where('slot_label', 'not like', '%Sunrise%')->first() ?? ScheduleSlot::first();
        $package = Package::where('slug', 'not like', '%sunrise%')->where('name', 'not like', '%Sunrise%')->first() ?? Package::first();
        $tripDate = now('Asia/Jakarta')->addDay()->format('Y-m-d');

        $baselineBooked = \App\Services\SlotAvailabilityService::getBookedJeeps($slot->id, $tripDate);

        // 1. Booking baru memakai batas waktu online 30 menit
        $this->post('/booking', [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => $tripDate,
            'passenger_count' => 4,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => 'Online Lock Tester',
            'customer_phone' => '081234561111',
            'customer_email' => 'online_lock@example.com',
            'payment_mode' => 'FULL',
        ])->assertRedirect();

        $onlineBooking = Booking::where('customer_phone', '081234561111')->latest()->first();
        $this->assertNotNull($onlineBooking->lock_expires_at);
        $diffMinutes = now('Asia/Jakarta')->diffInMinutes($onlineBooking->lock_expires_at, false);
        $this->assertGreaterThanOrEqual(28, $diffMinutes);
        $this->assertLessThanOrEqual(31, $diffMinutes);

        // 2. Pilih bayar tunai -> lock_expires_at menjadi 30 menit sebelum jadwal trip dan kuota tetap tertahan
        $this->post(route('booking.confirm_cash', $onlineBooking->booking_code));
        $onlineBooking->refresh();

        $expectedCashDeadline = \Illuminate\Support\Carbon::parse($tripDate . ' ' . $slot->start_time, 'Asia/Jakarta')->subMinutes(30);
        $this->assertEquals($expectedCashDeadline->format('Y-m-d H:i'), $onlineBooking->lock_expires_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertEquals($baselineBooked + 1, \App\Services\SlotAvailabilityService::getBookedJeeps($slot->id, $tripDate));

        // 3. Simulasikan batas waktu tunai terlewati -> kuota dilepas dan status menjadi CANCELLED/EXPIRED
        $onlineBooking->update(['lock_expires_at' => now('Asia/Jakarta')->subMinute()]);
        $this->assertEquals($baselineBooked, \App\Services\SlotAvailabilityService::getBookedJeeps($slot->id, $tripDate));

        $statusRes = $this->getJson(route('booking.status', $onlineBooking->booking_code));
        $statusRes->assertStatus(200)->assertJson(['booking_status' => 'CANCELLED']);

        $onlineBooking->refresh();
        $this->assertEquals('CANCELLED', $onlineBooking->booking_status);
        $this->assertEquals('EXPIRED', Payment::where('booking_id', $onlineBooking->id)->first()->payment_status);
    }

    /**
     * Memverifikasi perpindahan dari CASH PENDING ke BRI VA dan DANA (Midtrans) menandai CASH EXPIRED dan menyelaraskan lock_expires_at.
     */
    public function test_switch_from_cash_pending_to_bri_va_and_dana_syncs_expiry_and_preserves_on_failure(): void
    {
        foreach (['bri_va', 'dana'] as $method) {
            $booking = $this->createIsolatedBooking([
                'trip_date' => now('Asia/Jakarta')->addDay()->format('Y-m-d'),
                'payment_mode' => 'DP',
                'total_amount' => 500000,
                'paid_amount' => 150000,
                'remaining_amount' => 350000,
                'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
            ]);

            // 1. Pilih tunai terlebih dahulu (CASH PENDING)
            $this->post(route('booking.confirm_cash', $booking->booking_code));
            $booking->refresh();
            $originalCashDeadline = $booking->lock_expires_at->copy();

            $cashPayment = Payment::where('booking_id', $booking->id)->where('payment_type', 'CASH')->first();
            $this->assertNotNull($cashPayment);
            $this->assertEquals('PENDING', $cashPayment->payment_status);

            // 2. Jika request Midtrans gagal, CASH PENDING dan lock_expires_at tidak berubah
            $failingService = new class extends \App\Services\MidtransCoreApiService {
                protected function executeMidtransCharge(array $payload)
                {
                    throw new \RuntimeException('Simulated Midtrans network failure');
                }
            };
            $this->app->instance(\App\Services\MidtransCoreApiService::class, $failingService);

            $failRes = $this->postJson(route('booking.charge', $booking->booking_code), [
                'payment_method' => $method,
            ]);
            $failRes->assertStatus(500);

            $cashPayment->refresh();
            $booking->refresh();
            $this->assertEquals('PENDING', $cashPayment->payment_status);
            $this->assertEquals($originalCashDeadline->format('Y-m-d H:i:s'), $booking->lock_expires_at->format('Y-m-d H:i:s'));

            // 3. Jika request Midtrans sukses, CASH PENDING -> EXPIRED & lock_expires_at = Payment.expires_at
            $midtransExpiry = now('Asia/Jakarta')->addMinutes(30)->format('Y-m-d H:i:s');
            $successService = new class($midtransExpiry, $method) extends \App\Services\MidtransCoreApiService {
                public function __construct(private string $expiry, private string $method)
                {
                    parent::__construct();
                }

                protected function executeMidtransCharge(array $payload)
                {
                    return (object) [
                        'transaction_id' => 'MID-TRX-' . strtoupper($this->method),
                        'transaction_status' => 'pending',
                        'expiry_time' => $this->expiry,
                        'va_numbers' => $this->method === 'bri_va' ? [(object) ['bank' => 'bri', 'va_number' => '1234567890']] : [],
                        'qr_string' => $this->method === 'dana' ? 'QR-DANA-DUMMY' : null,
                    ];
                }
            };
            $this->app->instance(\App\Services\MidtransCoreApiService::class, $successService);

            $okRes = $this->postJson(route('booking.charge', $booking->booking_code), [
                'payment_method' => $method,
            ]);
            $okRes->assertStatus(201)->assertJson(['status' => 'success']);

            $cashPayment->refresh();
            $booking->refresh();
            $onlinePayment = Payment::where('booking_id', $booking->id)
                ->where('payment_method', $method)
                ->where('payment_status', 'PENDING')
                ->first();

            $this->assertEquals('EXPIRED', $cashPayment->payment_status);
            $this->assertNotNull($onlinePayment);
            $this->assertEquals('PENDING', $booking->booking_status);
            $this->assertEquals($onlinePayment->expires_at->format('Y-m-d H:i:s'), $booking->lock_expires_at->format('Y-m-d H:i:s'));
        }
    }

    /**
     * Memverifikasi validasi input Prioritas 5: kapasitas booking, tanggal, jadwal waktu, dan scanner QR.
     */
    public function test_priority_5_input_validations(): void
    {
        $package = Package::where('slug', 'not like', '%sunrise%')->first() ?? Package::first();
        $slot = ScheduleSlot::where('is_active', true)->where('start_time', '!=', '04:30:00')->first() ?? ScheduleSlot::first();
        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::factory()->create(['role' => 'admin']);
        $futureDate = now('Asia/Jakarta')->addDays(5)->format('Y-m-d');

        // 1. Validasi kapasitas booking (tolak ekstrem & child > passenger, tetap dukung 5 orang dgn anak = 1 jeep)
        $this->post(route('booking.store'), [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => $futureDate,
            'passenger_count' => 999,
            'customer_name' => 'Test Ekstrem',
            'customer_phone' => '081234567890',
        ])->assertSessionHasErrors('passenger_count');

        $this->post(route('booking.store'), [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => $futureDate,
            'passenger_count' => 4,
            'child_count' => 5,
            'customer_name' => 'Test Anak Berlebih',
            'customer_phone' => '081234567890',
        ])->assertSessionHasErrors('child_count');

        $this->post(route('booking.store'), [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => $futureDate,
            'passenger_count' => 4,
            'jeep_quantity' => 51,
            'customer_name' => 'Test Jeep Ekstrem',
            'customer_phone' => '081234567890',
        ])->assertSessionHasErrors('jeep_quantity');

        // 2. Validasi tanggal pada cek slot, daftar booking, laporan, dan ekspor CSV
        $this->getJson(route('booking.slot_availability', ['trip_date' => 'invalid-date']))->assertStatus(422);
        $this->actingAs($admin)->getJson(route('admin.slot-availability', ['date' => '2026-99-99']))->assertStatus(422);
        $this->actingAs($admin)->get(route('admin.bookings', ['trip_date' => 'bukan-tanggal']))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.reports', ['period' => 'daily', 'date' => 'invalid']))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.reports', ['period' => 'custom', 'start_date' => 'abc', 'end_date' => 'xyz']))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.reports.csv', ['tab' => 'laba_rugi', 'period' => 'daily', 'date' => 'invalid']))->assertStatus(200);

        // 3. Validasi jadwal (format jam & lintas tengah malam)
        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'slot_label' => 'Sesi Invalid',
            'start_time' => '25:00',
            'end_time' => 'abc',
        ])->assertSessionHasErrors(['start_time', 'end_time']);

        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'slot_label' => 'Sesi Nol Menit',
            'start_time' => '08:00',
            'end_time' => '08:00',
        ])->assertSessionHasErrors('end_time');

        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'slot_label' => 'Sesi Lintas Tengah Malam',
            'start_time' => '23:00',
            'end_time' => '01:00',
        ])->assertSessionHasNoErrors();

        // 4. Validasi scanner QR (panjang & karakter token)
        $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), [
            'token' => str_repeat('A', 501),
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), [
            'token' => 'INVALID TOKEN WITH SPACE & <script>',
        ])->assertStatus(422);

        $booking = $this->createIsolatedBooking([
            'booking_status' => 'DP_PAID',
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
        ]);

        $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), [
            'token' => $booking->qr_token,
        ])->assertStatus(200)->assertJson(['status' => 'success', 'code' => 'DP_PAID']);

        $this->actingAs($admin)->postJson(route('admin.scanner.lookup'), [
            'token' => url('/tiket?code=' . $booking->booking_code),
        ])->assertStatus(200)->assertJson(['status' => 'success', 'code' => 'DP_PAID']);
    }

    /**
     * Memverifikasi validasi server nomor WhatsApp pada POST /booking:
     * menolak nomor berhuruf/pendek/salah format serta menerima nomor valid dengan old input saat gagal.
     */
    public function test_booking_store_validates_whatsapp_phone_number_format(): void
    {
        $package = Package::where('slug', 'not like', '%sunrise%')->first() ?? Package::first();
        $slot = ScheduleSlot::where('is_active', true)->where('start_time', '!=', '04:30:00')->first() ?? ScheduleSlot::first();
        $futureDate = now('Asia/Jakarta')->addDays(6)->format('Y-m-d');

        foreach (['08224i4u2dgds444', '123', 'abc'] as $invalidPhone) {
            $resp = $this->from(route('booking.create'))->post(route('booking.store'), [
                'package_id' => $package->id,
                'slot_id' => $slot->id,
                'trip_date' => $futureDate,
                'passenger_count' => 2,
                'jeep_quantity' => 1,
                'arrival_type' => 'self_drive',
                'customer_name' => 'Test Invalid WA',
                'customer_phone' => $invalidPhone,
                'payment_mode' => 'DP',
            ]);

            $resp->assertRedirect(route('booking.create'));
            $resp->assertSessionHasErrors('customer_phone');
            $this->assertSame($invalidPhone, session()->getOldInput('customer_phone'));
            $this->assertDatabaseMissing('bookings', [
                'customer_name' => 'Test Invalid WA',
                'customer_phone' => $invalidPhone,
            ]);
        }

        $okResp = $this->post(route('booking.store'), [
            'package_id' => $package->id,
            'slot_id' => $slot->id,
            'trip_date' => $futureDate,
            'passenger_count' => 2,
            'jeep_quantity' => 1,
            'arrival_type' => 'self_drive',
            'customer_name' => 'Test Valid WA',
            'customer_phone' => '081234567890',
            'customer_email' => 'validwa@example.com',
            'payment_mode' => 'DP',
        ]);

        $okResp->assertRedirect();
        $okResp->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'customer_name' => 'Test Valid WA',
            'customer_phone' => '081234567890',
        ]);
    }

    /**
     * Memverifikasi tampilan halaman pembayaran setelah nomor VA terbit dan saat VA kedaluwarsa.
     */
    public function test_payment_page_displays_issued_va_and_expired_va_states(): void
    {
        $bookingActive = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(25),
        ]);

        Payment::create([
            'booking_id' => $bookingActive->id,
            'order_id' => null,
            'transaction_ref' => 'TRX-VA-ACTIVE-' . Str::random(6),
            'payment_stage' => 'DOWN_PAYMENT',
            'payment_type' => 'bri_va',
            'payment_method' => 'bri_va',
            'va_number' => '8880812345678901',
            'base_amount' => 150000,
            'admin_fee' => 4000,
            'gross_amount' => 154000,
            'payment_status' => 'PENDING',
            'expires_at' => now('Asia/Jakarta')->addMinutes(25),
        ]);

        $responseActive = $this->get(route('booking.payment', $bookingActive->booking_code));
        $responseActive->assertStatus(200);
        $activeHtml = $responseActive->getContent();

        $activeAutoCount = substr_count($activeHtml, 'diperbarui otomatis setelah pembayaran diterima')
            + substr_count($activeHtml, 'aktif otomatis setelah pembayaran diterima');
        $this->assertSame(1, $activeAutoCount);

        $responseActive->assertDontSee('Klik tombol Terbitkan', false);
        $responseActive->assertSee('8880 8123 4567 8901');
        $responseActive->assertSee('data-copy="8880812345678901"', false);
        $responseActive->assertSee('Sisa waktu pembayaran');

        $bookingExpired = $this->createIsolatedBooking([
            'payment_mode' => 'DP',
            'total_amount' => 500000,
            'paid_amount' => 150000,
            'remaining_amount' => 350000,
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(10),
        ]);

        Payment::create([
            'booking_id' => $bookingExpired->id,
            'order_id' => null,
            'transaction_ref' => 'TRX-VA-EXPIRED-' . Str::random(6),
            'payment_stage' => 'DOWN_PAYMENT',
            'payment_type' => 'bri_va',
            'payment_method' => 'bri_va',
            'va_number' => '8880899988887777',
            'base_amount' => 150000,
            'admin_fee' => 4000,
            'gross_amount' => 154000,
            'payment_status' => 'EXPIRED',
            'expires_at' => now('Asia/Jakarta')->subMinutes(5),
        ]);

        $responseExpired = $this->get(route('booking.payment', $bookingExpired->booking_code));
        $responseExpired->assertStatus(200);
        $expiredHtml = $responseExpired->getContent();

        $expiredAutoCount = substr_count($expiredHtml, 'diperbarui otomatis setelah pembayaran diterima')
            + substr_count($expiredHtml, 'aktif otomatis setelah pembayaran diterima');
        $this->assertSame(1, $expiredAutoCount);

        $responseExpired->assertDontSee('Klik tombol Terbitkan', false);
        $responseExpired->assertSee('8880 8999 8888 7777');
        $responseExpired->assertSee('data-copy="8880899988887777"', false);
        $responseExpired->assertSee('Waktu pembayaran habis');
        $responseExpired->assertSee('Pilih Metode Lain');
        $this->assertMatchesRegularExpression('/<button[^>]*id="btnCopyBriVa"[^>]*disabled/', $expiredHtml);
    }

    /**
     * Memverifikasi akses pembayaran dengan lock_expires_at kedaluwarsa mengalihkan ke /booking dengan flash info alert.
     */
    public function test_expired_lock_redirects_to_booking_with_info_alert(): void
    {
        $booking = $this->createIsolatedBooking([
            'booking_status' => 'PENDING',
            'lock_expires_at' => now('Asia/Jakarta')->subMinutes(5),
        ]);

        $response = $this->followingRedirects()->get(route('booking.payment', $booking->booking_code));
        $response->assertStatus(200);
        $response->assertSee('Waktu pemesanan sudah habis. Silakan buat pesanan baru.');

        $rawRedirect = $this->createIsolatedBooking([
            'booking_status' => 'PENDING',
            'lock_expires_at' => now('Asia/Jakarta')->subMinutes(5),
        ]);
        $this->get(route('booking.payment', $rawRedirect->booking_code))
            ->assertRedirect(route('booking.create'))
            ->assertSessionHas('info', 'Waktu pemesanan sudah habis. Silakan buat pesanan baru.');
    }

    /**
     * Memverifikasi kegagalan gateway pembayaran mengembalikan pesan ramah tanpa detail teknis,
     * mencatat error di log server, serta halaman sukses tidak memuat warna #022C22 / emerald-950.
     */
    public function test_charge_failure_returns_friendly_message_logs_error_and_success_page_has_no_022c22(): void
    {
        \Illuminate\Support\Facades\Log::spy();

        $booking = $this->createIsolatedBooking([
            'booking_status' => 'PENDING',
            'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
        ]);

        $this->mock(\App\Services\MidtransCoreApiService::class, function ($mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->andThrow(new \RuntimeException('Gateway Midtrans HTTP 502 Bad Gateway: SECRET_INTERNAL_DETAIL'));
        });

        $response = $this->postJson(route('booking.charge', $booking->booking_code), [
            'payment_method' => 'bri_va',
        ]);

        $response->assertStatus(500);
        $response->assertJson(['status' => 'error']);
        $message = (string) $response->json('message');
        $this->assertStringContainsString('Pembayaran belum bisa diproses. Silakan coba lagi, pilih metode lain, atau hubungi basecamp', $message);
        $this->assertStringNotContainsString('SECRET_INTERNAL_DETAIL', $message);
        $this->assertStringNotContainsString('502', $message);
        $this->assertStringNotContainsString('Midtrans', $message);

        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')
            ->withArgs(function ($logMsg) use ($booking) {
                return str_contains($logMsg, $booking->booking_code)
                    && str_contains($logMsg, 'SECRET_INTERNAL_DETAIL');
            })
            ->once();

        $paidBooking = $this->createIsolatedBooking([
            'booking_status' => 'FULL_PAID',
            'payment_mode' => 'FULL',
            'paid_amount' => 500000,
            'remaining_amount' => 0,
        ]);
        Payment::create([
            'booking_id' => $paidBooking->id,
            'transaction_ref' => 'TRX-SUCC-' . Str::random(6),
            'payment_stage' => 'FULL_PAYMENT',
            'payment_type' => 'bri_va',
            'gross_amount' => 500000,
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
        ]);

        $successResp = $this->get(route('booking.success', $paidBooking->booking_code));
        $successResp->assertStatus(200);
        $successResp->assertDontSee('#022C22', false);
        $successResp->assertDontSee('emerald-950', false);
    }
}
