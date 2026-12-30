<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Jeep;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ScheduleSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan master data (paket, slot, armada, driver, user) tersedia
        $this->call(DatabaseSeeder::class);

        $packages = Package::all()->keyBy('slug');
        $slots = ScheduleSlot::all();
        $sunriseSlot = $slots->first(fn ($s) => str_contains(strtolower($s->slot_label), 'sunrise')) ?? $slots->first();
        $regularSlots = $slots->filter(fn ($s) => ! str_contains(strtolower($s->slot_label), 'sunrise'))->values();
        if ($regularSlots->isEmpty()) {
            $regularSlots = $slots->values();
        }

        $readyJeeps = Jeep::where('status', 'READY')->get()->values();
        $activeDrivers = Driver::where('is_active', true)->get()->values();
        $adminUser = User::where('role', 'admin')->first();

        $demoBookings = [
            // --- PENDING (3) ---
            ['code' => 'WKR-DM101', 'name' => 'Budi Santoso', 'phone' => '089876543210', 'email' => 'user@gmail.com', 'slug' => 'short-trip', 'pax' => 4, 'days' => 2, 'mode' => 'FULL', 'status' => 'PENDING', 'notes' => 'Mohon siapkan spot foto Kali Gendol'],
            ['code' => 'WKR-DM102', 'name' => 'Nadia Kusuma', 'phone' => '081234001102', 'email' => 'nadia.kusuma@gmail.com', 'slug' => 'medium-trip-a', 'pax' => 3, 'days' => 3, 'mode' => 'DP', 'status' => 'PENDING', 'notes' => null],
            ['code' => 'WKR-DM103', 'name' => 'Hendra Wijaya', 'phone' => '081345001103', 'email' => 'hendra.wijaya@gmail.com', 'slug' => 'sunrise-trip', 'pax' => 6, 'days' => 4, 'mode' => 'FULL', 'status' => 'PENDING', 'notes' => 'Bawa jaket tambahan'],

            // --- WAITING_CONFIRMATION (3) ---
            ['code' => 'WKR-DM104', 'name' => 'Putri Maharani', 'phone' => '081234001104', 'email' => 'putri.maharani@gmail.com', 'slug' => 'long-trip', 'pax' => 4, 'days' => 1, 'mode' => 'FULL', 'status' => 'WAITING_CONFIRMATION', 'notes' => 'Bayar tunai di loket basecamp'],
            ['code' => 'WKR-DM105', 'name' => 'Agus Setiawan', 'phone' => '081234001105', 'email' => 'agus.setiawan@gmail.com', 'slug' => 'medium-trip-b', 'pax' => 7, 'days' => 2, 'mode' => 'DP', 'status' => 'WAITING_CONFIRMATION', 'notes' => 'Rombongan keluarga dari Solo'],
            ['code' => 'WKR-DM106', 'name' => 'Ratna Sari', 'phone' => '081234001106', 'email' => 'ratna.sari@gmail.com', 'slug' => 'short-trip', 'pax' => 2, 'days' => 5, 'mode' => 'FULL', 'status' => 'WAITING_CONFIRMATION', 'notes' => null],

            // --- DP_PAID (5) ---
            ['code' => 'WKR-DM107', 'name' => 'Budi Santoso', 'phone' => '089876543210', 'email' => 'user@gmail.com', 'slug' => 'medium-trip-a', 'pax' => 4, 'days' => 1, 'mode' => 'DP', 'status' => 'DP_PAID', 'notes' => 'Pelunasan di loket pagi'],
            ['code' => 'WKR-DM108', 'name' => 'Fajar Nugroho', 'phone' => '081234001108', 'email' => 'fajar.nugroho@gmail.com', 'slug' => 'sunrise-trip', 'pax' => 4, 'days' => 1, 'mode' => 'DP', 'status' => 'DP_PAID', 'notes' => 'Berangkat tepat 04.30 WIB'],
            ['code' => 'WKR-DM109', 'name' => 'Bagus Prakoso', 'phone' => '081234001109', 'email' => 'bagus.prakoso@gmail.com', 'slug' => 'long-trip', 'pax' => 8, 'days' => 2, 'mode' => 'DP', 'status' => 'DP_PAID', 'notes' => 'Butuh 2 unit jeep beriringan'],
            ['code' => 'WKR-DM110', 'name' => 'Intan Permata', 'phone' => '081234001110', 'email' => 'intan.permata@gmail.com', 'slug' => 'short-trip', 'pax' => 3, 'days' => 0, 'mode' => 'DP', 'status' => 'DP_PAID', 'notes' => 'Tiba di basecamp pukul 07.45'],
            ['code' => 'WKR-DM111', 'name' => 'Dimas Saputra', 'phone' => '081234001111', 'email' => 'dimas.saputra@gmail.com', 'slug' => 'medium-trip-b', 'pax' => 4, 'days' => 3, 'mode' => 'DP', 'status' => 'DP_PAID', 'notes' => null],

            // --- FULL_PAID (6) ---
            ['code' => 'WKR-DM112', 'name' => 'Budi Santoso', 'phone' => '089876543210', 'email' => 'user@gmail.com', 'slug' => 'sunrise-trip', 'pax' => 4, 'days' => 2, 'mode' => 'FULL', 'status' => 'FULL_PAID', 'notes' => 'E-tiket sudah siap'],
            ['code' => 'WKR-DM113', 'name' => 'Wulan Dari', 'phone' => '081234001113', 'email' => 'wulan.dari@gmail.com', 'slug' => 'short-trip', 'pax' => 4, 'days' => 0, 'mode' => 'FULL', 'status' => 'FULL_PAID', 'notes' => null],
            ['code' => 'WKR-DM114', 'name' => 'Eko Prasetyo', 'phone' => '081234001114', 'email' => 'eko.prasetyo@gmail.com', 'slug' => 'long-trip', 'pax' => 10, 'days' => 1, 'mode' => 'FULL', 'status' => 'FULL_PAID', 'notes' => 'Rombongan kantor 3 jeep'],
            ['code' => 'WKR-DM115', 'name' => 'Maya Anggraini', 'phone' => '081234001115', 'email' => 'maya.anggraini@gmail.com', 'slug' => 'medium-trip-a', 'pax' => 4, 'days' => 0, 'mode' => 'FULL', 'status' => 'FULL_PAID', 'notes' => null],
            ['code' => 'WKR-DM116', 'name' => 'Yoga Aditya', 'phone' => '081234001116', 'email' => 'yoga.aditya@gmail.com', 'slug' => 'short-trip', 'pax' => 2, 'days' => -1, 'mode' => 'FULL', 'status' => 'FULL_PAID', 'notes' => null],
            ['code' => 'WKR-DM117', 'name' => 'Tania Putri', 'phone' => '081234001117', 'email' => 'tania.putri@gmail.com', 'slug' => 'medium-trip-b', 'pax' => 4, 'days' => -2, 'mode' => 'FULL', 'status' => 'FULL_PAID', 'notes' => null],

            // --- COMPLETED (5) ---
            ['code' => 'WKR-DM118', 'name' => 'Andi Pratama', 'phone' => '081299887766', 'email' => 'andi.pratama@gmail.com', 'slug' => 'medium-trip-a', 'pax' => 4, 'days' => -3, 'mode' => 'FULL', 'status' => 'COMPLETED', 'notes' => null],
            ['code' => 'WKR-DM119', 'name' => 'Siti Nurhaliza', 'phone' => '081322334455', 'email' => 'siti.nurhaliza@gmail.com', 'slug' => 'sunrise-trip', 'pax' => 4, 'days' => -5, 'mode' => 'FULL', 'status' => 'COMPLETED', 'notes' => null],
            ['code' => 'WKR-DM120', 'name' => 'Rizky Maulana', 'phone' => '081544556677', 'email' => 'rizky.maulana@gmail.com', 'slug' => 'long-trip', 'pax' => 8, 'days' => -7, 'mode' => 'FULL', 'status' => 'COMPLETED', 'notes' => null],
            ['code' => 'WKR-DM121', 'name' => 'Dewi Lestari', 'phone' => '081788990011', 'email' => 'dewi.lestari@gmail.com', 'slug' => 'short-trip', 'pax' => 4, 'days' => -10, 'mode' => 'DP', 'status' => 'COMPLETED', 'notes' => null],
            ['code' => 'WKR-DM122', 'name' => 'Ilham Ramadhan', 'phone' => '081234001122', 'email' => 'ilham.ramadhan@gmail.com', 'slug' => 'medium-trip-b', 'pax' => 4, 'days' => -12, 'mode' => 'FULL', 'status' => 'COMPLETED', 'notes' => null],

            // --- CANCELLED (2) ---
            ['code' => 'WKR-DM123', 'name' => 'Citra Kirana', 'phone' => '081234001123', 'email' => 'citra.kirana@gmail.com', 'slug' => 'short-trip', 'pax' => 4, 'days' => -4, 'mode' => 'FULL', 'status' => 'CANCELLED', 'notes' => 'Batal karena perubahan jadwal kereta'],
            ['code' => 'WKR-DM124', 'name' => 'Galih Permana', 'phone' => '081234001124', 'email' => 'galih.permana@gmail.com', 'slug' => 'sunrise-trip', 'pax' => 3, 'days' => -6, 'mode' => 'DP', 'status' => 'CANCELLED', 'notes' => 'Kadaluarsa belum dibayar'],
        ];

        foreach ($demoBookings as $idx => $item) {
            $pkg = $packages[$item['slug']] ?? $packages->first();
            $isSunrise = $item['slug'] === 'sunrise-trip';
            $slot = $isSunrise ? $sunriseSlot : $regularSlots[$idx % $regularSlots->count()];

            $jeepQty = (int) ceil($item['pax'] / 4);
            $totalAmount = (float) ($pkg->price_per_jeep * $jeepQty);

            if ($item['status'] === 'PENDING' || $item['status'] === 'WAITING_CONFIRMATION' || $item['status'] === 'CANCELLED') {
                $paidAmount = $item['mode'] === 'DP' ? round($totalAmount * 0.30) : $totalAmount;
                $remainingAmount = $totalAmount - $paidAmount;
            } elseif ($item['status'] === 'DP_PAID') {
                $paidAmount = round($totalAmount * 0.30);
                $remainingAmount = $totalAmount - $paidAmount;
            } else {
                $paidAmount = $totalAmount;
                $remainingAmount = 0.0;
            }

            $tripDate = Carbon::now('Asia/Jakarta')->addDays($item['days'])->format('Y-m-d');
            $createdAt = Carbon::now('Asia/Jakarta')->addDays(min(0, $item['days'] - 1));

            $booking = Booking::updateOrCreate(
                ['booking_code' => $item['code']],
                [
                    'customer_name' => $item['name'],
                    'customer_phone' => $item['phone'],
                    'customer_email' => $item['email'],
                    'customer_notes' => $item['notes'],
                    'package_id' => $pkg->id,
                    'slot_id' => $slot->id,
                    'trip_date' => $tripDate,
                    'jeep_quantity' => $jeepQty,
                    'passenger_count' => $item['pax'],
                    'arrival_type' => 'self_drive',
                    'pickup_zone_id' => 1,
                    'pickup_address' => null,
                    'package_subtotal' => $totalAmount,
                    'pickup_fee' => 0,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => $remainingAmount,
                    'payment_mode' => $item['mode'],
                    'booking_status' => $item['status'],
                    'lock_expires_at' => $item['status'] === 'PENDING' ? Carbon::now('Asia/Jakarta')->addHours(6) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );

            // Payment record
            if ($item['status'] === 'WAITING_CONFIRMATION') {
                Payment::updateOrCreate(
                    ['order_id' => 'CASH-DEMO-'.$item['code']],
                    [
                        'booking_id' => $booking->id,
                        'payment_stage' => $item['mode'] === 'DP' ? 'DOWN_PAYMENT' : 'FULL_PAYMENT',
                        'payment_type' => 'CASH',
                        'payment_method' => 'cash',
                        'base_amount' => $paidAmount,
                        'admin_fee' => 0,
                        'gross_amount' => $paidAmount,
                        'payment_status' => 'PENDING',
                    ]
                );
            } elseif (in_array($item['status'], ['DP_PAID', 'FULL_PAID', 'COMPLETED'])) {
                $channel = $idx % 2 === 0 ? 'bri_va' : 'qris';
                Payment::updateOrCreate(
                    ['order_id' => 'MID-DEMO-'.$item['code']],
                    [
                        'booking_id' => $booking->id,
                        'transaction_ref' => 'TX-'.$item['code'],
                        'payment_stage' => $item['status'] === 'DP_PAID' ? 'DOWN_PAYMENT' : 'FULL_PAYMENT',
                        'payment_type' => strtoupper($channel),
                        'payment_method' => $channel,
                        'base_amount' => $paidAmount,
                        'admin_fee' => 4000,
                        'gross_amount' => $paidAmount + 4000,
                        'payment_status' => 'SETTLED',
                        'paid_at' => $createdAt,
                    ]
                );
            }

            // Assignment untuk DP_PAID, FULL_PAID, COMPLETED
            if (in_array($item['status'], ['DP_PAID', 'FULL_PAID', 'COMPLETED']) && $readyJeeps->isNotEmpty() && $activeDrivers->isNotEmpty()) {
                $jeep = $readyJeeps[$idx % $readyJeeps->count()];
                $driver = $activeDrivers[$idx % $activeDrivers->count()];
                $existingAssignment = BookingAssignment::where('booking_id', $booking->id)->first();
                if (! $existingAssignment) {
                    BookingAssignment::create([
                        'booking_id' => $booking->id,
                        'jeep_id' => $jeep->id,
                        'driver_id' => $driver->id,
                        'assigned_at' => $createdAt,
                    ]);
                }
            }
        }

        // Tambahan ulasan dengan rating beragam (3, 4, 5)
        $extraReviewer = User::updateOrCreate(
            ['email' => 'hendra.wijaya@gmail.com'],
            [
                'name' => 'Hendra Wijaya',
                'password' => Hash::make('user123'),
                'role' => 'user',
                'phone' => '081345001103',
            ]
        );
        $extraReviewer2 = User::updateOrCreate(
            ['email' => 'putri.maharani@gmail.com'],
            [
                'name' => 'Putri Maharani',
                'password' => Hash::make('user123'),
                'role' => 'user',
                'phone' => '081234001104',
            ]
        );

        $extraReviews = [
            [
                'user_id' => $extraReviewer->id,
                'package_id' => $packages['long-trip']?->id,
                'rating' => 4,
                'city' => 'Solo',
                'comment' => 'Rute Long Trip sangat puas, cuma saat akhir pekan antrean di spot Bunker Kaliadem agak padat.',
                'is_approved' => true,
            ],
            [
                'user_id' => $extraReviewer2->id,
                'package_id' => $packages['medium-trip-b']?->id,
                'rating' => 3,
                'city' => 'Magelang',
                'comment' => 'Pemandangan bagus dan driver ramah, namun cuaca sempat berkabut tipis saat pagi hari.',
                'is_approved' => true,
            ],
        ];

        foreach ($extraReviews as $rev) {
            $review = Review::firstOrNew([
                'user_id' => $rev['user_id'],
                'comment' => $rev['comment'],
            ]);
            $review->forceFill($rev)->save();
        }

        // Pengeluaran Operasional (Expenses)
        $expenses = [
            ['number' => 'EXP-DEMO-001', 'name' => 'Pengisian BBM Pertalite Armada Pagi', 'category' => 'BBM', 'amount' => 450000, 'days' => -1, 'desc' => 'Isi BBM 4 unit jeep sebelum sesi sunrise'],
            ['number' => 'EXP-DEMO-002', 'name' => 'Ganti Oli & Kampas Rem Jeep #04', 'category' => 'Perawatan dan Servis Jeep', 'amount' => 620000, 'days' => -2, 'desc' => 'Perawatan berkala di bengkel Cangkringan'],
            ['number' => 'EXP-DEMO-003', 'name' => 'Pembelian Jas Hujan & Masker Debu', 'category' => 'Perlengkapan Wisata', 'amount' => 275000, 'days' => -3, 'desc' => 'Stok perlengkapan untuk tamu manuver air'],
            ['number' => 'EXP-DEMO-004', 'name' => 'Konsumsi Rapat Koordinasi Driver', 'category' => 'Konsumsi', 'amount' => 185000, 'days' => -4, 'desc' => 'Konsumsi briefing mingguan paguyuban'],
            ['number' => 'EXP-DEMO-005', 'name' => 'Token Listrik & Air Basecamp', 'category' => 'Listrik dan Air', 'amount' => 320000, 'days' => -6, 'desc' => 'Pembayaran utilitas bulanan pos loket'],
            ['number' => 'EXP-DEMO-006', 'name' => 'Cuci Steam 5 Unit Jeep Pasca Offroad', 'category' => 'Kebersihan', 'amount' => 200000, 'days' => -8, 'desc' => 'Pembersihan lumpur Kali Gendol'],
            ['number' => 'EXP-DEMO-007', 'name' => 'Cetak Karcis & ATK Loket Basecamp', 'category' => 'Operasional Pos', 'amount' => 140000, 'days' => -10, 'desc' => 'Kertas thermal scanner & map administrasi'],
        ];

        foreach ($expenses as $exp) {
            Expense::updateOrCreate(
                ['expense_number' => $exp['number']],
                [
                    'user_id' => $adminUser?->id,
                    'name' => $exp['name'],
                    'category' => $exp['category'],
                    'amount' => $exp['amount'],
                    'date' => Carbon::now('Asia/Jakarta')->addDays($exp['days'])->format('Y-m-d'),
                    'description' => $exp['desc'],
                ]
            );
        }

        // Log Notifikasi (campuran read / unread)
        $logs = [
            ['type' => 'BOOKING_NEW', 'title' => 'Pesanan Baru Masuk: #WKR-DM101', 'message' => 'Wisatawan Budi Santoso memesan Short Trip (1 Jeep, 4 orang).', 'icon_type' => 'booking', 'is_read' => false],
            ['type' => 'PAYMENT_SUCCESS', 'title' => 'Pembayaran DP Diterima: #WKR-DM107', 'message' => 'Pembayaran DP 30% untuk booking #WKR-DM107 telah terverifikasi.', 'icon_type' => 'payment', 'is_read' => false],
            ['type' => 'BOOKING_NEW', 'title' => 'Menunggu Konfirmasi Tunai: #WKR-DM104', 'message' => 'Putri Maharani memilih pembayaran tunai di loket basecamp.', 'icon_type' => 'booking', 'is_read' => false],
            ['type' => 'PAYMENT_SUCCESS', 'title' => 'Pelunasan Berhasil: #WKR-DM112', 'message' => 'Booking #WKR-DM112 (Sunrise Trip) telah berstatus Lunas 100%.', 'icon_type' => 'payment', 'is_read' => true],
            ['type' => 'ADMIN_ACTION', 'title' => 'Penugasan Driver: #WKR-DM114', 'message' => 'Driver dan 3 unit Jeep telah dialokasikan untuk rombongan Eko Prasetyo.', 'icon_type' => 'admin', 'is_read' => true],
            ['type' => 'BOOKING_CANCELLED', 'title' => 'Booking Dibatalkan: #WKR-DM123', 'message' => 'Booking #WKR-DM123 atas nama Citra Kirana dibatalkan dan armada dibebaskan.', 'icon_type' => 'cancel', 'is_read' => true],
        ];

        foreach ($logs as $log) {
            ActivityLog::updateOrCreate(
                ['title' => $log['title']],
                [
                    'user_id' => $adminUser?->id,
                    'type' => $log['type'],
                    'message' => $log['message'],
                    'icon_type' => $log['icon_type'],
                    'link' => '/admin/bookings',
                    'is_read' => $log['is_read'],
                ]
            );
        }
    }
}
