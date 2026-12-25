<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'qr_token',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_notes',
        'package_id',
        'slot_id',
        'trip_date',
        'jeep_quantity',
        'passenger_count',
        'arrival_type',
        'pickup_zone_id',
        'pickup_address',
        'package_subtotal',
        'pickup_fee',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'payment_mode',
        'booking_status',
        'lock_expires_at',
        'snap_token',
    ];

    protected static function booted()
    {
        static::creating(function ($booking) {
            if (Schema::hasColumn('bookings', 'qr_token')) {
                if (empty($booking->qr_token)) {
                    $booking->qr_token = 'WKR-QR-'.strtoupper(Str::random(20)).'-'.time();
                }
            }
        });
    }

    protected $casts = [
        'trip_date' => 'date',
        'package_subtotal' => 'float',
        'pickup_fee' => 'float',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'remaining_amount' => 'float',
        'lock_expires_at' => 'datetime',
    ];

    public const STATUS_PENDING_PAYMENT = ['PENDING', 'WAITING_CONFIRMATION'];

    public const STATUS_TICKET_ELIGIBLE = ['FULL_PAID', 'DP_PAID', 'COMPLETED'];

    public function isPendingPayment(): bool
    {
        return in_array($this->booking_status, self::STATUS_PENDING_PAYMENT, true);
    }

    public function isPaidTicketReady(): bool
    {
        return in_array($this->booking_status, ['FULL_PAID', 'DP_PAID'], true);
    }

    public function isCompleted(): bool
    {
        return $this->booking_status === 'COMPLETED';
    }

    public function isCancelled(): bool
    {
        return $this->booking_status === 'CANCELLED';
    }

    public function allowsAccess(?User $user, Request $request, bool $allowQrToken = false): bool
    {
        if ($user && $user->isAdmin()) {
            return true;
        }

        if (
            $user &&
            $user->email_verified_at !== null &&
            ! empty($this->customer_email) &&
            strcasecmp(trim((string) $user->email), trim((string) $this->customer_email)) === 0
        ) {
            return true;
        }

        if ($request->hasSession()) {
            if ($request->session()->get('pending_booking_code') === $this->booking_code) {
                return true;
            }
            $allowed = (array) $request->session()->get('allowed_booking_codes', []);
            if (in_array($this->booking_code, $allowed, true)) {
                return true;
            }
        }

        if ($allowQrToken && ! empty($this->qr_token)) {
            $token = (string) $request->query('token', '');
            if ($token !== '' && hash_equals((string) $this->qr_token, $token)) {
                return true;
            }
        }

        return false;
    }

    public function getMaskedCustomerNameAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->customer_name)) ?: [];

        return implode(' ', array_map(static function (string $w): string {
            $len = mb_strlen($w);
            if ($len <= 2) {
                return mb_substr($w, 0, 1).str_repeat('*', max(1, $len - 1));
            }

            return mb_substr($w, 0, 2).str_repeat('*', $len - 2);
        }, array_filter($words)));
    }

    public function cashDisabledReason(): ?string
    {
        if ((int) $this->jeep_quantity > 1) {
            return 'Tidak tersedia untuk pemesanan lebih dari 1 Jeep. Silakan pilih DP 30% atau Lunas 100% via BRI VA / DANA.';
        }

        if ($this->trip_date) {
            $maxCashDate = now('Asia/Jakarta')->addDay()->format('Y-m-d');
            $tripDateStr = $this->trip_date instanceof \DateTimeInterface
                ? $this->trip_date->format('Y-m-d')
                : Carbon::parse($this->trip_date, 'Asia/Jakarta')->format('Y-m-d');
            if ($tripDateStr > $maxCashDate) {
                return 'Pembayaran tunai di loket hanya tersedia untuk jadwal hari H dan H-1. Silakan pilih pembayaran online (BRI VA / DANA).';
            }
        }

        return null;
    }

    public function canPayCash(): bool
    {
        return $this->cashDisabledReason() === null;
    }

    public function hasTicketAccess(): bool
    {
        return in_array($this->booking_status, self::STATUS_TICKET_ELIGIBLE, true);
    }

    public function canWriteReview(array $reviewedPackageIds = []): bool
    {
        if (! $this->isCompleted()) {
            return false;
        }

        if (! Route::has('reviews.index')) {
            return false;
        }

        if ($this->package_id && in_array((int) $this->package_id, $reviewedPackageIds, true)) {
            return false;
        }

        return true;
    }

    public function package()
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function slot()
    {
        return $this->belongsTo(ScheduleSlot::class, 'slot_id');
    }

    public function pickupZone()
    {
        return $this->belongsTo(PickupZone::class, 'pickup_zone_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function manualPayments()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'MANUAL_BPD_DIY');
    }

    public function latestManualPayment()
    {
        return $this->hasOne(Payment::class)->where('payment_type', 'MANUAL_BPD_DIY')->latestOfMany();
    }

    public function assignments()
    {
        return $this->hasMany(BookingAssignment::class);
    }

    /**
     * URL Bukti Transfer Pelanggan (jika ada bukti upload)
     */
    public function getProofUrlAttribute(): ?string
    {
        foreach ($this->payments as $payment) {
            if (is_array($payment->payload_response) && ! empty($payment->payload_response['proof_url'])) {
                return asset($payment->payload_response['proof_url']);
            }
        }

        return null;
    }

    /**
     * Nama Pengirim Rekening / Struk Bukti Transfer
     */
    public function getSenderNameAttribute(): ?string
    {
        foreach ($this->payments as $payment) {
            if (is_array($payment->payload_response) && ! empty($payment->payload_response['sender_name'])) {
                return $payment->payload_response['sender_name'];
            }
        }

        return null;
    }

    /**
     * Bank Asal Pengirim Bukti Transfer
     */
    public function getSenderBankAttribute(): ?string
    {
        foreach ($this->payments as $payment) {
            if (! empty($payment->sender_bank)) {
                return $payment->sender_bank;
            }
            if (is_array($payment->payload_response) && ! empty($payment->payload_response['sender_bank'])) {
                return $payment->payload_response['sender_bank'];
            }
        }

        return null;
    }

    /**
     * Saluran / Channel Metode Pembayaran (e.g. BRI, BCA, DANA, QRIS, dll.)
     */
    public function getPaymentChannelAttribute(): string
    {
        // 1. Cek dari record pembayaran yang ada
        $payment = $this->payments->sortByDesc('id')->first();

        if ($payment) {
            // A. Cek sender_bank (Transfer manual / e-wallet pengirim)
            $senderBank = $payment->sender_bank
                ?? ($payment->payload_response['sender_bank'] ?? null);

            if ($senderBank && ! empty(trim($senderBank))) {
                $sb = trim($senderBank);
                $upper = strtoupper($sb);
                if (str_contains($upper, 'BCA')) {
                    return 'Bank BCA';
                }
                if (str_contains($upper, 'BRI')) {
                    return 'Bank BRI';
                }
                if (str_contains($upper, 'BNI')) {
                    return 'Bank BNI';
                }
                if (str_contains($upper, 'MANDIRI')) {
                    return 'Bank Mandiri';
                }
                if (str_contains($upper, 'BSI') || str_contains($upper, 'SYARIAH INDONESIA')) {
                    return 'Bank Syariah Indonesia (BSI)';
                }
                if (str_contains($upper, 'BPD')) {
                    return 'Bank BPD DIY';
                }
                if (str_contains($upper, 'CIMB')) {
                    return 'Bank CIMB Niaga';
                }
                if (str_contains($upper, 'PERMATA')) {
                    return 'Bank Permata';
                }
                if (str_contains($upper, 'DANA')) {
                    return 'DANA (E-Wallet)';
                }
                if (str_contains($upper, 'GOPAY')) {
                    return 'GoPay (E-Wallet)';
                }
                if (str_contains($upper, 'OVO')) {
                    return 'OVO (E-Wallet)';
                }
                if (str_contains($upper, 'SHOPEE')) {
                    return 'ShopeePay (E-Wallet)';
                }
                if (str_contains($upper, 'LINKAJA')) {
                    return 'LinkAja (E-Wallet)';
                }
                if (str_contains($upper, 'QRIS')) {
                    return 'QRIS';
                }

                return ucwords(strtolower($sb));
            }

            // B. Cek payment_method atau payment_type
            $rawMethod = strtolower($payment->payment_method ?? $payment->payment_type ?? '');

            if (str_contains($rawMethod, 'bri')) {
                return 'Bank BRI (VA)';
            }
            if (str_contains($rawMethod, 'bca')) {
                return 'Bank BCA (VA)';
            }
            if (str_contains($rawMethod, 'bni')) {
                return 'Bank BNI (VA)';
            }
            if (str_contains($rawMethod, 'mandiri') || str_contains($rawMethod, 'echannel')) {
                return 'Bank Mandiri';
            }
            if (str_contains($rawMethod, 'permata')) {
                return 'Bank Permata (VA)';
            }
            if (str_contains($rawMethod, 'bpd')) {
                return 'Bank BPD DIY';
            }
            if (str_contains($rawMethod, 'dana')) {
                return 'DANA (E-Wallet)';
            }
            if (str_contains($rawMethod, 'gopay')) {
                return 'GoPay (E-Wallet)';
            }
            if (str_contains($rawMethod, 'shopee')) {
                return 'ShopeePay';
            }
            if (str_contains($rawMethod, 'qris')) {
                return 'QRIS';
            }
            if (str_contains($rawMethod, 'cash') || str_contains($rawMethod, 'tunai')) {
                return 'Tunai di Loket';
            }

            // C. Cek payload_response dari payment gateway Midtrans
            if (is_array($payment->payload_response)) {
                $resp = $payment->payload_response;
                if (! empty($resp['va_numbers'][0]['bank'])) {
                    return 'Bank '.strtoupper($resp['va_numbers'][0]['bank']).' (VA)';
                }
                if (! empty($resp['bank'])) {
                    return 'Bank '.strtoupper($resp['bank']).' (VA)';
                }
                if (! empty($resp['payment_type'])) {
                    $pt = strtolower($resp['payment_type']);
                    if ($pt === 'qris') {
                        return 'QRIS';
                    }
                    if ($pt === 'gopay') {
                        return 'GoPay';
                    }
                    if ($pt === 'shopeepay') {
                        return 'ShopeePay';
                    }
                    if ($pt === 'bank_transfer') {
                        return 'Transfer Bank';
                    }
                }
            }

            if (! empty($payment->payment_method) && ! str_starts_with($payment->payment_method, 'midtrans')) {
                return ucwords(str_replace(['_', '-'], ' ', $payment->payment_method));
            }
        }

        // Fallback berdasarkan status booking
        if (in_array($this->booking_status, ['FULL_PAID', 'DP_PAID'])) {
            return 'Transfer Bank / Midtrans';
        }

        return 'Menunggu Pembayaran';
    }
}
