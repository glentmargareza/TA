<?php

use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Console commands terdaftar di app/Console/Commands/

// Bersihkan booking PENDING yang lock_expires_at sudah lewat agar status DB tetap rapi
Schedule::call(function () {
    Booking::where('booking_status', 'PENDING')
        ->whereNotNull('lock_expires_at')
        ->where('lock_expires_at', '<=', now('Asia/Jakarta'))
        ->whereDoesntHave('payments', fn ($q) => $q->where('payment_status', 'SETTLED'))
        ->chunkById(100, function ($bookings) {
            foreach ($bookings as $booking) {
                DB::transaction(function () use ($booking) {
                    $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
                    if ($locked && $locked->booking_status === 'PENDING' && $locked->lock_expires_at?->isPast()) {
                        if (! $locked->payments()->where('payment_status', 'SETTLED')->lockForUpdate()->exists()) {
                            $locked->update(['booking_status' => 'CANCELLED']);
                            $locked->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);
                        }
                    }
                });
            }
        });
})->everyTenMinutes()->name('expire-stale-pending-bookings')->withoutOverlapping();
