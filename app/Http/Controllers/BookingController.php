<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\ScheduleSlot;
use App\Services\BookingEmailService;
use App\Services\SlotAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Midtrans\Config;
use Midtrans\Snap;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        // Handle Finish Redirect URL dari Midtrans jika diarahkan ke /booking?order_id=...
        if ($request->has('order_id')) {
            return app(PaymentController::class)->finish($request);
        }

        $selectedSlug = $request->query('package', 'short-trip');
        $packages = Package::where('is_active', true)->get();
        $selectedPackage = Package::where('slug', $selectedSlug)->first() ?? $packages->first();

        if (old('package_id')) {
            $selectedPackage = Package::find(old('package_id')) ?? $selectedPackage;
        }

        $slots = ScheduleSlot::where('is_active', true)->orderBy('start_time')->get();

        $now = now('Asia/Jakarta');
        $isSunriseSelected = str_contains(strtolower($selectedPackage?->slug.' '.$selectedPackage?->name), 'sunrise');

        // Otomatis tentukan tanggal kunjungan awal yang cerdas & tersedia
        $requestedDate = old('trip_date', $request->query('date', $request->query('trip_date')));

        if (! $requestedDate) {
            $startDate = $now->copy();
            // Jika paket sunrise dan waktu saat ini >= 04:30 WIB, hari ini sudah tidak bisa -> mulai besok
            if ($isSunriseSelected && $now->format('H:i') >= '04:30') {
                $startDate = $startDate->addDay();
            } elseif (! $isSunriseSelected && $now->format('H:i') >= '13:30') {
                // Jika paket reguler dan waktu saat ini >= 13:30 WIB, semua sesi hari ini sudah selesai -> mulai besok
                $startDate = $startDate->addDay();
            }

            // Cari tanggal yang masih memiliki sisa kuota armada (hingga 14 hari ke depan)
            $foundDate = null;
            $testDate = $startDate->copy();
            for ($i = 0; $i < 14; $i++) {
                $dateStr = $testDate->format('Y-m-d');
                $isToday = $dateStr === $now->format('Y-m-d');

                $candidateSlots = $slots->filter(function ($s) use ($isSunriseSelected, $isToday, $now) {
                    $time = substr((string) $s->start_time, 0, 5);
                    $isSunrise = str_contains(strtolower($s->slot_label), 'sunrise') || $time === '04:30';
                    if ($isSunriseSelected !== $isSunrise) {
                        return false;
                    }
                    if ($isToday && $time <= $now->format('H:i')) {
                        return false;
                    }

                    return true;
                });

                foreach ($candidateSlots as $cSlot) {
                    if ($cSlot->remainingJeepsFor($dateStr) > 0) {
                        $foundDate = $dateStr;
                        break 2;
                    }
                }

                $testDate->addDay();
            }

            $defaultDate = $foundDate ?? $startDate->format('Y-m-d');
        } else {
            $defaultDate = $requestedDate;
        }

        $bookingData = [
            'selectedId' => $selectedPackage?->id,
            'defaultDate' => $defaultDate,
            'oldSlotId' => old('slot_id'),
            'oldPax' => old('passenger_count'),
            'oldQty' => old('jeep_quantity'),
            'oldPay' => old('payment_mode', 'FULL'),
            'packages' => SlotAvailabilityService::getActivePackages(),
            'slots' => SlotAvailabilityService::getActiveSlots(),
        ];

        $user = Auth::user();
        $allowedCodes = (array) $request->session()->get('allowed_booking_codes', []);
        $activePendingBooking = null;

        if (($user && $user->email_verified_at !== null) || ! empty($allowedCodes)) {
            $activePendingBooking = Booking::with(['package', 'slot'])
                ->where('booking_status', 'PENDING')
                ->where(function ($q) {
                    $q->whereNull('lock_expires_at')->orWhere('lock_expires_at', '>', now('Asia/Jakarta'));
                })
                ->where(function ($q) use ($user, $allowedCodes) {
                    if ($user && $user->email_verified_at !== null) {
                        $q->where('customer_email', $user->email);
                    }
                    if (! empty($allowedCodes)) {
                        $q->orWhereIn('booking_code', $allowedCodes);
                    }
                })
                ->latest('id')
                ->first();
        }

        return view('booking.create', compact('packages', 'selectedPackage', 'slots', 'bookingData', 'defaultDate', 'activePendingBooking'));
    }

    /**
     * Cek ketersediaan kuota slot jadwal secara real-time via AJAX.
     */
    public function checkSlotAvailability(Request $request)
    {
        $date = $request->query('trip_date');
        $jeeps = min(50, max(1, (int) $request->query('jeep_quantity', 1)));

        if (! is_string($date) || trim($date) === '') {
            return response()->json(['error' => 'Tanggal wajib disertakan'], 422);
        }

        $date = trim($date);
        $parsedDate = \DateTime::createFromFormat('Y-m-d', $date);
        if (! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            return response()->json(['error' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.'], 422);
        }

        $result = SlotAvailabilityService::getSlotAvailability($date, $jeeps);

        return response()->json($result)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function store(Request $request)
    {
        if (! $request->has('jeep_quantity') || empty($request->input('jeep_quantity'))) {
            $passengerCount = (int) $request->input('passenger_count', 4);
            $request->merge(['jeep_quantity' => max(1, (int) ceil($passengerCount / 4))]);
        }
        if (! $request->has('payment_mode') || empty($request->input('payment_mode'))) {
            $request->merge(['payment_mode' => 'FULL']);
        }
        if (Auth::check() && ! $request->filled('customer_email')) {
            $request->merge(['customer_email' => Auth::user()->email]);
        }

        // Cegah duplikasi booking akibat double-submit / retry jaringan (idempotency per submission)
        $idempotencyKey = trim((string) $request->input('idempotency_key', ''));
        $idemCacheKey = $idempotencyKey !== '' ? 'booking_idem:'.sha1($idempotencyKey) : null;
        if ($idemCacheKey !== null && ! Cache::add($idemCacheKey, '__PROCESSING__', 120)) {
            $cached = Cache::get($idemCacheKey);
            $targetCode = (is_string($cached) && $cached !== '__PROCESSING__') ? $cached : session('pending_booking_code');
            if ($targetCode) {
                return redirect()->route('booking.payment', $targetCode)
                    ->with('info', 'Pesanan Anda sedang diproses.');
            }

            return back()->with('info', 'Permintaan pemesanan sedang diproses, mohon tunggu sebentar.');
        }

        // Antar-jemput dinonaktifkan: semua booking datang sendiri ke basecamp
        $request->merge(['arrival_type' => 'self_drive']);

        $needsCoords = $request->input('arrival_type') === 'pickup' && ! $request->boolean('pickup_manual');

        try {
            $validated = $request->validate([
            'package_id' => 'required|exists:packages,id',
            'slot_id' => 'required|exists:schedule_slots,id',
            'trip_date' => 'required|date|after_or_equal:today',
            'passenger_count' => 'required|integer|min:1|max:200',
            'child_count' => 'nullable|integer|min:0|lte:passenger_count',
            'jeep_quantity' => 'nullable|integer|min:1|max:50',
            'arrival_type' => 'nullable|in:self_drive,pickup',
            'pickup_address' => 'required_if:arrival_type,pickup|nullable|string|max:500',
            'pickup_lat' => ['nullable', 'numeric', 'between:-11.5,6.5', Rule::requiredIf($needsCoords)],
            'pickup_lng' => ['nullable', 'numeric', 'between:94,141.5', Rule::requiredIf($needsCoords)],
            'pickup_manual' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'string', 'max:25', 'regex:/^(?:08[0-9]{8,12}|628[0-9]{7,11}|\+628[0-9]{7,11})$/'],
            'customer_email' => Auth::check() ? 'nullable|email|max:100' : 'required|email|max:100',
            'payment_mode' => 'required|in:FULL,DP',
        ], [
            'customer_name.required' => 'Nama lengkap pemesan wajib diisi.',
            'customer_phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'customer_phone.regex' => 'Nomor tidak valid. Contoh: 081234567890',
            'customer_email.required' => 'Alamat email aktif wajib diisi agar E-Tiket dan link pesanan dapat dikirim ke email Anda.',
            'customer_email.email' => 'Format alamat email tidak valid.',
            'trip_date.required' => 'Tanggal wisata wajib dipilih.',
            'trip_date.after_or_equal' => 'Tanggal wisata tidak boleh di masa lalu.',
            'slot_id.required' => 'Jadwal waktu keberangkatan wajib dipilih.',
            'package_id.required' => 'Paket wisata wajib dipilih.',
            'passenger_count.required' => 'Jumlah orang wajib diisi.',
            'passenger_count.min' => 'Jumlah peserta minimal 1 orang.',
            'passenger_count.max' => 'Jumlah peserta maksimal 200 orang per pemesanan.',
            'child_count.lte' => 'Jumlah anak tidak boleh melebihi total penumpang.',
            'jeep_quantity.max' => 'Jumlah jeep maksimal 50 unit per pemesanan.',
            'pickup_address.required_if' => 'Nama hotel / alamat penjemputan wajib diisi.',
            'pickup_lat.required' => 'Lokasi penjemputan belum ditentukan. Pilih hotel dari daftar atau bagikan lokasi.',
            'pickup_lng.required' => 'Lokasi penjemputan belum ditentukan. Pilih hotel dari daftar atau bagikan lokasi.',
            ]);
        } catch (\Throwable $e) {
            if ($idemCacheKey !== null) {
                Cache::forget($idemCacheKey);
            }
            throw $e;
        }

        $package = Package::findOrFail($validated['package_id']);
        $slot = ScheduleSlot::findOrFail($validated['slot_id']);

        // Validasi Aturan Khusus Paket Sunrise vs Sesi Jam Keberangkatan
        $isSunrisePackage = str_contains(strtolower($package->slug.' '.$package->name), 'sunrise');
        $isSunriseSlot = str_contains(strtolower($slot->slot_label), 'sunrise') || substr((string) $slot->start_time, 0, 5) === '04:30';

        if ($isSunrisePackage && ! $isSunriseSlot) {
            return back()->withInput()->withErrors([
                'slot_id' => 'Paket Sunrise Trip khusus beroperasi pada sesi Sunrise (04:30 WIB).',
            ]);
        }

        if (! $isSunrisePackage && $isSunriseSlot) {
            return back()->withInput()->withErrors([
                'slot_id' => 'Sesi 04:30 WIB (Sunrise) khusus berlaku untuk Paket Sunrise Trip. Silakan pilih sesi reguler (08:00, 10:30, atau 13:30 WIB).',
            ]);
        }

        // Validasi jam sesi tidak boleh di waktu yang sudah lewat jika memesan untuk hari ini
        $nowWib = now('Asia/Jakarta');
        $today = $nowWib->format('Y-m-d');
        if ($validated['trip_date'] === $today) {
            $slotTime = substr((string) $slot->start_time, 0, 5);
            $nowTime = $nowWib->format('H:i');
            if ($slotTime <= $nowTime) {
                return back()->withInput()->withErrors([
                    'slot_id' => "Sesi {$slot->slot_label} untuk hari ini sudah lewat. Silakan pilih sesi jadwal lain atau tanggal besok.",
                ]);
            }
        }

        $pax = (int) $validated['passenger_count'];
        $childCount = (int) ($validated['child_count'] ?? 0);

        // Batasi maksimal 1 booking PENDING aktif per nomor HP / email agar tidak terjadi booking ganda
        $existingPending = Booking::where('booking_status', 'PENDING')
            ->where(function ($q) {
                $q->whereNull('lock_expires_at')->orWhere('lock_expires_at', '>', now('Asia/Jakarta'));
            })
            ->where(function ($q) use ($validated) {
                $q->where('customer_phone', $validated['customer_phone']);
                if (! empty($validated['customer_email'])) {
                    $q->orWhere('customer_email', $validated['customer_email']);
                }
            })
            ->latest('id')
            ->first();

        if ($existingPending) {
            if ($idemCacheKey !== null) {
                Cache::forget($idemCacheKey);
            }
            $canLink = $existingPending->allowsAccess(Auth::user(), $request);
            $redirect = back()->withInput()->withErrors([
                'customer_phone' => 'Anda masih memiliki 1 pesanan yang menunggu pembayaran. Selesaikan atau batalkan pesanan sebelumnya terlebih dahulu.',
            ]);
            if ($canLink) {
                $redirect->with('pending_redirect_code', $existingPending->booking_code);
            }

            return $redirect;
        }

        $minJeeps = ($pax === 5 && $childCount >= 1) ? 1 : (int) ceil($pax / 4);
        $jeepQuantity = max((int) ($validated['jeep_quantity'] ?? $minJeeps), $minJeeps);

        $packageSubtotal = $package->price_per_jeep * $jeepQuantity;

        $arrivalType = 'self_drive';
        $address = null;
        $pickupFee = 0.00;
        $pickupKm = null;
        $pickupLat = null;
        $pickupLng = null;
        $pickupZoneId = 1; // Datang Sendiri ke Basecamp Wukirsari

        $customerNotes = ! empty($validated['notes']) ? trim($validated['notes']) : null;

        $totalAmount = $packageSubtotal + $pickupFee;

        if ($validated['payment_mode'] === 'FULL') {
            $payableAmount = $totalAmount;
            $remainingAmount = 0.00;
        } else {
            $payableAmount = round($totalAmount * 0.30);
            $remainingAmount = $totalAmount - $payableAmount;
        }

        $bookingCode = 'WKR-'.strtoupper(Str::random(6));

        // Anti Overbooking: Lock baris ScheduleSlot dan simpan booking di dalam DB::transaction
        try {
            $booking = DB::transaction(function () use (
                $validated, $package, $arrivalType, $address, $customerNotes, $pickupFee, $pickupKm,
                $pickupLat, $pickupLng, $pickupZoneId, $jeepQuantity, $packageSubtotal,
                $totalAmount, $payableAmount, $remainingAmount, $bookingCode
            ) {
                $lockedSlot = ScheduleSlot::whereKey($validated['slot_id'])->lockForUpdate()->firstOrFail();

                if (! $lockedSlot->isAvailableFor($validated['trip_date'], $jeepQuantity)) {
                    $remaining = $lockedSlot->remainingJeepsFor($validated['trip_date']);
                    throw new \DomainException("Mohon maaf, kuota armada untuk sesi {$lockedSlot->slot_label} pada tanggal {$validated['trip_date']} tersisa {$remaining} Jeep. Silakan pilih sesi jadwal lain.");
                }

                return Booking::create([
                    'booking_code' => $bookingCode,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_email' => $validated['customer_email'] ?? null,
                    'customer_notes' => $customerNotes,
                    'package_id' => $package->id,
                    'slot_id' => $lockedSlot->id,
                    'trip_date' => $validated['trip_date'],
                    'jeep_quantity' => $jeepQuantity,
                    'passenger_count' => $validated['passenger_count'],
                    'arrival_type' => $arrivalType,
                    'pickup_zone_id' => $pickupZoneId,
                    'pickup_address' => $address,
                    'pickup_lat' => $pickupLat,
                    'pickup_lng' => $pickupLng,
                    'pickup_distance_km' => $pickupKm,
                    'package_subtotal' => $packageSubtotal,
                    'pickup_fee' => $pickupFee,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $payableAmount,
                    'remaining_amount' => $remainingAmount,
                    'payment_mode' => $validated['payment_mode'],
                    'booking_status' => 'PENDING',
                    'lock_expires_at' => now('Asia/Jakarta')->addMinutes(30),
                    'snap_token' => null,
                ]);
            });
        } catch (\DomainException $de) {
            if ($idemCacheKey !== null) {
                Cache::forget($idemCacheKey);
            }

            return back()->withInput()->withErrors(['slot_id' => $de->getMessage()]);
        }

        if ($idemCacheKey !== null) {
            Cache::put($idemCacheKey, $booking->booking_code, 120);
        }

        // Panggilan Midtrans dilakukan setelah transaksi database selesai
        $snapToken = null;
        try {
            Config::$serverKey = config('services.midtrans.server_key');
            Config::$isProduction = config('services.midtrans.is_production', false);
            Config::$isSanitized = config('services.midtrans.is_sanitized', true);
            Config::$is3ds = config('services.midtrans.is_3ds', true);

            $params = [
                'transaction_details' => [
                    'order_id' => $bookingCode,
                    'gross_amount' => (int) $payableAmount,
                ],
                'customer_details' => [
                    'first_name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                    'email' => $validated['customer_email'] ?? 'wisatawan@jeepwukirsari.id',
                ],
                'item_details' => [
                    [
                        'id' => $package->id,
                        'price' => (int) $payableAmount,
                        'quantity' => 1,
                        'name' => ($validated['payment_mode'] === 'DP' ? 'DP (30%) ' : 'Lunas (100%) ').substr($package->name, 0, 30),
                    ],
                ],
            ];

            $snapToken = Snap::getSnapToken($params);
            if ($snapToken) {
                $booking->update(['snap_token' => $snapToken]);
            }
        } catch (\Exception $e) {
            Log::warning('Midtrans Snap Token skipped: '.$e->getMessage());
        }

        $allowed = (array) session('allowed_booking_codes', []);
        if (! in_array($booking->booking_code, $allowed, true)) {
            $allowed[] = $booking->booking_code;
        }
        session([
            'pending_booking_code' => $booking->booking_code,
            'allowed_booking_codes' => $allowed,
        ]);

        return redirect()->route('booking.payment', $booking->booking_code);
    }

    public function payment(Request $request, string $code)
    {
        $booking = Booking::with(['package', 'slot', 'pickupZone', 'payments' => function ($q) {
            $q->orderBy('id', 'desc');
        }])
            ->where('booking_code', $code)
            ->firstOrFail();

        abort_unless($booking->allowsAccess(Auth::user(), $request, true), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        // Jika booking sudah selesai dibayar dan sah secara finansial, alihkan ke e-tiket
        // Proteksi loop: Jangan redirect jika halaman payment dibuka dengan pesan error/peringatan
        if (in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID']) && ! session()->has('error')) {
            $hasSettled = $booking->payments->where('payment_status', 'SETTLED')->isNotEmpty();
            if ($hasSettled || $booking->payments->isEmpty()) {
                return redirect()->route('booking.success', $booking->booking_code);
            }
        }

        // Auto-sync status jika booking masih PENDING dan memiliki transaksi online aktif
        if ($booking->booking_status === 'PENDING') {
            $activeOnlinePayment = $booking->payments
                ->where('payment_status', 'PENDING')
                ->whereNotNull('order_id')
                ->first();

            if ($activeOnlinePayment && ! empty($activeOnlinePayment->order_id)) {
                try {
                    $syncResult = PaymentWebhookController::syncOrder($activeOnlinePayment->order_id);
                    if ($syncResult['success'] && in_array($syncResult['status'] ?? '', ['settled', 'already_settled'])) {
                        $booking->refresh();

                        return redirect()->route('booking.success', $booking->booking_code);
                    }
                } catch (\Exception $e) {
                    // Abaikan jika offline / koneksi timeout
                }
            }
        }

        // Auto-expire secara atomik jika booking PENDING telah melewati batas waktu lock
        if ($booking->booking_status === 'PENDING' && $booking->lock_expires_at && $booking->lock_expires_at->isPast()) {
            $expired = DB::transaction(function () use ($booking) {
                $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
                if ($locked && $locked->booking_status === 'PENDING' && $locked->lock_expires_at && $locked->lock_expires_at->isPast()) {
                    $hasSettled = $locked->payments()->where('payment_status', 'SETTLED')->lockForUpdate()->exists();
                    if (! $hasSettled) {
                        $locked->update(['booking_status' => 'CANCELLED']);
                        $locked->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);

                        return true;
                    }
                }

                return false;
            });

            if ($expired) {
                return redirect()->route('booking.create')
                    ->with('info', 'Waktu pemesanan sudah habis. Silakan buat pesanan baru.');
            }
            $booking->refresh();
        }

        return view('booking.payment', compact('booking'));
    }

    /**
     * Menghitung batas waktu pembayaran tunai di loket basecamp (default: 30 menit sebelum jadwal trip).
     */
    private function calculateCashDeadline(Booking $booking): Carbon
    {
        $booking->loadMissing('slot');
        $slotStartTime = $booking->slot ? (string) $booking->slot->start_time : '08:00:00';
        $tripDateStr = $booking->trip_date instanceof \DateTimeInterface
            ? $booking->trip_date->format('Y-m-d')
            : Carbon::parse($booking->trip_date, 'Asia/Jakarta')->format('Y-m-d');

        $leadMinutes = max(0, (int) config('payment_fees.cash_payment_lead_minutes', 30));

        return Carbon::parse($tripDateStr.' '.$slotStartTime, 'Asia/Jakarta')
            ->subMinutes($leadMinutes);
    }

    /**
     * Konfirmasi opsi bayar tunai langsung di Loket Basecamp (menunggu verifikasi kasir)
     */
    /**
     * Pembatalan mandiri pesanan PENDING oleh pemilik untuk melepas kuota jeep
     */
    public function cancelPending(Request $request, string $code)
    {
        $booking = Booking::where('booking_code', strtoupper(trim($code)))->firstOrFail();
        abort_unless($booking->allowsAccess(Auth::user(), $request), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        return DB::transaction(function () use ($booking, $request) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->booking_status !== 'PENDING') {
                return redirect()->route('booking.create')
                    ->with('error', "Pesanan #{$locked->booking_code} tidak dapat dibatalkan karena statusnya sudah {$locked->booking_status}.");
            }

            $locked->update(['booking_status' => 'CANCELLED']);
            $locked->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);

            $allowed = array_values(array_filter(
                (array) $request->session()->get('allowed_booking_codes', []),
                static fn ($c) => $c !== $locked->booking_code
            ));
            $request->session()->put('allowed_booking_codes', $allowed);
            if ($request->session()->get('pending_booking_code') === $locked->booking_code) {
                $request->session()->forget('pending_booking_code');
            }

            return redirect()->route('booking.create')
                ->with('success', "Pesanan #{$locked->booking_code} berhasil dibatalkan. Silakan buat pesanan baru.");
        });
    }

    public function confirmCash(Request $request, string $code)
    {
        $booking = Booking::with(['package', 'slot'])->where('booking_code', $code)->firstOrFail();

        abort_unless($booking->allowsAccess(Auth::user(), $request), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        // Guard: Jika sedang menunggu verifikasi manual transfer
        if ($booking->booking_status === 'WAITING_CONFIRMATION') {
            return redirect()->route('booking.payment', $booking->booking_code)
                ->with('warning', 'Bukti transfer Anda sedang dalam antrean verifikasi Admin Loket.');
        }

        if (in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'])) {
            return redirect()->route('booking.success', $booking->booking_code)
                ->with('info', 'Pesanan ini sudah berhasil diverifikasi.');
        }

        if ($booking->booking_status === 'CANCELLED') {
            return redirect()->route('booking.create')
                ->with('error', 'Reservasi ini telah dibatalkan.');
        }

        if ($cashDisabledReason = $booking->cashDisabledReason()) {
            return redirect()->route('booking.payment', $booking->booking_code)
                ->with('error', $cashDisabledReason);
        }

        $cashDeadline = $this->calculateCashDeadline($booking);
        $nowWib = now('Asia/Jakarta');

        if ($cashDeadline->lte($nowWib)) {
            $booking->update(['booking_status' => 'CANCELLED']);
            $booking->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);
            $leadMinutes = max(0, (int) config('payment_fees.cash_payment_lead_minutes', 30));

            return redirect()->route('booking.create')
                ->with('error', 'Batas waktu pembayaran tunai di loket ('.$leadMinutes.' menit sebelum jadwal keberangkatan) telah berakhir. Silakan buat reservasi baru.');
        }

        // Gunakan mutex bersama dengan PaymentController@charge agar Bayar Tunai & Online tidak bentrok
        $paymentLock = Cache::lock("booking_payment_lock_{$booking->id}", 10);
        if (! $paymentLock->get()) {
            return redirect()->route('booking.payment', $booking->booking_code)
                ->with('warning', 'Transaksi sedang diproses. Mohon tunggu beberapa detik sebelum mencoba kembali.');
        }

        try {
            return DB::transaction(function () use ($booking, $cashDeadline, $nowWib) {
            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::with('slot')->where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedBooking->booking_status, ['FULL_PAID', 'DP_PAID'])) {
                return redirect()->route('booking.success', $lockedBooking->booking_code);
            }

            if ($lockedBooking->booking_status === 'WAITING_CONFIRMATION') {
                return redirect()->route('booking.payment', $lockedBooking->booking_code)
                    ->with('warning', 'Bukti transfer Anda sedang dalam antrean verifikasi Admin Loket.');
            }

            if ($lockedBooking->booking_status === 'CANCELLED') {
                return redirect()->route('booking.create')
                    ->with('error', 'Reservasi ini telah dibatalkan.');
            }

            // Cegah pembuatan pembayaran CASH PENDING ganda saat form dikirim berulang
            $existingCash = Payment::where('booking_id', $lockedBooking->id)
                ->where('payment_type', 'CASH')
                ->where('payment_status', 'PENDING')
                ->first();

            if ($existingCash) {
                if ($lockedBooking->lock_expires_at && $lockedBooking->lock_expires_at->lte($nowWib)) {
                    $lockedBooking->update(['booking_status' => 'CANCELLED']);
                    $lockedBooking->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);

                    return redirect()->route('booking.create')
                        ->with('error', 'Batas waktu pembayaran tunai untuk reservasi '.$lockedBooking->booking_code.' telah berakhir. Silakan buat reservasi baru.');
                }

                return redirect()->route('booking.payment', $lockedBooking->booking_code)
                    ->with('info', 'Pembayaran tunai di loket sudah tercatat dan menunggu konfirmasi kasir. Tunjukkan kode booking '.$lockedBooking->booking_code.' saat tiba di basecamp.');
            }

            // Jika lock awal pembayaran online sudah lewat sebelum memilih tunai, gagalkan reservasi
            if ($lockedBooking->lock_expires_at && $lockedBooking->lock_expires_at->lte($nowWib)) {
                $lockedBooking->update(['booking_status' => 'CANCELLED']);
                $lockedBooking->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);

                return redirect()->route('booking.create')
                    ->with('error', 'Batas waktu pembayaran untuk reservasi '.$lockedBooking->booking_code.' telah berakhir. Silakan buat reservasi baru.');
            }

            $payableAmount = (float) $lockedBooking->paid_amount;
            $stage = $lockedBooking->payment_mode === 'DP' ? 'DOWN_PAYMENT' : 'FULL_PAYMENT';

            // Batalkan transaksi PENDING metode lain jika pelanggan beralih ke bayar tunai di loket
            Payment::where('booking_id', $lockedBooking->id)
                ->where('payment_status', 'PENDING')
                ->where('payment_type', '!=', 'CASH')
                ->update(['payment_status' => 'EXPIRED']);

            Payment::create([
                'booking_id' => $lockedBooking->id,
                'order_id' => 'CASH-'.$lockedBooking->booking_code.'-'.strtoupper(Str::random(4)),
                'transaction_ref' => 'LOKET-CASH-'.date('YmdHis'),
                'payment_stage' => $stage,
                'payment_type' => 'CASH',
                'payment_method' => 'cash_counter',
                'base_amount' => $payableAmount,
                'admin_fee' => 0.00,
                'gross_amount' => $payableAmount,
                'payment_status' => 'PENDING',
                'expires_at' => $cashDeadline,
                'paid_at' => null,
                'payload_response' => [
                    'cashier_note' => 'Menunggu pembayaran tunai di loket kasir basecamp',
                    'requested_at' => $nowWib->toDateTimeString(),
                    'expires_at' => $cashDeadline->toDateTimeString(),
                ],
            ]);

            // Pertahankan booking_status = PENDING dengan batas waktu khusus bayar tunai
            $lockedBooking->update([
                'booking_status' => 'PENDING',
                'lock_expires_at' => $cashDeadline,
            ]);

            BookingEmailService::sendTicket($lockedBooking->fresh(), true);

            ActivityLog::create([
                'user_id' => Auth::id() ?? $lockedBooking->user_id,
                'type' => 'BOOKING_CASH',
                'title' => 'Menunggu Bayar Tunai di Loket Kasir 💵',
                'message' => "Wisatawan {$lockedBooking->customer_name} memilih pembayaran tunai di loket basecamp untuk booking #{$lockedBooking->booking_code}. Menunggu konfirmasi kasir.",
                'icon_type' => 'payment',
                'link' => route('admin.bookings', ['search' => $lockedBooking->booking_code]),
                'is_read' => false,
                'metadata' => [
                    'booking_id' => $lockedBooking->id,
                    'booking_code' => $lockedBooking->booking_code,
                    'customer_name' => $lockedBooking->customer_name,
                    'amount' => $payableAmount,
                    'expires_at' => $cashDeadline->toDateTimeString(),
                ],
            ]);

            return redirect()->route('booking.payment', $lockedBooking->booking_code)
                ->with('success', 'Pilihan bayar tunai di loket berhasil dicatat! Silakan datang paling lambat '.$cashDeadline->format('d M Y, H:i').' WIB dan tunjukkan kode booking '.$lockedBooking->booking_code.' ke kasir.');
            });
        } finally {
            $paymentLock->release();
        }
    }

    public function success(Request $request, string $code)
    {
        $booking = Booking::with(['package', 'slot', 'pickupZone', 'payments'])
            ->where('booking_code', $code)
            ->firstOrFail();

        abort_unless($booking->allowsAccess(Auth::user(), $request, true), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        // 1. Guard Status Booking: Hanya izinkan tiket diakses jika sudah lunas atau DP
        if (! in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'])) {
            if ($booking->booking_status === 'WAITING_CONFIRMATION') {
                return redirect()->route('booking.payment', $booking->booking_code)
                    ->with('info', 'Pembayaran Anda sedang dalam antrean verifikasi Admin Loket. E-Tiket resmi akan segera terbit setelah disetujui.');
            }

            if ($booking->booking_status === 'PENDING') {
                return redirect()->route('booking.payment', $booking->booking_code)
                    ->with('warning', 'Selesaikan pembayaran Anda untuk menerbitkan E-Tiket resmi.');
            }

            return redirect()->route('booking.create')
                ->with('error', 'Pesanan ini tidak valid atau telah dibatalkan.');
        }

        // 2. Guard Finansial: Verifikasi Silang Akumulasi Pembayaran Sah (SETTLED) di Basis Data
        $totalAmountInt = (int) round($booking->total_amount);
        $paidAmountInt = (int) round($booking->paid_amount);
        $remainingInt = (int) round($booking->remaining_amount);

        $settledPayments = $booking->payments->where('payment_status', 'SETTLED');
        $accumulatedSettledInt = (int) round($settledPayments->sum(function ($p) {
            if ($p->base_amount !== null && (float) $p->base_amount > 0) {
                return (float) $p->base_amount;
            }

            return (float) ($p->gross_amount - ($p->admin_fee ?? 0));
        }));

        if ($booking->payments->isNotEmpty()) {
            if ($booking->booking_status === 'FULL_PAID') {
                // Skenario Lunas (Lunas Online ATAU DP Online + Pelunasan Kasir Basecamp)
                if ($settledPayments->isEmpty() || $remainingInt !== 0 || $accumulatedSettledInt < $totalAmountInt) {
                    Log::warning("Inkonsistensi finansial pada tiket FULL_PAID: {$booking->booking_code}. Akumulasi: {$accumulatedSettledInt}, Total: {$totalAmountInt}");

                    return redirect()->route('booking.payment', $booking->booking_code)
                        ->with('error', 'Pembayaran sah belum terverifikasi secara lengkap oleh sistem.');
                }
            } elseif ($booking->booking_status === 'DP_PAID') {
                // Skenario DP (Uang Muka Sah Online)
                if ($settledPayments->isEmpty() || $remainingInt <= 0 || $accumulatedSettledInt < $paidAmountInt) {
                    Log::warning("Inkonsistensi finansial pada tiket DP_PAID: {$booking->booking_code}. Akumulasi: {$accumulatedSettledInt}, Paid: {$paidAmountInt}");

                    return redirect()->route('booking.payment', $booking->booking_code)
                        ->with('error', 'Pembayaran uang muka sah belum terverifikasi oleh sistem.');
                }
            }
        }

        $booking->loadMissing(['assignments.driver', 'assignments.jeep']);

        if (! Auth::check()) {
            session(['pending_booking_code' => $booking->booking_code]);
        }

        return view('booking.success', compact('booking'));
    }
}
