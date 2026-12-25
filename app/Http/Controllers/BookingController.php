<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PickupZone;
use App\Models\ScheduleSlot;
use App\Services\BookingEmailService;
use App\Services\SlotAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Midtrans\Config;
use Midtrans\Snap;

class BookingController extends Controller
{
    // Koordinat basecamp: Bedoyo, Wukirsari, Cangkringan, Sleman, DIY
    private const DEFAULT_LAT = -7.6437244;

    private const DEFAULT_LNG = 110.4338597;

    private const FREE_KM = 5;        // Jarak jemput gratis (km)

    private const FEE_PER_JEEP = 50000;    // Biaya tambahan per jeep jika jarak > FREE_KM

    private function baseLat(): float
    {
        return (float) (config('services.basecamp.lat') ?: self::DEFAULT_LAT);
    }

    private function baseLng(): float
    {
        return (float) (config('services.basecamp.lng') ?: self::DEFAULT_LNG);
    }

    private function browserKey(): ?string
    {
        return config('services.google.maps_browser_key') ?: null;
    }

    private function serverKey(): ?string
    {
        return config('services.google.maps_server_key')
            ?: (config('services.google.maps_browser_key') ?: null);
    }

    private function apiKey(): ?string
    {
        return config('services.google.maps_api_key')
            ?: ($this->serverKey() ?: $this->browserKey());
    }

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

        // Cegah duplikasi booking akibat double-submit / retry jaringan
        $idempotencyKey = trim((string) $request->input('idempotency_key', ''));
        if ($idempotencyKey !== '' && ! Cache::add('booking_idem:'.sha1($idempotencyKey), true, 120)) {
            $pendingCode = session('pending_booking_code');
            if ($pendingCode) {
                return redirect()->route('booking.payment', $pendingCode)
                    ->with('info', 'Pesanan Anda sedang diproses.');
            }

            return back()->with('info', 'Permintaan pemesanan sedang diproses, mohon tunggu sebentar.');
        }

        // Antar-jemput dinonaktifkan: semua booking datang sendiri ke basecamp
        $request->merge(['arrival_type' => 'self_drive']);

        $needsCoords = $request->input('arrival_type') === 'pickup' && ! $request->boolean('pickup_manual');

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

        $arrivalType = $validated['arrival_type'] ?? 'self_drive';
        $address = $validated['pickup_address'] ?? null;
        $pickupFee = 0.00;
        $pickupKm = null;
        $pickupLat = null;
        $pickupLng = null;
        $pickupZoneId = null;

        if ($arrivalType === 'pickup') {
            if ($request->boolean('pickup_manual')) {
                $address = trim(($address ?? '').' [Biaya jemput menunggu konfirmasi admin]');
            } else {
                $pickupLat = (float) $validated['pickup_lat'];
                $pickupLng = (float) $validated['pickup_lng'];
                $pickupKm = $this->routeDistance($pickupLat, $pickupLng)['km'];

                // Hitung biaya pickup: Tarif Zona x Jumlah Jeep
                if ($request->filled('pickup_zone_id')) {
                    $zone = PickupZone::find($request->input('pickup_zone_id'));
                    if ($zone) {
                        $pickupZoneId = $zone->id;
                        $pickupFee = (float) ($zone->additional_fee * $jeepQuantity);
                    }
                }

                if ($pickupZoneId === null) {
                    $pickupFee = $pickupKm > self::FREE_KM ? (float) (self::FEE_PER_JEEP * $jeepQuantity) : 0.00;
                    if ($pickupKm <= self::FREE_KM) {
                        $pickupZoneId = 1;
                    } elseif ($pickupKm <= 15) {
                        $pickupZoneId = 2;
                    } elseif ($pickupKm <= 35) {
                        $pickupZoneId = 3;
                    } else {
                        $pickupZoneId = 4;
                    }
                }
            }
        } else {
            $address = null;
            $pickupZoneId = 1; // Datang Sendiri ke Basecamp Wukirsari
        }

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
            return back()->withInput()->withErrors(['slot_id' => $de->getMessage()]);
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

        // Auto-expire jika booking PENDING telah melewati batas waktu lock (mencegah slot tertahan tanpa batas)
        if ($booking->booking_status === 'PENDING' && $booking->lock_expires_at && $booking->lock_expires_at->isPast()) {
            $booking->update([
                'booking_status' => 'CANCELLED',
            ]);
            $booking->payments()->where('payment_status', 'PENDING')->update([
                'payment_status' => 'EXPIRED',
            ]);

            return redirect()->route('booking.create')
                ->with('info', 'Waktu pemesanan sudah habis. Silakan buat pesanan baru.');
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

    public function distance(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-11.5,6.5',
            'lng' => 'required|numeric|between:94,141.5',
        ]);

        $r = $this->routeDistance((float) $data['lat'], (float) $data['lng']);
        unset($r['error']);

