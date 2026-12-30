<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'icon_type',
        'link',
        'is_read',
        'metadata',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope untuk notifikasi yang belum dibaca
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope untuk aktivitas terbaru
     */
    public function scopeRecent(Builder $query, int $limit = 20): Builder
    {
        return $query->orderBy('id', 'desc')->limit($limit);
    }

    /**
     * Bersihkan judul aktivitas dari emoji dan simbol piktograf (Extended_Pictographic)
     */
    public static function cleanTitle(?string $title): string
    {
        $cleaned = preg_replace('/[\p{Extended_Pictographic}\x{FE00}-\x{FE0F}\x{200D}]+/u', '', (string) $title);

        return trim((string) preg_replace('/\s+/u', ' ', (string) $cleaned));
    }

    /**
     * Format waktu relatif seragam berbahasa Indonesia (mis. "5 menit lalu", "3 jam lalu")
     */
    public static function relativeTime($date): string
    {
        if (! $date) {
            return '';
        }

        $dt = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $diff = max(0, (int) $dt->diffInSeconds(now()));

        if ($diff < 60) {
            return 'baru saja';
        }
        if ($diff < 3600) {
            return floor($diff / 60).' menit lalu';
        }
        if ($diff < 86400) {
            return floor($diff / 3600).' jam lalu';
        }
        if ($diff < 604800) {
            return floor($diff / 86400).' hari lalu';
        }
        if ($diff < 2592000) {
            return floor($diff / 604800).' minggu lalu';
        }
        if ($diff < 31536000) {
            return floor($diff / 2592000).' bulan lalu';
        }

        return floor($diff / 31536000).' tahun lalu';
    }

    /**
     * Catat notifikasi: Ada booking baru
     */
    public static function logBookingNew(Booking $booking): self
    {
        $pkgName = $booking->package?->name ?? 'Paket Trip';
        $tripDate = $booking->trip_date ? $booking->trip_date->format('d M Y') : '-';

        return self::create([
            'user_id' => $booking->user_id ?? Auth::id(),
            'type' => 'BOOKING_NEW',
            'title' => 'Pesanan Baru Masuk! 🎉',
            'message' => "Wisatawan {$booking->customer_name} baru saja memesan {$pkgName} untuk trip tanggal {$tripDate}. Rincian: {$booking->jeep_quantity} unit Jeep ({$booking->passenger_count} orang penumpang). Kode: #{$booking->booking_code}.",
            'icon_type' => 'booking',
            'link' => route('admin.bookings', ['search' => $booking->booking_code]),
            'is_read' => false,
            'metadata' => [
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'customer_name' => $booking->customer_name,
                'package_name' => $pkgName,
                'jeep_quantity' => $booking->jeep_quantity,
            ],
        ]);
    }

    /**
     * Catat notifikasi: Ada pembayaran berhasil
     */
    public static function logPaymentSuccess(Booking $booking, float $amount, string $channel = 'Midtrans Gateway', ?array $extraMetadata = null): self
    {
        $formattedAmount = 'Rp '.number_format($amount, 0, ',', '.');
        $statusLabel = $booking->booking_status === 'FULL_PAID' ? 'LUNAS (100%)' : 'Uang Muka DP (30%)';
        $actor = Auth::user();
        $isAdminActor = $actor && $actor->role === 'admin';
        $adminSuffix = $isAdminActor ? " (diproses oleh {$actor->name})" : '';

        $metadata = array_merge([
            'booking_id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'amount' => $amount,
            'channel' => $channel,
            'booking_status' => $booking->booking_status,
        ], $isAdminActor ? [
            'admin_id' => $actor->id,
            'admin_name' => $actor->name,
        ] : [], $extraMetadata ?? []);

        return self::create([
            'user_id' => Auth::id(),
            'type' => 'PAYMENT_SUCCESS',
            'title' => 'Pembayaran Berhasil Diterima 💰',
            'message' => "Uang pembayaran {$statusLabel} sebesar {$formattedAmount} berhasil diterima melalui {$channel}{$adminSuffix} untuk booking #{$booking->booking_code} atas nama {$booking->customer_name}.",
            'icon_type' => 'payment',
            'link' => route('admin.bookings', ['search' => $booking->booking_code]),
            'is_read' => false,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Catat notifikasi: Ada pembatalan booking
     */
    public static function logBookingCancelled(Booking $booking, string $actor = 'Admin Loket', ?array $extraMetadata = null): self
    {
        $admin = Auth::user();
        $isAdminActor = $admin && $admin->role === 'admin';

        $metadata = array_merge([
            'booking_id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'customer_name' => $booking->customer_name,
            'actor' => $actor,
        ], $isAdminActor ? [
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
        ] : [], $extraMetadata ?? []);

        return self::create([
            'user_id' => Auth::id(),
            'type' => 'BOOKING_CANCELLED',
            'title' => 'Pesanan Dibatalkan ❌',
            'message' => "Pemesanan #{$booking->booking_code} atas nama {$booking->customer_name} telah dibatalkan ({$actor}). Kuota armada Jeep terkait telah otomatis dibebaskan kembali.",
            'icon_type' => 'cancel',
            'link' => route('admin.bookings', ['search' => $booking->booking_code]),
            'is_read' => false,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Catat notifikasi: Jadwal sudah penuh
     */
    public static function logScheduleFull(ScheduleSlot|string $slot, string $tripDate, int $totalJeeps = 20): self
    {
        $slotLabel = is_object($slot) ? $slot->slot_label : $slot;

        return self::create([
            'user_id' => Auth::id(),
            'type' => 'SCHEDULE_FULL',
            'title' => 'Peringatan: Kuota Jadwal Penuh! ⚠️',
            'message' => "Kapasitas armada untuk sesi {$slotLabel} pada tanggal {$tripDate} telah mencapai kuota maksimal ({$totalJeeps}/{$totalJeeps} Jeep terisi). Pemesanan baru pada jam tersebut otomatis ditutup sementara.",
            'icon_type' => 'schedule',
            'link' => route('admin.schedules'),
            'is_read' => false,
            'metadata' => [
                'slot' => $slotLabel,
                'trip_date' => $tripDate,
                'total_jeeps' => $totalJeeps,
            ],
        ]);
    }

    /**
     * Catat riwayat aktivitas admin
     */
    public static function logAdmin(string $title, string $message, string $iconType = 'admin', ?string $link = null, ?array $metadata = null, bool $appendIcon = true): self
    {
        $admin = Auth::user();
        $adminName = $admin ? $admin->name : 'Admin Loket';
        $finalTitle = $appendIcon ? "{$title} 👤" : self::cleanTitle($title);
        $mergedMetadata = array_merge([
            'admin_id' => $admin?->id,
            'admin_name' => $adminName,
        ], $metadata ?? []);

        return self::create([
            'user_id' => $admin?->id,
            'type' => 'ADMIN_ACTION',
            'title' => $finalTitle,
            'message' => "{$adminName}: {$message}",
            'icon_type' => $iconType,
            'link' => $link,
            'is_read' => false,
            'metadata' => $mergedMetadata,
        ]);
    }

    /**
     * Ambil ringkasan riwayat penanganan admin untuk sekumpulan booking (ActivityLog + payload payment).
     *
     * @return array<int, array<int, array{action: string, admin: string, time: string}>>
     */
    public static function bookingAdminHistoryMap(Collection $bookings): array
    {
        $bookingIds = $bookings->pluck('id')->filter()->map(fn ($id) => (int) $id)->values()->all();
        if (empty($bookingIds)) {
            return [];
        }

        $codeToId = [];
        foreach ($bookings as $b) {
            if (! empty($b->booking_code)) {
                $codeToId[strtoupper((string) $b->booking_code)] = (int) $b->id;
            }
        }
        $bookingCodes = array_keys($codeToId);

        $logs = self::with('user')
            ->whereIn('type', ['ADMIN_ACTION', 'PAYMENT_SUCCESS', 'BOOKING_CANCELLED'])
            ->where(function (Builder $q) use ($bookingIds, $bookingCodes) {
                $q->whereIn('metadata->booking_id', $bookingIds);
                foreach ($bookingCodes as $code) {
                    $q->orWhere('message', 'like', "%#{$code}%");
                }
            })
            ->orderBy('id', 'asc')
            ->get();

        $history = [];
        $seenSignatures = [];

        foreach ($logs as $log) {
            $meta = is_array($log->metadata) ? $log->metadata : [];
            $bid = isset($meta['booking_id']) ? (int) $meta['booking_id'] : 0;

            if ($bid === 0 && preg_match('/#(WKR-[A-Z0-9\-]+)/i', (string) $log->message, $m)) {
                $bid = $codeToId[strtoupper($m[1])] ?? 0;
            }

            if ($bid === 0 || ! in_array($bid, $bookingIds, true)) {
                continue;
            }

            $adminName = trim((string) ($meta['admin_name'] ?? ''));
            if ($adminName === '' && $log->user && ($log->user->role === 'admin' || $log->type === 'ADMIN_ACTION')) {
                $adminName = trim((string) $log->user->name);
            }
            if ($adminName === '' && $log->type === 'BOOKING_CANCELLED') {
                $actor = trim((string) ($meta['actor'] ?? ''));
                if (str_starts_with($actor, 'Admin:')) {
                    $adminName = trim(substr($actor, 6));
                }
            }

            if ($adminName === '') {
                continue;
            }

            $actionLabel = match ($log->type) {
                'BOOKING_CANCELLED' => 'Pembatalan Booking',
                'PAYMENT_SUCCESS' => (
                    str_contains(strtolower((string) $log->message), 'pelunasan') ||
                    str_contains(strtolower((string) ($meta['channel'] ?? '')), 'pelunasan') ||
                    str_contains(strtolower((string) ($meta['source'] ?? '')), 'settle')
                ) ? 'Pelunasan Loket' : 'Konfirmasi Pembayaran',
                default => self::cleanTitle($log->title) ?: 'Tindakan Admin',
            };

            $timeLabel = $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i').' WIB' : '-';
            $sig = $bid.'|'.strtolower($adminName).'|'.$actionLabel.'|'.($log->created_at?->format('Y-m-d H:i') ?? '');
            if (isset($seenSignatures[$sig])) {
                continue;
            }
            $seenSignatures[$sig] = true;

            $history[$bid][] = [
                'action' => $actionLabel,
                'admin' => $adminName,
                'time' => $timeLabel,
            ];
        }

        // Fallback dari payload_response payment untuk data historis sebelum standarisasi ActivityLog
        $paymentStageKeys = [
            ['verified_by_admin_name', 'verified_at', 'Konfirmasi Pembayaran'],
            ['confirmed_by_admin_name', 'confirmed_at', 'Konfirmasi Pembayaran'],
            ['settled_by_admin_name', 'settled_at', 'Pelunasan Loket'],
            ['rejected_by_admin_name', 'rejected_at', 'Penolakan Bukti Transfer'],
        ];

        foreach ($bookings as $b) {
            $bid = (int) $b->id;
            foreach ($b->payments as $pay) {
                $payload = is_array($pay->payload_response) ? $pay->payload_response : [];
                foreach ($paymentStageKeys as [$nameKey, $timeKey, $label]) {
                    $pAdmin = trim((string) ($payload[$nameKey] ?? ''));
                    if ($pAdmin === '') {
                        continue;
                    }
                    $parsedAt = ! empty($payload[$timeKey]) ? Carbon::parse($payload[$timeKey]) : $pay->paid_at;
                    $sig = $bid.'|'.strtolower($pAdmin).'|'.$label.'|'.($parsedAt?->format('Y-m-d H:i') ?? '');
                    if (isset($seenSignatures[$sig])) {
                        continue;
                    }
                    $seenSignatures[$sig] = true;

                    $history[$bid][] = [
                        'action' => $label,
                        'admin' => $pAdmin,
                        'time' => $parsedAt ? $parsedAt->translatedFormat('d M Y, H:i').' WIB' : '-',
                    ];
                }
            }
        }

        return $history;
    }
}
