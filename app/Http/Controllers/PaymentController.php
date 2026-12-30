<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\BasecampService;
use App\Services\MidtransCoreApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * Memulai transaksi pembayaran Core API ke Midtrans Sandbox
     */
    public function charge(Request $request, string $code, MidtransCoreApiService $paymentService): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:bca_va,bni_va,bri_va,mandiri_echannel,qris,gopay,shopeepay,dana',
            'custom_amount' => 'nullable|integer|min:1',
        ]);

        $booking = Booking::where('booking_code', $code)->firstOrFail();

        abort_unless($booking->allowsAccess($request->user(), $request), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        // 1. Guard: Booking sudah berstatus terbayar atau sedang diverifikasi manual
        if (in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'])) {
            return response()->json([
                'status' => 'already_paid',
                'message' => 'Pesanan ini sudah selesai dibayar.',
                'redirect_url' => route('booking.success', $booking->booking_code),
            ], 200);
        }

        if ($booking->booking_status === 'WAITING_CONFIRMATION') {
            return response()->json([
                'status' => 'waiting_confirmation',
                'message' => 'Pesanan ini memiliki bukti transfer manual yang sedang dalam antrean verifikasi admin.',
            ], 400);
        }

        if ($booking->booking_status === 'CANCELLED') {
            return response()->json([
                'status' => 'error',
                'message' => 'Waktu pemesanan sudah berakhir atau pesanan telah dibatalkan. Silakan buat pesanan baru.',
            ], 409);
        }

        if ($booking->booking_status === 'PENDING' && $booking->lock_expires_at && $booking->lock_expires_at->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Batas waktu pemesanan sudah berakhir. Silakan buat pesanan baru.',
            ], 409);
        }

        // 2. Proteksi Concurrency & Double Request (Atomic Lock bersama dengan confirmCash)
        $lock = Cache::lock("booking_payment_lock_{$booking->id}", 10);

        if (! $lock->get()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi sedang diproses. Mohon tunggu beberapa detik sebelum mencoba kembali.',
            ], 429);
        }

        try {
            $booking->refresh();
            if ($booking->booking_status !== 'PENDING') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Status pesanan baru saja berubah. Silakan muat ulang halaman.',
                ], 409);
            }
            if ($booking->lock_expires_at && $booking->lock_expires_at->isPast()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Batas waktu pemesanan sudah berakhir. Silakan buat pesanan baru.',
                ], 409);
            }

            $paymentData = $paymentService->charge(
                $booking,
                $validated['payment_method'],
                isset($validated['custom_amount']) ? (int) $validated['custom_amount'] : null
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi pembayaran berhasil diinisialisasi.',
                'data' => $paymentData,
            ], 201);
        } catch (ValidationException $e) {
            Log::error("PaymentController Charge Validation Error [Booking {$code}]: ".$e->getMessage(), ['errors' => $e->errors()]);

            return response()->json([
                'status' => 'validation_error',
                'message' => $this->friendlyChargeErrorMessage(),
            ], 422);
        } catch (\Exception $e) {
            Log::error("PaymentController Charge Exception [Booking {$code}]: ".$e->getMessage(), ['exception' => $e]);

            return response()->json([
                'status' => 'error',
                'message' => $this->friendlyChargeErrorMessage(),
            ], 500);
        } finally {
            $lock->release();
        }
    }

    /**
     * Pesan ramah tanpa detail teknis untuk pelanggan saat pembayaran gagal.
     */
    private function friendlyChargeErrorMessage(): string
    {
        $phone = trim((string) (BasecampService::getSettings()['cs_phone'] ?? ''));

        return $phone !== ''
            ? "Pembayaran belum bisa diproses. Silakan coba lagi, pilih metode lain, atau hubungi basecamp di {$phone}."
            : 'Pembayaran belum bisa diproses. Silakan coba lagi, pilih metode lain, atau hubungi basecamp.';
    }

    /**
     * Endpoint polling status pembayaran terkini
     */
    public function status(Request $request, string $code): JsonResponse
    {
        $booking = Booking::with('payments')->where('booking_code', $code)->firstOrFail();

        abort_unless($booking->allowsAccess($request->user(), $request), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        // Auto-expire secara atomik jika booking PENDING telah melewati batas waktu lock
        if ($booking->booking_status === 'PENDING' && $booking->lock_expires_at && $booking->lock_expires_at->isPast()) {
            DB::transaction(function () use ($booking) {
                $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
                if ($locked && $locked->booking_status === 'PENDING' && $locked->lock_expires_at && $locked->lock_expires_at->isPast()) {
                    $hasSettled = $locked->payments()->where('payment_status', 'SETTLED')->lockForUpdate()->exists();
                    if (! $hasSettled) {
                        $locked->update(['booking_status' => 'CANCELLED']);
                        $locked->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);
                    }
                }
            });
            $booking->refresh();
        }

        // Auto-sync dengan Midtrans jika booking masih PENDING dan memiliki transaksi online aktif
        if ($booking->booking_status === 'PENDING') {
            $activePayment = $booking->payments()
                ->where('payment_status', 'PENDING')
                ->whereNotNull('order_id')
                ->latest()
                ->first();

            if ($activePayment && ! empty($activePayment->order_id) && Cache::add("status_sync:{$activePayment->order_id}", true, 10)) {
                try {
                    $syncResult = PaymentWebhookController::syncOrder($activePayment->order_id);
                    if ($syncResult['success'] && in_array($syncResult['status'] ?? '', ['settled', 'already_settled'])) {
                        $booking->refresh();
                    }
                } catch (\Exception $e) {
                    Log::warning("Status polling auto-sync error for {$activePayment->order_id}: ".$e->getMessage());
                }
            }
        }

        $latestPayment = $booking->payments()->latest()->first();

        return response()->json([
            'status' => 'success',
            'booking_code' => $booking->booking_code,
            'booking_status' => $booking->booking_status,
            'payment_mode' => $booking->payment_mode,
            'total_amount' => (int) round($booking->total_amount),
            'paid_amount' => (int) round($booking->paid_amount),
            'remaining_amount' => (int) round($booking->remaining_amount),
            'is_paid' => in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID']),
            'is_waiting_confirmation' => $booking->booking_status === 'WAITING_CONFIRMATION',
            'is_cancelled' => in_array($booking->booking_status, ['CANCELLED']),
            'redirect_url' => in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'])
                ? route('booking.success', $booking->booking_code)
                : null,
            'latest_payment' => $latestPayment ? [
                'order_id' => $latestPayment->order_id ?? $latestPayment->transaction_ref,
                'payment_status' => $latestPayment->payment_status,
                'payment_stage' => $latestPayment->payment_stage,
                'gross_amount' => (int) round($latestPayment->gross_amount),
                'payment_type' => $latestPayment->payment_type,
                'paid_at' => $latestPayment->paid_at ? $latestPayment->paid_at->toDateTimeString() : null,
            ] : null,
        ]);
    }

    /**
     * Mengambil detail transaksi pembayaran pending yang sedang aktif
     */
    public function activePayment(Request $request, string $code, MidtransCoreApiService $paymentService): JsonResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();

        abort_unless($booking->allowsAccess($request->user(), $request), 403, 'Anda tidak memiliki akses ke pesanan ini.');

        $activePayment = Payment::where('booking_id', $booking->id)
            ->where('payment_status', 'PENDING')
            ->latest()
            ->first();

        if (! $activePayment) {
            return response()->json([
                'status' => 'none',
                'data' => null,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $paymentService->formatPaymentResponse($activePayment),
        ]);
    }

    /**
     * Menangani kembalinya pelanggan dari Payment Gateway Midtrans (Finish Redirect URL)
     */
    public function finish(Request $request)
    {
        $orderId = $request->query('order_id');
        if (! $orderId) {
            return redirect()->route('booking.create');
        }

        // Sinkronkan status transaksi jika orderId tersedia
        $syncResult = ['success' => false];
        try {
            $syncResult = PaymentWebhookController::syncOrder((string) $orderId);
        } catch (\Exception $e) {
            Log::warning("Finish redirect sync error for {$orderId}: ".$e->getMessage());
        }

        // Hanya izinkan pencarian booking via order_id yang benar-benar tercatat atau hasil sync sah
        $paymentExists = Payment::where('order_id', $orderId)->exists();
        $codeCandidate = explode('-TRX-', (string) $orderId)[0];
        $booking = Booking::where('booking_code', $codeCandidate)->orWhere('booking_code', $orderId)->first();

        if (! $booking) {
            return redirect()->route('booking.create')->with('info', 'Transaksi Anda telah diproses.');
        }

        $hasSessionAccess = $booking->allowsAccess($request->user(), $request, true);
        if (! $hasSessionAccess && $paymentExists && ! empty($syncResult['success'])) {
            $allowed = (array) $request->session()->get('allowed_booking_codes', []);
            if (! in_array($booking->booking_code, $allowed, true)) {
                $allowed[] = $booking->booking_code;
            }
            $request->session()->put('allowed_booking_codes', $allowed);
            $hasSessionAccess = true;
        }

        if (! $hasSessionAccess) {
            return redirect()->route('ticket.show', $booking->booking_code)
                ->with('info', 'Untuk melihat detail E-Tiket lengkap, silakan buka tautan dari email atau masuk ke akun Anda.');
        }

        if (in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'])) {
            return redirect()->route('booking.success', $booking->booking_code)
                ->with('success', $booking->booking_status === 'FULL_PAID'
                    ? 'Pembayaran berhasil! E-Tiket Anda telah terbit.'
                    : 'Pembayaran DP berhasil diterima! E-Tiket akan terbit setelah pelunasan di loket.');
        }

        return redirect()->route('booking.payment', $booking->booking_code);
    }
}
