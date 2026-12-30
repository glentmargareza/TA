<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    /**
     * Halaman direktori seluruh ulasan wisatawan
     */
    public function index(Request $request)
    {
        $rawRating = $request->query('rating');
        $ratingFilter = (is_scalar($rawRating) && in_array((int) $rawRating, [1, 2, 3, 4, 5], true))
            ? (string) ((int) $rawRating)
            : null;

        $rawPackage = $request->query('package');
        $packageFilter = (is_string($rawPackage) && trim($rawPackage) !== '')
            ? mb_substr(trim($rawPackage), 0, 100)
            : null;

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? Review::sanitizeText(mb_substr($rawSearch, 0, 100)) : null;

        $query = Review::with(['user', 'package'])->where('is_approved', true);

        if ($ratingFilter !== null) {
            $query->where('rating', (int) $ratingFilter);
        }

        if ($packageFilter !== null) {
            $query->whereHas('package', function ($q) use ($packageFilter) {
                $q->where('slug', $packageFilter);
            });
        }

        if ($search !== null) {
            $escapedSearch = Review::escapeLike($search);
            $query->where(function ($q) use ($escapedSearch) {
                $q->where('comment', 'like', "%{$escapedSearch}%")
                    ->orWhere('city', 'like', "%{$escapedSearch}%")
                    ->orWhereHas('user', function ($uq) use ($escapedSearch) {
                        $uq->where('name', 'like', "%{$escapedSearch}%");
                    });
            });
        }

        $reviews = $query->latest()->paginate(9)->withQueryString();
        $packages = Package::where('is_active', true)->get();

        $totalReviews = Review::where('is_approved', true)->count();
        $avgRating = Review::where('is_approved', true)->avg('rating') ?: 5.0;

        $selectedPackage = $packageFilter !== null ? $packages->firstWhere('slug', $packageFilter) : null;

        // Scope pengecekan status terverifikasi hanya ke halaman aktif dan jangan kirim daftar email ke view
        $verifiedUserIds = [];
        $reviewerEmails = $reviews->getCollection()
            ->pluck('user.email')
            ->filter(fn ($email) => is_string($email) && trim($email) !== '')
            ->map(fn ($email) => mb_strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();

        if (! empty($reviewerEmails)) {
            $matchedEmails = Booking::whereIn('booking_status', ['FULL_PAID', 'DP_PAID', 'SETTLED', 'COMPLETED', 'CONFIRMED'])
                ->whereIn(DB::raw('LOWER(customer_email)'), $reviewerEmails)
                ->pluck('customer_email')
                ->map(fn ($email) => mb_strtolower(trim((string) $email)))
                ->flip()
                ->all();

            foreach ($reviews->getCollection() as $rev) {
                $email = mb_strtolower(trim((string) ($rev->user->email ?? '')));
                if ($email !== '' && isset($matchedEmails[$email])) {
                    $verifiedUserIds[(int) $rev->user_id] = true;
                }
            }
        }

        return view('reviews.index', compact(
            'reviews',
            'packages',
            'totalReviews',
            'avgRating',
            'ratingFilter',
            'packageFilter',
            'selectedPackage',
            'verifiedUserIds',
            'search'
        ));
    }

    /**
     * Simpan ulasan wisatawan (Hanya untuk pengguna yang sudah login)
     */
    public function store(Request $request)
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login')->with('info', 'Silakan masuk ke akun Anda terlebih dahulu untuk memberikan ulasan.');
        }

        if ($currentUser->role === 'admin' && $currentUser->is_active === false) {
            return $this->denyDeactivatedAdmin($request);
        }

        $sanitizedInput = [
            'rating' => $request->input('rating'),
            'package_id' => $request->filled('package_id') ? $request->input('package_id') : null,
            'comment' => Review::sanitizeText(is_string($request->input('comment')) ? $request->input('comment') : null, true),
            'city' => Review::sanitizeText(is_string($request->input('city')) ? $request->input('city') : null),
        ];

        $validated = Validator::make($sanitizedInput, [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:3|max:1000',
            'package_id' => [
                'nullable',
                'integer',
                Rule::exists('packages', 'id')->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at')),
            ],
            'city' => 'nullable|string|max:100',
        ], [
            'comment.required' => 'Isi ulasan wajib diisi dan tidak boleh hanya karakter kosong atau tag HTML.',
            'comment.min' => 'Isi ulasan minimal 3 karakter teks.',
            'package_id.exists' => 'Paket wisata tidak tersedia atau sudah tidak aktif.',
        ])->validate();

        $userId = (int) $currentUser->id;
        $packageId = ! empty($validated['package_id']) ? (int) $validated['package_id'] : null;

        // Batasi 1 ulasan per paket maupun 1 ulasan umum per pengguna secara atomik agar kebal spam/double-submit
        $wasUpdated = DB::transaction(function () use ($userId, $packageId, $validated) {
            $existingQuery = Review::where('user_id', $userId)->lockForUpdate();
            if ($packageId !== null) {
                $existingQuery->where('package_id', $packageId);
            } else {
                $existingQuery->whereNull('package_id');
            }

            $existing = $existingQuery->first();

            if ($existing) {
                $existing->update([
                    'rating' => (int) $validated['rating'],
                    'comment' => $validated['comment'],
                    'city' => $validated['city'] ?? $existing->city,
                ]);

                return true;
            }

            $review = new Review([
                'package_id' => $packageId,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'],
                'city' => $validated['city'],
            ]);
            $review->user_id = $userId;
            $review->is_approved = true;
            $review->save();

            return false;
        });

        if ($wasUpdated) {
            $message = $packageId !== null
                ? 'Ulasan Anda untuk paket wisata ini berhasil diperbarui!'
                : 'Ulasan umum Anda berhasil diperbarui!';

            return redirect()->back()->with('success', $message);
        }

        return redirect()->back()->with('success', 'Terima kasih atas ulasan dan penilaian Anda! Ulasan Anda telah berhasil dipublikasikan.');
    }

    /**
     * Perbarui ulasan wisatawan (Hanya pemilik atau admin)
     */
    public function update(Request $request, int $id)
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login')->with('info', 'Silakan masuk terlebih dahulu untuk mengubah ulasan.');
        }

        if ($currentUser->role === 'admin' && $currentUser->is_active === false) {
            return $this->denyDeactivatedAdmin($request);
        }

        $review = Review::findOrFail($id);

        if ((int) $currentUser->id !== (int) $review->user_id && ! $currentUser->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak memiliki hak untuk mengedit ulasan ini.'], 403);
            }

            abort(403, 'Anda tidak memiliki hak untuk mengedit ulasan ini.');
        }

        $sanitizedInput = [
            'rating' => $request->input('rating'),
            'comment' => Review::sanitizeText(is_string($request->input('comment')) ? $request->input('comment') : null, true),
            'city' => Review::sanitizeText(is_string($request->input('city')) ? $request->input('city') : null),
        ];

        $validated = Validator::make($sanitizedInput, [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:3|max:1000',
            'city' => 'nullable|string|max:100',
        ], [
            'comment.required' => 'Isi ulasan wajib diisi dan tidak boleh hanya karakter kosong atau tag HTML.',
            'comment.min' => 'Isi ulasan minimal 3 karakter teks.',
        ])->validate();

        $review->update([
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'],
            'city' => $validated['city'],
        ]);

        if ($currentUser->isAdmin() && (int) $currentUser->id !== (int) $review->user_id) {
            $reviewerName = $review->user?->name ?? 'Wisatawan';
            ActivityLog::logAdmin(
                'Moderasi Edit Ulasan',
                "Memperbarui ulasan #{$review->id} milik {$reviewerName} (rating {$review->rating}/5).",
                'admin',
                route('admin.reviews'),
                ['review_id' => $review->id, 'rating' => $review->rating],
                false
            );
        }

        return redirect()->back()->with('success', 'Ulasan berhasil diperbarui.');
    }

    /**
     * Hapus ulasan wisatawan (Hanya pemilik atau admin)
     */
    public function destroy(Request $request, int $id)
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login')->with('info', 'Silakan masuk terlebih dahulu untuk menghapus ulasan.');
        }

        if ($currentUser->role === 'admin' && $currentUser->is_active === false) {
            return $this->denyDeactivatedAdmin($request);
        }

        $review = Review::with('user')->findOrFail($id);

        if ((int) $currentUser->id !== (int) $review->user_id && ! $currentUser->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak memiliki hak untuk menghapus ulasan ini.'], 403);
            }

            abort(403, 'Anda tidak memiliki hak untuk menghapus ulasan ini.');
        }

        $isAdminAction = $currentUser->isAdmin() && (int) $currentUser->id !== (int) $review->user_id;
        $reviewerName = $review->user?->name ?? 'Wisatawan';
        $reviewId = $review->id;

        $review->delete();

        if ($isAdminAction) {
            ActivityLog::logAdmin(
                'Penghapusan Ulasan',
                "Menghapus ulasan #{$reviewId} milik {$reviewerName}.",
                'admin',
                route('admin.reviews'),
                ['review_id' => $reviewId],
                false
            );
        }

        return redirect()->back()->with('success', 'Ulasan berhasil dihapus.');
    }

    private function denyDeactivatedAdmin(Request $request)
    {
        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Akun admin Anda telah dinonaktifkan.'], 403);
        }

        return redirect()->route('login')->with('error', 'Akun admin Anda telah dinonaktifkan. Hubungi admin utama.');
    }
}
