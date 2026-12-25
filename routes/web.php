<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSecurityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// 1. Rute Publik Wisatawan
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::redirect('/packages', '/#paket')->name('packages.index');
Route::redirect('/paket-wisata', '/#paket')->name('packages.alias');
Route::get('/packages/{slug}', [HomeController::class, 'showPackage'])->name('packages.show');
Route::get('/paket-wisata/{slug}', [HomeController::class, 'showPackage'])->name('packages.show.alias');
Route::get('/syarat-ketentuan', [HomeController::class, 'terms'])->name('terms');
Route::get('/kebijakan-privasi', [HomeController::class, 'privacy'])->name('privacy');

// 2. Alur Pemesanan (Booking)
Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:15,1')->name('booking.store');
Route::get('/booking/slot-availability', [BookingController::class, 'checkSlotAvailability'])->name('booking.slot_availability');
Route::get('/booking/resolve-link', [BookingController::class, 'resolvePlace'])->name('booking.resolve');
Route::match(['get', 'post'], '/api/resolve-place', [BookingController::class, 'resolvePlace'])->middleware('throttle:60,1')->name('places.resolve_place');
Route::match(['get', 'post'], '/api/resolve-map-link', [BookingController::class, 'resolvePlace'])->middleware('throttle:60,1')->name('places.resolve_link');
Route::get('/api/places-autocomplete', [BookingController::class, 'placesSearch'])->middleware('throttle:60,1')->name('places.autocomplete');
Route::get('/api/place-details', [BookingController::class, 'placesDetail'])->middleware('throttle:60,1')->name('places.details');
Route::get('/api/places/search', [BookingController::class, 'placesSearch'])->middleware('throttle:60,1')->name('places.search');
Route::get('/api/places/detail', [BookingController::class, 'placesDetail'])->middleware('throttle:60,1')->name('places.detail');
Route::get('/booking/{code}/payment', [BookingController::class, 'payment'])->middleware('throttle:60,1')->name('booking.payment');
Route::post('/booking/{code}/confirm-cash', [BookingController::class, 'confirmCash'])->middleware('throttle:15,1')->name('booking.confirm_cash');
Route::post('/booking/{code}/cancel-pending', [BookingController::class, 'cancelPending'])->middleware('throttle:15,1')->name('booking.cancel_pending');
Route::post('/booking/{code}/charge', [PaymentController::class, 'charge'])->middleware('throttle:20,1')->name('booking.charge');
Route::get('/booking/{code}/status', [PaymentController::class, 'status'])->middleware('throttle:60,1')->name('booking.status');
Route::get('/booking/{code}/active-payment', [PaymentController::class, 'activePayment'])->middleware('throttle:60,1')->name('booking.active_payment');
Route::get('/booking/distance', [BookingController::class, 'distance'])->middleware('throttle:60,1')->name('booking.distance');
Route::get('/booking/finish', [PaymentController::class, 'finish'])->name('booking.finish');
Route::get('/booking/{code}/success', [BookingController::class, 'success'])->middleware('throttle:30,1')->name('booking.success');
Route::get('/lokasi-jemput', [BookingController::class, 'placesSearch'])->middleware('throttle:60,1')->name('booking.location');
Route::get('/lokasi-jemput/reverse', [BookingController::class, 'reverseLocation'])->middleware('throttle:60,1')->name('booking.reverse');
Route::get('/lokasi-jemput/nearby', [BookingController::class, 'nearbyLodging'])->middleware('throttle:30,1')->name('booking.nearby');

// 3. Pelacakan Tiket Mandiri (Wajib Login untuk /cek-tiket)
Route::get('/cek-tiket', [TicketController::class, 'check'])->middleware(['auth', 'throttle:30,1'])->name('ticket.check');

// 3b. Verifikasi Tiket via QR Code (Publik — tidak butuh login)
// URL ini di-encode ke dalam QR Code E-Ticket wisatawan.
// Customer scan → tampilkan status booking.
// Admin scan (sudah login) → auto-redirect ke /admin/scan/{code}.
Route::get('/tiket/{code}', [TicketController::class, 'show'])->middleware('throttle:30,1')->name('ticket.show');

