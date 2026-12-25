<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TicketController extends Controller
{
    /**
     * Halaman pencarian tiket mandiri (login customer — /cek-tiket)
     */
    public function check(Request $request)
    {
        $code = $request->query('code');
        $booking = null;
        $hasSearched = false;

        if ($code) {
            $hasSearched = true;
            $cleanCode = trim($code);
            $user = Auth::user();

            $query = Booking::with(['package', 'slot'])
                ->where(function ($q) use ($cleanCode) {
                    $q->where('qr_token', $cleanCode)
                        ->orWhere('booking_code', strtoupper($cleanCode))
                        ->orWhere('customer_phone', $cleanCode);
                });

            // Batasi agar wisatawan hanya dapat melihat tiket miliknya sendiri
            if ($user && ! $user->isAdmin()) {
                $digits = preg_replace('/[^0-9]/', '', (string) $user->phone);
                $phoneVariants = array_filter([trim((string) $user->phone), $digits]);
                if (str_starts_with($digits, '0')) {
                    $phoneVariants[] = '62'.substr($digits, 1);
                    $phoneVariants[] = '+62'.substr($digits, 1);
                } elseif (str_starts_with($digits, '62')) {
                    $phoneVariants[] = '0'.substr($digits, 2);
                    $phoneVariants[] = '+'.$digits;
                }

                $query->where(function ($own) use ($user, $phoneVariants) {
                    $own->where('customer_email', $user->email);
                    if (! empty($phoneVariants)) {
                        $own->orWhereIn('customer_phone', array_unique($phoneVariants));
                    }
                });
            }

            $booking = $query->first();
        }

        return view('ticket.check', compact('booking', 'hasSearched', 'code'));
    }

    /**
     * Halaman publik verifikasi tiket via QR Code — /tiket/{code}
     * Dapat diakses siapapun (customer scan QR sendiri), TANPA butuh login.
     * Hanya menampilkan status booking; tidak mencatat pembayaran apapun.
     * Admin yang perlu memproses pelunasan menggunakan /admin/scan/{code}.
     */
    public function show(Request $request, string $code)
    {
        $code = strtoupper(trim($code));
        $booking = Booking::with(['package', 'slot'])->where('booking_code', $code)->first();

        // Jika user sudah login sebagai admin, langsung redirect ke halaman admin scan
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->role === 'admin') {
            return redirect()->route('admin.scan', $code);
        }

        $canOpenFullTicket = $booking ? $booking->allowsAccess($user, $request, true) : false;

        return view('ticket.show', compact('booking', 'code', 'canOpenFullTicket'));
    }
}
