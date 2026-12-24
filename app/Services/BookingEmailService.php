<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingEmailService
{
    /**
     * Mengirim email E-Tiket / ringkasan pesanan lengkap dengan link resmi (?token=qr_token).
     * Idempoten per booking + status agar tidak mengirim spam akibat webhook ganda.
     */
    public static function sendTicket(Booking $booking): bool
    {
        $email = trim((string) $booking->customer_email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $cacheKey = "ticket_mail_sent:{$booking->id}:{$booking->booking_status}";
        if (!Cache::add($cacheKey, true, 86400)) {
            return false;
        }

        $booking->loadMissing(['package', 'slot']);

        $isPaid = in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'], true);
        $actionUrl = $isPaid
            ? route('booking.success', ['code' => $booking->booking_code, 'token' => $booking->qr_token])
            : route('booking.payment', $booking->booking_code);
        $subject = $isPaid
            ? "E-Tiket Resmi #{$booking->booking_code} — Jeep Wukirsari"
            : "Pesanan #{$booking->booking_code} Berhasil Dibuat — Jeep Wukirsari";

        try {
            Mail::send(
                ['html' => 'emails.booking_ticket', 'text' => 'emails.booking_ticket_text'],
                [
                    'booking'   => $booking,
                    'isPaid'    => $isPaid,
                    'actionUrl' => $actionUrl,
                    'qrUrl'     => route('ticket.show', ['code' => $booking->booking_code, 'token' => $booking->qr_token]),
                ],
                function ($message) use ($email, $subject) {
                    $message->to($email)->subject($subject);
                }
            );

            return true;
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            Log::warning("Gagal mengirim email tiket #{$booking->booking_code}: " . $e->getMessage());
            return false;
        }
    }
}