// 4. Portal Admin & Loket Basecamp
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/bookings', [AdminController::class, 'bookings'])->name('bookings');
    Route::get('/armada', [AdminController::class, 'armada'])->name('armada');
    Route::get('/notifikasi', [AdminController::class, 'notifications'])->name('notifications');

    // QR Scanner E-Tiket untuk Pelunasan & Check-in Loket
    Route::get('/scanner', [AdminController::class, 'qrScanner'])->name('scanner');
    Route::post('/scanner/lookup', [AdminController::class, 'scanQrLookup'])->name('scanner.lookup');
    Route::post('/scanner/settle', [AdminController::class, 'scanQrSettle'])->name('scanner.settle');

    Route::post('/bookings/{id}/settle', [AdminController::class, 'settleDp'])->name('settle');
    Route::post('/bookings/{id}/assign', [AdminController::class, 'assignDriver'])->name('assign');
    Route::post('/bookings/{id}/reschedule', [AdminController::class, 'rescheduleBooking'])->name('reschedule');
    Route::get('/bookings/slot-availability', [AdminController::class, 'checkSlotAvailability'])->name('slot-availability');
    Route::post('/bookings/{id}/cancel', [AdminController::class, 'cancelBooking'])->name('cancel');
    Route::post('/bookings/{id}/verify-payment', [AdminController::class, 'verifyPayment'])->name('verify_payment');
    Route::post('/bookings/{id}/reject-payment', [AdminController::class, 'rejectPayment'])->name('reject_payment');
    Route::post('/bookings/{id}/confirm-cash', [AdminController::class, 'confirmCashPayment'])->name('confirm_cash');
    Route::get('/bookings/{id}/proof/{paymentId}', [AdminController::class, 'viewProof'])->name('proof');
    Route::post('/jeep', [AdminController::class, 'storeJeep'])->name('jeeps.store');
    Route::post('/jeep/{id}/status', [AdminController::class, 'updateJeepStatus'])->name('jeeps.status');
    Route::delete('/jeep/{id}', [AdminController::class, 'destroyJeep'])->name('jeeps.destroy');
    Route::post('/jeep/activate-all', [AdminController::class, 'activateAllJeeps'])->name('jeeps.activateAll');
    Route::post('/driver/{id}/status', [AdminController::class, 'toggleDriverStatus'])->name('drivers.status');
    Route::delete('/driver/{id}', [AdminController::class, 'destroyDriver'])->name('drivers.destroy');
    Route::post('/notifikasi/mark-all-read', [AdminController::class, 'markAllNotificationsRead'])->name('notifications.markAllRead');
    Route::post('/notifikasi/{id}/mark-read', [AdminController::class, 'markNotificationRead'])->name('notifications.markRead');

    // Laporan Penjualan
    Route::get('/laporan', [AdminController::class, 'reports'])->name('reports');
    Route::get('/laporan/export-csv', [AdminController::class, 'exportReportsCsv'])->name('reports.csv');

    // Kelola Paket Wisata
    Route::get('/paket', [AdminController::class, 'packages'])->name('packages');
    Route::post('/paket', [AdminController::class, 'storePackage'])->name('packages.store');
    Route::put('/paket/{id}', [AdminController::class, 'updatePackage'])->name('packages.update');
    Route::post('/paket/{id}/photos', [AdminController::class, 'updatePackagePhotos'])->name('packages.updatePhotos');
    Route::post('/paket/{id}/toggle', [AdminController::class, 'togglePackage'])->name('packages.toggle');
    Route::delete('/paket/{id}', [AdminController::class, 'destroyPackage'])->name('packages.destroy');

    // Kelola Jadwal Sesi
    Route::get('/jadwal', [AdminController::class, 'schedules'])->name('schedules');
    Route::post('/jadwal', [AdminController::class, 'storeSchedule'])->name('schedules.store');
    Route::put('/jadwal/{id}', [AdminController::class, 'updateSchedule'])->name('schedules.update');
    Route::post('/jadwal/{id}/toggle', [AdminController::class, 'toggleSchedule'])->name('schedules.toggle');
    Route::delete('/jadwal/{id}', [AdminController::class, 'destroySchedule'])->name('schedules.destroy');

    // Scan QR Code Tiket (Verifikasi di Loket Basecamp)
    Route::get('/scan/{code}', [AdminController::class, 'scanTicket'])->name('scan');
    Route::post('/scan/{code}/settle', [AdminController::class, 'settleTicket'])->name('settle_ticket');
    // Manajemen Pengeluaran Operasional
    Route::get('/pengeluaran', [AdminController::class, 'expenses'])->name('expenses');
    Route::post('/pengeluaran', [AdminController::class, 'storeExpense'])->name('expenses.store');
    Route::get('/pengeluaran/{id}', [AdminController::class, 'showExpense'])->name('expenses.show');
    Route::get('/pengeluaran/{id}/receipt', [AdminController::class, 'showExpenseReceipt'])->name('expenses.receipt');
    Route::put('/pengeluaran/{id}', [AdminController::class, 'updateExpense'])->name('expenses.update');
    Route::delete('/pengeluaran/{id}', [AdminController::class, 'destroyExpense'])->name('expenses.destroy');

    // Manajemen Ulasan
    Route::get('/ulasan', [AdminController::class, 'reviews'])->name('reviews');

    // Pengaturan Sistem & Operasional Basecamp
    Route::get('/pengaturan', [AdminController::class, 'settings'])->name('settings');
    Route::put('/pengaturan/profile', [AdminController::class, 'updateAdminProfile'])->name('settings.profile');
    Route::post('/pengaturan/basecamp', [AdminController::class, 'updateBasecampSettings'])->name('settings.basecamp');

    // Manajemen Keamanan (Prioritas 6)
    Route::get('/keamanan', [AdminSecurityController::class, 'index'])->name('security');
    Route::post('/keamanan/backup', [AdminSecurityController::class, 'createBackup'])->name('security.backup.create');
    Route::post('/keamanan/backup/upload', [AdminSecurityController::class, 'uploadBackup'])->name('security.backup.upload');
    Route::get('/keamanan/backup/{filename}/download', [AdminSecurityController::class, 'downloadBackup'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('security.backup.download');
    Route::delete('/keamanan/backup/{filename}', [AdminSecurityController::class, 'deleteBackup'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('security.backup.delete');
    Route::post('/keamanan/backup/{filename}/restore', [AdminSecurityController::class, 'restoreBackup'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('security.backup.restore');
    Route::post('/keamanan/audit', [AdminSecurityController::class, 'runAudit'])->name('security.audit.run');
    Route::post('/keamanan/headers/check', [AdminSecurityController::class, 'checkHeaders'])->name('security.headers.check');
});

// 5. Payment Gateway Webhook (Midtrans)
Route::post('/webhook/midtrans', [PaymentWebhookController::class, 'handle'])->name('midtrans.webhook');

// 6. Autentikasi & Profil (User Wisatawan & Admin Paguyuban)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:15,1')->name('register.post');
Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.show');
Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,5')->name('otp.verify');
Route::post('/verify-otp/resend', [AuthController::class, 'resendOtp'])->middleware('throttle:5,15')->name('otp.resend');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
Route::post('/profile/claim-booking', [AuthController::class, 'claimBooking'])->middleware(['auth', 'throttle:15,1'])->name('booking.claim');

// 7. Ulasan & Review Wisatawan (Wajib Login untuk menulis)
Route::get('/ulasan', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('/reviews', [ReviewController::class, 'store'])->middleware(['auth', 'throttle:15,1'])->name('reviews.store');
Route::put('/reviews/{id}', [ReviewController::class, 'update'])->middleware(['auth', 'throttle:30,1'])->name('reviews.update');
Route::delete('/reviews/{id}', [ReviewController::class, 'destroy'])->middleware(['auth', 'throttle:20,1'])->name('reviews.destroy');