        return response()->json($r);
    }

    public function check()
    {
        abort_unless(config('app.debug'), 404);

        $lat = $this->baseLat();
        $lng = $this->baseLng();
        $placeholder = abs($lat - self::DEFAULT_LAT) < 0.00001 && abs($lng - self::DEFAULT_LNG) < 0.00001;

        $test = $this->routeDistance(-7.7828, 110.3670);

        $todo = [];
        if (! $this->browserKey()) {
            $todo[] = 'GOOGLE_MAPS_BROWSER_KEY opsional/kosong: sistem otomatis memakai Leaflet + Photon & OpenStreetMap gratis.';
        }
        if (! config('services.google.maps_server_key') && ! config('services.google.maps_browser_key')) {
            $todo[] = 'GOOGLE_MAPS_SERVER_KEY opsional/kosong: jarak dihitung via OSRM rute gratis / estimasi Haversine.';
        }
        if ($placeholder) {
            $todo[] = 'BASECAMP_LAT / BASECAMP_LNG di .env belum diisi: jarak dihitung dari titik CONTOH, bukan basecamp Anda.';
        }
        if (($test['source'] ?? '') !== 'google') {
            $todo[] = 'Jarak belum dari Google (sumber: '.($test['source'] ?? '?').'). Pesan dari Google: '.($test['error'] ?? 'kunci server kosong');
        }
        if (! $todo) {
            $todo[] = 'Semua pengaturan sudah benar.';
        }

        return response()->json([
            'kunci_browser' => $this->browserKey() ? 'TERISI' : 'KOSONG',
            'kunci_server' => $this->serverKey() ? 'TERISI' : 'KOSONG',
            'basecamp' => ['lat' => $lat, 'lng' => $lng],
            'basecamp_masih_contoh' => $placeholder,
            'tes_jarak_ke_tugu_jogja' => $test,
            'yang_perlu_diperbaiki' => $todo,
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function routeDistance(float $lat, float $lng): array
    {
        $error = null;
        $key = $this->serverKey();

        if ($key) {
            try {
                $res = Http::timeout(8)->withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'routes.distanceMeters',
                ])->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
                    'origin' => ['location' => ['latLng' => ['latitude' => $this->baseLat(), 'longitude' => $this->baseLng()]]],
                    'destination' => ['location' => ['latLng' => ['latitude' => $lat, 'longitude' => $lng]]],
                    'travelMode' => 'DRIVE',
                    'routingPreference' => 'TRAFFIC_UNAWARE',
                    'units' => 'METRIC',
                ]);

                if ($res->ok() && $res->json('routes.0') !== null) {
                    $meters = (float) ($res->json('routes.0.distanceMeters') ?? 0);

                    return ['km' => round($meters / 1000, 1), 'approx' => false, 'source' => 'google'];
                }

                $error = $res->json('error.message') ?: ('HTTP '.$res->status());
                Log::warning('Google Routes gagal: '.$res->status().' '.$res->body());
            } catch (\Throwable $e) {
                $error = $e->getMessage();
                Log::warning('Google Routes error: '.$e->getMessage());
            }
        }

        try {
            $url = sprintf(
                'https://router.project-osrm.org/route/v1/driving/%F,%F;%F,%F',
                $this->baseLng(), $this->baseLat(), $lng, $lat
            );
            $res = Http::timeout(6)->get($url, ['overview' => 'false']);
            if ($res->ok() && $res->json('code') === 'Ok') {
                return ['km' => round(((float) $res->json('routes.0.distance')) / 1000, 1), 'approx' => false, 'source' => 'osrm', 'error' => $error];
            }
        } catch (\Throwable $e) {
            Log::warning('OSRM gagal: '.$e->getMessage());
        }

        return [
            'km' => round($this->haversineKm($this->baseLat(), $this->baseLng(), $lat, $lng) * 1.3, 1),
            'approx' => true,
            'source' => 'estimate',
            'error' => $error,
        ];
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(sqrt($a));
    }

    /**
     * Resolve lokasi tempat / link Google Maps / koordinat
     * Menggunakan Google Places API (New) untuk mendapatkan nama penginapan dan alamat akurat,
     * dengan fallback cepat dan aman ke URL name & reverse geocoding OSM.
     */
    public function resolvePlace(Request $request)
    {
        $raw = trim((string) ($request->input('url') ?? ($request->input('input') ?? $request->query('url', ''))));
        if (empty($raw)) {
            return response()->json(['ok' => false, 'message' => 'Input link atau koordinat wajib diisi.'], 422);
        }

        $coords = null;
        $nameFromUrl = null;
        $finalUrl = $raw;

        // 1. Cek jika input adalah koordinat langsung: "lat, lng" atau "lat lng"
        if (preg_match('/^(-?\d{1,2}\.\d+)[,\s]+(-?\d{2,3}\.\d+)$/', $raw, $m)) {
            $coords = ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
        } else {
            // Input adalah link URL
            $url = $raw;
            if (! preg_match('#^https?://#i', $url)) {
                $url = 'https://'.$url;
            }

            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $allowedHosts = [
                'maps.app.goo.gl',
                'goo.gl',
                'maps.google.com',
                'www.google.com',
                'google.com',
                'maps.google.co.id',
                'www.google.co.id',
                'google.co.id',
            ];

            $hostMatch = false;
            foreach ($allowedHosts as $allowed) {
                if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                    $hostMatch = true;
                    break;
                }
            }

            if (! $hostMatch) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Domain link tidak didukung. Gunakan link resmi Google Maps atau koordinat.',
                ], 422);
            }

            // a. Jika link pendek (maps.app.goo.gl / goo.gl), ikuti redirect di server sampai URL akhir
            $finalUrl = $url;
            $current = $url;
            $redirectCount = 0;

            while ($redirectCount < 5) {
                $redirectCount++;
                try {
                    $res = Http::withoutRedirecting()
                        ->timeout(6)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                        ])
                        ->get($current);

                    if (in_array($res->status(), [301, 302, 303, 307, 308])) {
                        $loc = $res->header('Location');
                        if (! empty($loc)) {
                            if (str_starts_with($loc, '/')) {
                                $parsed = parse_url($current);
                                $loc = ($parsed['scheme'] ?? 'https').'://'.($parsed['host'] ?? 'www.google.com').$loc;
                            }
                            $locScheme = strtolower((string) parse_url($loc, PHP_URL_SCHEME));
                            $locHost = strtolower((string) parse_url($loc, PHP_URL_HOST));
                            $locAllowed = in_array($locScheme, ['http', 'https'], true) && $locHost !== '';
                            if ($locAllowed) {
                                $locAllowed = false;
                                foreach ($allowedHosts as $allowed) {
                                    if ($locHost === $allowed || str_ends_with($locHost, '.'.$allowed)) {
                                        $locAllowed = true;
                                        break;
                                    }
                                }
                            }
                            if ($locAllowed) {
                                $resolvedIp = gethostbyname($locHost);
                                $locAllowed = filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
                            }
                            if (! $locAllowed) {
                                Log::warning('Blocked unsafe redirect target in resolvePlace', ['host' => $locHost]);
                                break;
                            }
                            $finalUrl = $loc;
                            $current = $loc;
                            // Jika URL redirect sudah memuat nama tempat dan koordinat, langsung selesai
                            if (str_contains($loc, '/place/') && (str_contains($loc, '!3d') || str_contains($loc, '@'))) {
                                break;
                            }

                            continue;
                        }
                    }
                    break;
                } catch (\Throwable $e) {
                    Log::warning('Redirect follow exception: '.$e->getMessage());
                    break;
                }
            }

            // b. Dari URL akhir ambil nama tempat dan koordinat
            $decoded = urldecode($finalUrl);

            // Ekstrak nama tempat: pola /maps/place/NAMA/@lat,lng atau /place/NAMA/ atau ?q=NAMA
            if (preg_match('#/maps/place/([^/@?]+)#i', $decoded, $m) || preg_match('#/place/([^/@?]+)#i', $decoded, $m)) {
                $cand = trim(str_replace('+', ' ', $m[1]));
                if (! preg_match('#^-?\d{1,2}\.\d+#', $cand)) {
                    $nameFromUrl = $cand;
                }
            } elseif (preg_match('#[?&]q=([^&@]+)#i', $decoded, $m)) {
                $cand = trim(str_replace('+', ' ', $m[1]));
                if (! preg_match('#^-?\d{1,2}\.\d+#', $cand)) {
                    $nameFromUrl = $cand;
                }
            }

            // Ekstrak koordinat (urutan: !3d..!4d.., lalu @lat,lng, lalu ?q=lat,lng)
            $coords = $this->extractCoordinatesFromText($finalUrl);
        }

        $apiKey = $this->apiKey();
        $placeFound = false;
        $name = null;
        $address = null;
        $lat = $coords['lat'] ?? null;
        $lng = $coords['lng'] ?? null;
        $source = 'none';

        // c. Jika ada nama dan key tersedia: panggil Places API (New) Text Search, dibias ke koordinat (radius 200 m)
        if ($apiKey && ! empty($nameFromUrl)) {
            try {
                $payload = [
                    'textQuery' => $nameFromUrl,
                    'languageCode' => 'id',
                ];
                if ($coords) {
                    $payload['locationBias'] = [
                        'circle' => [
                            'center' => [
                                'latitude' => $coords['lat'],
                                'longitude' => $coords['lng'],
                            ],
                            'radius' => 200.0,
                        ],
                    ];
                }

                $resText = Http::timeout(5)->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location',
                    'Content-Type' => 'application/json',
                ])->post('https://places.googleapis.com/v1/places:searchText', $payload);

                if ($resText->ok()) {
                    $places = $resText->json('places') ?? [];
                    if (! empty($places)) {
                        $top = $places[0];
                        $name = $top['displayName']['text'] ?? $nameFromUrl;
                        $address = $top['formattedAddress'] ?? '';
                        if (isset($top['location']['latitude'], $top['location']['longitude'])) {
                            $lat = (float) $top['location']['latitude'];
                            $lng = (float) $top['location']['longitude'];
                        }
                        $source = 'google_places_text';
                        $placeFound = true;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Google Places Text Search error: '.$e->getMessage());
            }
        }

        // d. Jika hanya koordinat (atau text search belum dapat): panggil Nearby Search, includedTypes lodging, radius 50 m
        if ($apiKey && ! $placeFound && $coords) {
            try {
                $payload = [
                    'includedTypes' => ['lodging'],
                    'locationRestriction' => [
                        'circle' => [
                            'center' => [
                                'latitude' => $coords['lat'],
                                'longitude' => $coords['lng'],
                            ],
                            'radius' => 50.0,
                        ],
                    ],
                    'rankPreference' => 'DISTANCE',
                    'languageCode' => 'id',
                    'maxResultCount' => 5,
                ];

                $resNear = Http::timeout(5)->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location',
                    'Content-Type' => 'application/json',
                ])->post('https://places.googleapis.com/v1/places:searchNearby', $payload);

                if ($resNear->ok()) {
                    $places = $resNear->json('places') ?? [];
                    if (! empty($places)) {
                        $top = $places[0];
                        $name = $top['displayName']['text'] ?? null;
                        $address = $top['formattedAddress'] ?? '';
                        if (isset($top['location']['latitude'], $top['location']['longitude'])) {
                            $lat = (float) $top['location']['latitude'];
                            $lng = (float) $top['location']['longitude'];
                        }
                        $source = 'google_places_nearby';
                        $placeFound = true;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Google Places Nearby Search error: '.$e->getMessage());
            }
        }

        // f. Jika Places tidak menemukan apa pun: fallback ke nama dari URL, lalu reverse geocoding (Nominatim / Photon)
        if (! $placeFound) {
            if (! empty($nameFromUrl)) {
                $name = $nameFromUrl;
                $source = 'url_name';
            }

            if ($lat !== null && $lng !== null) {
                $rev = $this->lookupReverseName($lat, $lng);
                if (empty($address)) {
                    $address = $rev['address'] ?? '';
                }
                if (empty($name)) {
                    $name = ! empty($rev['name']) ? $rev['name'] : (! empty($address) ? $address : ('Titik Koordinat ('.round($lat, 4).', '.round($lng, 4).')'));
                    $source = 'osm_reverse';
                }
            }
        }

        if (empty($name)) {
            $name = 'Titik Penjemputan ('.round($lat, 4).', '.round($lng, 4).')';
        }

        if ($lat === null || $lng === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Koordinat titik penjemputan tidak ditemukan dalam link tersebut.',
                'url' => $finalUrl,
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'name' => $name,
            'address' => $address,
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'source' => $source,
            'url' => $finalUrl,
        ]);
    }

    /**
     * Alias untuk kompatibilitas rute lama
     */
    public function resolveMapLink(Request $request)
    {
        return $this->resolvePlace($request);
    }

    /**
     * Alias route lama agar kompatibel
     */
    public function resolveLink(Request $r)
    {
        return $this->resolveMapLink($r);
    }

    /**
     * Pencarian nama penginapan / hotel / alamat penjemputan.
     * Urutan sumber:
     * 1. Google Places (hanya jika GOOGLE_MAPS_API_KEY terisi; jika kosong/gagal lewati secara diam-diam).
     * 2. File hotels.json lokal (pencocokan tidak peka huruf besar/kecil, abaikan kata wilayah, toleran typo).
     * 3. Photon Komoot API (https://photon.komoot.io/api/?q=...&limit=5&lat=-7.6&lon=110.43).
     * 4. Jika kosong: kembalikan hasil kosong tanpa error teknis.
     */
    public function placesSearch(Request $request)
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 3) {
            return response()->json(['ok' => true, 'results' => [], 'source' => 'none']);
        }

        $cacheKey = 'places_search_v4_'.md5(mb_strtolower($query));
        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        // 1. Coba Google Places jika key tersedia di backend (lewati diam-diam jika kosong atau gagal)
        $key = $this->apiKey();
        if (! empty($key)) {
            try {
                $body = [
                    'textQuery' => $query,
                    'languageCode' => 'id',
                    'regionCode' => 'ID',
                    'locationBias' => [
                        'circle' => [
                            'center' => [
                                'latitude' => -7.6000,
                                'longitude' => 110.4300,
                            ],
                            'radius' => 30000.0,
                        ],
                    ],
                ];

                $res = Http::withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.location',
                    'Content-Type' => 'application/json',
                ])->timeout(4)->post('https://places.googleapis.com/v1/places:searchText', $body);

                if ($res->ok()) {
                    $places = $res->json('places') ?? [];

                    // Retry tanpa kata wilayah jika kosong
                    if (empty($places)) {
                        $cleaned = trim(preg_replace('/\b(yogyakarta|jogja|yogya|diy|d\.i\.y|sleman|cangkringan)\b/i', '', $query));
                        $cleaned = trim(preg_replace('/[,\-\s]+/', ' ', $cleaned));
                        if (mb_strlen($cleaned) >= 3 && mb_strtolower($cleaned) !== mb_strtolower($query)) {
                            $body['textQuery'] = $cleaned;
                            $resRetry = Http::withHeaders([
                                'X-Goog-Api-Key' => $key,
                                'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.location',
                                'Content-Type' => 'application/json',
                            ])->timeout(4)->post('https://places.googleapis.com/v1/places:searchText', $body);
                            if ($resRetry->ok()) {
                                $places = $resRetry->json('places') ?? [];
                            }
                        }
                    }

                    if (! empty($places)) {
                        $results = [];
                        foreach ($places as $p) {
                            $name = $p['displayName']['text'] ?? 'Lokasi';
                            $address = $p['formattedAddress'] ?? '';
                            $lat = isset($p['location']['latitude']) ? (float) $p['location']['latitude'] : null;
                            $lng = isset($p['location']['longitude']) ? (float) $p['location']['longitude'] : null;

                            $results[] = [
                                'id' => $p['id'] ?? null,
                                'name' => $name,
                                'address' => $address,
                                'full_label' => trim($name.($address ? ', '.$address : '')),
                                'lat' => $lat,
                                'lng' => $lng,
                                'source' => 'google',
                            ];
                            if (count($results) >= 5) {
                                break;
                            }
                        }

                        if (! empty($results)) {
                            $data = ['ok' => true, 'results' => $results, 'source' => 'google'];
                            Cache::put($cacheKey, $data, 60);

                            return response()->json($data);
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Lewati Google secara diam-diam
                Log::info('Google Places skipped: '.$e->getMessage());
            }
        }

        // 2a. Sumber pencarian utama tanpa key: File hotels.json lokal
        $localHotels = $this->searchHotelsJson($query);
        if (! empty($localHotels)) {
            $data = [
                'ok' => true,
                'results' => array_slice($localHotels, 0, 5),
                'source' => 'local_json',
            ];
            Cache::put($cacheKey, $data, 60);

            return response()->json($data);
        }

        // 2b. Sumber cadangan: Photon Komoot API
        try {
            $photonResults = $this->searchPhoton($query);
            if (! empty($photonResults)) {
                $data = [
                    'ok' => true,
                    'results' => array_slice($photonResults, 0, 5),
                    'source' => 'photon',
                ];
                Cache::put($cacheKey, $data, 60);

                return response()->json($data);
            }
        } catch (\Throwable $e) {
            Log::info('Photon search skipped: '.$e->getMessage());
        }

        // 2c. Jika kosong: return data kosong tanpa error teknis
        $data = [
            'ok' => true,
            'results' => [],
            'source' => 'none',
        ];
        Cache::put($cacheKey, $data, 60);

        return response()->json($data);
    }

    /**
     * Cari hotel dari file hotels.json lokal.
     * Pencocokan tidak peka huruf besar/kecil, abaikan kata wilayah, toleran salah ketik ringan.
     */
    private function searchHotelsJson(string $query): array
    {
        $possiblePaths = [
            database_path('hotels.json'),
            database_path('data/hotels.json'),
            storage_path('app/hotels.json'),
            base_path('hotels.json'),
        ];

        $filePath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $filePath = $path;
                break;
            }
        }

        if (! $filePath) {
            return [];
        }

        $json = @file_get_contents($filePath);
        $hotels = json_decode($json, true);
        if (! is_array($hotels)) {
            return [];
        }

        $normalize = function (string $str): string {
            $str = mb_strtolower($str);
            $str = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $str);
            $str = preg_replace('/\b(yogyakarta|jogja|yogya|diy|d\.i\.y|sleman|cangkringan|pakem|indonesia)\b/u', ' ', $str);

            return trim(preg_replace('/\s+/', ' ', $str));
        };

        $cleanQuery = $normalize($query);
        if (empty($cleanQuery)) {
            $cleanQuery = trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($query))));
        }
        if (mb_strlen($cleanQuery) < 2) {
            return [];
        }

        $queryWords = array_values(array_filter(explode(' ', $cleanQuery), fn ($w) => mb_strlen($w) >= 2));

        // Kata umum yang tidak dipakai untuk membedakan hotel
        $generic = ['hotel', 'villa', 'vila', 'resort', 'homestay', 'penginapan', 'guest', 'house',
            'the', 'spa', 'and', 'resto', 'hostel', 'inn', 'lodge', 'cottage', 'kaliurang', 'merapi'];
        $queryDistinct = array_values(array_diff($queryWords, $generic)) ?: $queryWords;

        $matched = [];

        foreach ($hotels as $item) {
            $name = $item['nama'] ?? ($item['name'] ?? '');
            if (empty($name)) {
                continue;
            }

            $aliases = $item['alias'] ?? ($item['aliases'] ?? []);
            if (is_string($aliases)) {
                $aliases = array_map('trim', explode(',', $aliases));
            }
            if (! is_array($aliases)) {
                $aliases = [];
            }

            $address = $item['alamat'] ?? ($item['address'] ?? '');
            $lat = isset($item['lat']) ? (float) $item['lat'] : (isset($item['latitude']) ? (float) $item['latitude'] : null);
            $lng = isset($item['lng']) ? (float) $item['lng'] : (isset($item['longitude']) ? (float) $item['longitude'] : null);

            if ($lat === null || $lng === null) {
                continue;
            }

            $candidates = array_merge([$name], $aliases);
            $matchedThis = false;
            $score = 0;

            foreach ($candidates as $cand) {
                $cleanCand = $normalize($cand);
                if (empty($cleanCand)) {
                    continue;
                }

                // exact match
                if ($cleanCand === $cleanQuery) {
                    $matchedThis = true;
                    $score = max($score, 100);
                    break;
                }

                $candWords = array_values(array_filter(explode(' ', $cleanCand), fn ($w) => mb_strlen($w) >= 2));
                $candDistinct = array_values(array_diff($candWords, $generic)) ?: $candWords;

                // semua kata pembeda dari query harus ada di nama/alias
                $all = ! empty($queryDistinct);
                foreach ($queryDistinct as $qw) {
                    $found = false;
                    foreach ($candDistinct as $cw) {
                        if (str_contains($cw, $qw) || str_contains($qw, $cw)) {
                            $found = true;
                            break;
                        }
                        $len = max(mb_strlen($qw), mb_strlen($cw));
                        if ($len >= 4 && levenshtein($qw, $cw) <= ($len >= 7 ? 2 : 1)) {
                            $found = true;
                            break;
                        }
                    }
                    if (! $found) {
                        $all = false;
                        break;
                    }
                }
                if ($all) {
                    $matchedThis = true;
                    $score = max($score, 85);
                }
            }

            if ($matchedThis) {
                $matched[] = [
                    'score' => $score,
                    'item' => [
                        'id' => null,
                        'name' => $name,
                        'address' => $address,
                        'full_label' => trim($name.($address ? ', '.$address : '')),
                        'lat' => $lat,
                        'lng' => $lng,
                        'source' => 'local_json',
                    ],
                ];
            }
        }

        usort($matched, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_column($matched, 'item');
    }

    /**
     * Cari nama tempat via Photon Komoot API.
     * https://photon.komoot.io/api/?q={teks}&limit=5&lat=-7.6&lon=110.43
     */
    private function searchPhoton(string $query): array
    {
        $headers = [
            'User-Agent' => 'JeepWukirsari/1.0 (info@jeepwukirsari.id)',
            'Accept' => 'application/json',
        ];

        $callPhoton = function (string $text) use ($headers) {
            return Http::withHeaders($headers)->timeout(4)->get('https://photon.komoot.io/api/', [
                'q' => $text,
                'limit' => 5,
                'lat' => -7.6,
                'lon' => 110.43,
            ]);
        };

        $res = $callPhoton($query);
        $features = ($res->ok()) ? ($res->json('features') ?? []) : [];

        // Jika kosong, coba tanpa kata wilayah
        if (empty($features)) {
            $cleaned = trim(preg_replace('/\b(yogyakarta|jogja|yogya|diy|d\.i\.y|sleman|cangkringan)\b/i', '', $query));
            $cleaned = trim(preg_replace('/[,\-\s]+/', ' ', $cleaned));
            if (mb_strlen($cleaned) >= 3 && mb_strtolower($cleaned) !== mb_strtolower($query)) {
                $resClean = $callPhoton($cleaned);
                if ($resClean->ok()) {
                    $features = $resClean->json('features') ?? [];
                }
            }
        }

        $results = [];
        foreach ($features as $f) {
            $props = $f['properties'] ?? [];
            $coords = $f['geometry']['coordinates'] ?? null;
            if (! $coords || count($coords) < 2) {
                continue;
            }

            $lng = (float) $coords[0];
            $lat = (float) $coords[1];

            $name = $props['name'] ?? ($props['street'] ?? 'Lokasi');
            $parts = array_filter([
                $props['street'] ?? null,
                $props['district'] ?? null,
                $props['city'] ?? ($props['county'] ?? null),
                $props['state'] ?? null,
            ]);
            $address = implode(', ', $parts);
            if (empty($address) && ! empty($props['country'])) {
                $address = $props['country'];
            }

            $results[] = [
                'id' => null,
                'name' => $name,
                'address' => $address,
                'full_label' => trim($name.($address ? ', '.$address : '')),
                'lat' => $lat,
                'lng' => $lng,
                'source' => 'photon',
            ];

            if (count($results) >= 5) {
                break;
            }
        }

        return $results;
    }

    /**
     * Alias route lama searchLocation
     */
    public function searchLocation(Request $request)
    {
        return $this->placesSearch($request);
    }

    /**
     * A.1 Place Details untuk mengambil lat/lng dari saran Google Places
     * Header X-Goog-FieldMask: id,displayName,formattedAddress,location
     */
    public function placesDetail(Request $request)
    {
        $placeId = trim((string) $request->query('id', ''));
        $sessionToken = trim((string) $request->query('session_token', ''));

        if (empty($placeId)) {
            return response()->json(['ok' => false, 'message' => 'ID tempat wajib diisi'], 422);
        }

        $key = $this->apiKey();
        if (! $key) {
            return response()->json(['ok' => false, 'message' => 'Layanan Google Places belum aktif'], 503);
        }

        $cleanId = str_replace('places/', '', $placeId);
        $cacheKey = 'places_detail_'.md5($cleanId);

        $data = Cache::remember($cacheKey, 3600, function () use ($cleanId, $sessionToken, $key) {
            try {
                $url = "https://places.googleapis.com/v1/places/{$cleanId}";
                $params = [];
                if (! empty($sessionToken)) {
                    $params['sessionToken'] = $sessionToken;
                }

                $res = Http::withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'id,displayName,formattedAddress,location',
                ])->timeout(5)->get($url, $params);

                if ($res->ok()) {
                    $json = $res->json();
                    $lat = $json['location']['latitude'] ?? null;
                    $lng = $json['location']['longitude'] ?? null;
                    $name = $json['displayName']['text'] ?? null;
                    $address = $json['formattedAddress'] ?? '';

                    if ($lat !== null && $lng !== null) {
                        return [
                            'ok' => true,
                            'lat' => (float) $lat,
                            'lng' => (float) $lng,
                            'name' => $name,
                            'address' => $address,
                            'source' => 'google',
                        ];
                    }
                } else {
                    Log::info('Google Place Details error: '.$res->status().' '.$res->body());
                }
            } catch (\Throwable $e) {
                Log::warning('Google Place Details exception: '.$e->getMessage());
            }

            return ['ok' => false, 'message' => 'Detail lokasi tidak ditemukan'];
        });

        return response()->json($data);
    }

    /**
     * Reverse geocoding (lat, lng -> nama hotel / alamat)
     * Prioritas: Google Places Nearby (hotel terdekat) -> Photon/Nominatim
     */
    /**
     * Reverse geocoding (lat, lng -> nama hotel / alamat)
     * Prioritas: Google Places Nearby (hotel terdekat) -> Photon/Nominatim
     */
    public function reverseLocation(Request $request)
    {
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');
        $acc = (float) $request->query('accuracy', 0);

        if (! $lat || ! $lng || $lat < -11.5 || $lat > 6.5 || $lng < 94 || $lng > 141.5) {
            return response()->json(['ok' => false, 'name' => null, 'address' => null, 'places' => []], 422);
        }

        $cacheKey = 'geo_rev_v4_'.round($lat, 4).'_'.round($lng, 4).'_'.(int) min($acc, 300);
        if ($cached = Cache::get($cacheKey)) {
            return response()->json($cached);
        }

        // radius mengikuti akurasi GPS (min 50 m, max 300 m)
        $radius = min(max($acc, 50), 300);
        $places = $this->nearbyPlaces($lat, $lng, $radius);

        foreach ($places as &$p) {
            $p['distance_m'] = (int) round($this->haversineKm($lat, $lng, $p['lat'], $p['lng']) * 1000);
        }
        unset($p);
        usort($places, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);

        $best = $places[0] ?? null;
        // hanya auto-pilih jika GPS cukup akurat DAN hotel sangat dekat
        $confident = $best && $acc > 0 && $acc <= 50 && $best['distance_m'] <= 40;

        $rev = $this->lookupReverseName($lat, $lng);

        $data = [
            'ok' => true,
            'lat' => $lat,          // koordinat ASLI user, jangan ditimpa
            'lng' => $lng,
            'accuracy' => $acc,
            'confident' => $confident,
            'name' => $confident ? $best['name'] : null,
            'address' => $confident ? $best['address'] : ($rev['address'] ?? null),
            'places' => array_slice($places, 0, 5), // saran untuk dipilih user
            'source' => $confident ? 'google' : ($rev['source'] ?? 'none'),
            'attribution' => '© OpenStreetMap contributors',
        ];

        Cache::put($cacheKey, $data, now()->addHours(6));

        return response()->json($data);
    }

    /**
     * Helper: cari tempat terdekat (hotel dulu) via Google Places Nearby Search (New)
     */
    private function nearbyPlaces(float $lat, float $lng, float $radius = 100.0): array
    {
        $key = $this->apiKey();
        if (! $key) {
            return [];
        }

        try {
            $res = Http::timeout(6)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.location',
            ])->post('https://places.googleapis.com/v1/places:searchNearby', [
                'includedTypes' => ['lodging'],
                'maxResultCount' => 10,
                'rankPreference' => 'DISTANCE',
                'languageCode' => 'id',
                'locationRestriction' => ['circle' => [
                    'center' => ['latitude' => $lat, 'longitude' => $lng],
                    'radius' => $radius,
                ]],
            ]);
            $found = $res->ok() ? ($res->json('places') ?? []) : [];
        } catch (\Throwable $e) {
            Log::info('Nearby error: '.$e->getMessage());
            $found = [];
        }

        $places = [];
        foreach ($found as $p) {
            $name = $p['displayName']['text'] ?? null;
            $plat = $p['location']['latitude'] ?? null;
            $plng = $p['location']['longitude'] ?? null;
            if (! $name || $plat === null || $plng === null) {
                continue;
            }
            $places[] = ['name' => $name, 'address' => $p['formattedAddress'] ?? '', 'lat' => (float) $plat, 'lng' => (float) $plng];
        }

        return $places;
    }

    /**
     * Helper: Ekstrak nama tempat dari URL Google Maps (e.g. /place/Mas+Dedi+Servis+HP)
     */
    private function extractPlaceNameFromUrl(string $url): ?string
    {
        $decoded = urldecode($url);
        if (preg_match('#/place/([^/@?]+)#', $decoded, $m)) {
            $name = trim(str_replace('+', ' ', $m[1]));
            if (! empty($name) && ! preg_match('#^-?\d+\.\d+#', $name)) {
                return $name;
            }
        }
        if (preg_match('#[?&]q=([^&@]+)#', $decoded, $m)) {
            $name = trim(str_replace('+', ' ', $m[1]));
            if (! empty($name) && ! preg_match('#^-?\d+\.\d+#', $name)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Helper: Ekstrak koordinat numerik dari teks URL
     */
    private function extractCoordinatesFromText(string $text): ?array
    {
        $decoded = urldecode($text);

        // 1. !3dLAT!4dLNG
        if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{2,3}\.\d+)/', $decoded, $m)) {
            return ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
        }

        // 2. @LAT,LNG
        if (preg_match('/@(-?\d{1,2}\.\d+),\s*(-?\d{2,3}\.\d+)/', $decoded, $m)) {
            return ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
        }

        // 3. ?q=LAT,LNG atau query=LAT,LNG atau ll=LAT,LNG
        if (preg_match('/[?&](?:q|query|ll|destination)=(-?\d{1,2}\.\d+)[,\s+]+(-?\d{2,3}\.\d+)/', $decoded, $m)) {
            return ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
        }

        // 4. Standalone coords
        if (preg_match('/^(-?\d{1,2}\.\d+)[,\s]+(-?\d{2,3}\.\d+)$/', trim($decoded), $m)) {
            return ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
        }

        return null;
    }

    /**
     * Helper: Reverse geocode nama tempat
     */
    private function lookupReverseName(float $lat, float $lng): array
    {
        $cacheKey = 'rev_lookup_'.round($lat, 4).'_'.round($lng, 4);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($lat, $lng) {
            $lodging = ['hotel', 'guest_house', 'hostel', 'motel', 'apartment', 'chalet', 'resort', 'villa', 'homestay'];
            $headers = ['User-Agent' => 'JeepWukirsari/1.0 (info@jeepwukirsari.id)', 'Accept' => 'application/json'];

            // 1. Photon Reverse
            try {
                $res = Http::withHeaders($headers)->timeout(3)->get('https://photon.komoot.io/reverse', ['lat' => $lat, 'lon' => $lng]);
                if ($res->ok() && ! empty($res->json('features'))) {
                    $props = $res->json('features.0.properties') ?? [];
                    $isLodging = ($props['osm_key'] ?? '') === 'tourism' && in_array($props['osm_value'] ?? '', $lodging, true);
                    $area = implode(', ', array_filter([
                        $props['street'] ?? null,
                        $props['district'] ?? null,
                        $props['city'] ?? ($props['county'] ?? null),
                    ]));

                    if ($isLodging && ! empty($props['name'])) {
                        return ['name' => $props['name'], 'address' => trim($props['name'].($area ? ', '.$area : '')), 'source' => 'photon'];
                    }
                    if ($area !== '') {
                        return ['name' => $props['name'] ?? null, 'address' => $area, 'source' => 'photon'];
                    }
                }
            } catch (\Throwable $e) {
            }

            // 2. Fallback Nominatim Reverse
            try {
                $res = Http::withHeaders($headers)->timeout(4)->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat' => $lat, 'lon' => $lng, 'format' => 'jsonv2', 'addressdetails' => 1,
                ]);
                if ($res->ok()) {
                    $d = $res->json();
                    $addr = $d['address'] ?? [];
                    $isLodging = ($d['category'] ?? '') === 'tourism' && in_array($d['type'] ?? '', $lodging, true);
                    $area = implode(', ', array_filter([
                        $addr['road'] ?? null,
                        $addr['suburb'] ?? ($addr['village'] ?? null),
                        $addr['county'] ?? ($addr['city'] ?? null),
                    ]));

                    if ($isLodging && ! empty($d['name'])) {
                        return ['name' => $d['name'], 'address' => trim($d['name'].($area ? ', '.$area : '')), 'source' => 'nominatim'];
                    }
                    if ($area !== '') {
                        return ['name' => $d['name'] ?? null, 'address' => $area, 'source' => 'nominatim'];
                    }
                }
            } catch (\Throwable $e) {
            }

            return ['name' => null, 'address' => null, 'source' => 'none'];
        });
    }

    public function nearbyLodging(Request $request)
    {
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');
        if (! $lat || ! $lng) {
            return response()->json(['places' => []]);
        }

        $cacheKey = 'nearby_lodging_osm_'.round($lat, 2).'_'.round($lng, 2);
        if ($cached = Cache::get($cacheKey)) {
            return response()->json(['places' => $cached]);
        }

        $places = [];
        try {
            $q = '[out:json][timeout:10];nwr(around:3000,'.$lat.','.$lng.')'
               .'[tourism~"hotel|guest_house|hostel|motel|apartment|chalet"][name];out center 40;';
            $res = Http::timeout(12)->asForm()->post('https://overpass-api.de/api/interpreter', ['data' => $q]);

            foreach (($res->json('elements') ?? []) as $e) {
                $plat = $e['lat'] ?? ($e['center']['lat'] ?? null);
                $plng = $e['lon'] ?? ($e['center']['lon'] ?? null);
                $name = $e['tags']['name'] ?? null;
                if (! $name || $plat === null || $plng === null) {
                    continue;
                }
                $places[] = ['name' => $name, 'address' => '', 'lat' => (float) $plat, 'lng' => (float) $plng];
            }
        } catch (\Throwable $e) {
            Log::info('Overpass lodging error: '.$e->getMessage());
        }

        if ($places) {
            Cache::put($cacheKey, $places, now()->addHours(12));
        }

        return response()->json(['places' => $places]);
    }
}
