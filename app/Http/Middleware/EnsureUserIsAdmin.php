<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Memastikan pengguna telah terautentikasi dan memiliki role admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Silakan masuk terlebih dahulu dengan akun Admin.',
                ], 401);
            }

            return redirect()->route('login')
                ->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        if (! $user->isAdmin()) {
            if ($user->role === 'admin' && $user->is_active === false) {
                Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Akun admin Anda telah dinonaktifkan. Hubungi admin utama.',
                    ], 403);
                }

                return redirect()->route('login')
                    ->with('error', 'Akun admin Anda telah dinonaktifkan. Hubungi admin utama.');
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Hanya Admin yang diizinkan mengakses endpoint ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman Admin.');
        }

        // Catat kehadiran admin (throttled 1 menit, tanpa mengubah updated_at agar optimistic lock aman)
        if ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subMinute())) {
            $now = now();
            DB::table('users')->where('id', $user->id)->update(['last_seen_at' => $now]);
            $user->last_seen_at = $now;
        }

        return $next($request);
    }
}
