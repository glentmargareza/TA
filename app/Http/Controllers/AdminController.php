<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Jeep;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Services\BasecampService;
use App\Services\BookingAssignmentService;
use App\Services\BookingEmailService;
use App\Services\SlotAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        // Agregasi statistik dashboard dalam sedikit query (tanpa loop query per hari)
        $today = now()->toDateString();
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $yesterday = now()->subDay()->toDateString();
        $yesterdayStart = now()->subDay()->startOfDay();
        $yesterdayEnd = now()->subDay()->endOfDay();

        $jeepStats = Jeep::selectRaw("
            COUNT(*) as total_count,
            SUM(CASE WHEN status = 'READY' THEN 1 ELSE 0 END) as ready_count,
            SUM(CASE WHEN status = 'ON_TRIP' THEN 1 ELSE 0 END) as on_trip_count,
            SUM(CASE WHEN status = 'MAINTENANCE' THEN 1 ELSE 0 END) as maintenance_count
        ")->first();

        $readyJeepsCount = (int) ($jeepStats->ready_count ?? 0);
        $onTripJeepsCount = (int) ($jeepStats->on_trip_count ?? 0);
        $maintenanceJeepsCount = (int) ($jeepStats->maintenance_count ?? 0);
        $totalJeepsCount = (int) ($jeepStats->total_count ?? 0);

        $bookingStats = Booking::selectRaw("
            COUNT(*) as all_count,
            COUNT(DISTINCT customer_phone) as customer_count,
            COALESCE(SUM(CASE WHEN booking_status IN ('FULL_PAID', 'DP_PAID') THEN paid_amount ELSE 0 END), 0) as total_revenue,
            SUM(CASE WHEN (trip_date = ? OR (created_at BETWEEN ? AND ?)) AND booking_status != 'CANCELLED' THEN 1 ELSE 0 END) as today_count,
            SUM(CASE WHEN (trip_date = ? OR (created_at BETWEEN ? AND ?)) AND booking_status != 'CANCELLED' THEN 1 ELSE 0 END) as yesterday_count,
            SUM(CASE WHEN trip_date > ? AND booking_status IN ('PENDING', 'DP_PAID', 'FULL_PAID') THEN 1 ELSE 0 END) as upcoming_count,
            SUM(CASE WHEN booking_status = 'COMPLETED' OR (trip_date < ? AND booking_status IN ('FULL_PAID', 'DP_PAID')) THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN booking_status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_count,
            SUM(CASE WHEN booking_status IN ('FULL_PAID', 'DP_PAID', 'COMPLETED') THEN 1 ELSE 0 END) as paid_count,
            SUM(CASE WHEN booking_status = 'PENDING' THEN 1 ELSE 0 END) as pending_count
        ", [$today, $todayStart, $todayEnd, $yesterday, $yesterdayStart, $yesterdayEnd, $today, $today])->first();

        $totalRevenue = (float) ($bookingStats->total_revenue ?? 0);
        $totalCustomersCount = (int) ($bookingStats->customer_count ?? 0);
        $todayBookingsCount = (int) ($bookingStats->today_count ?? 0);
        $yesterdayBookingsCount = (int) ($bookingStats->yesterday_count ?? 0);

        if ($yesterdayBookingsCount > 0) {
            $todayPercentChange = (int) round((($todayBookingsCount - $yesterdayBookingsCount) / $yesterdayBookingsCount) * 100);
        } else {
            $todayPercentChange = $todayBookingsCount > 0 ? 100 : 0;
        }

        $upcomingBookingsCount = (int) ($bookingStats->upcoming_count ?? 0);
        $completedBookingsCount = (int) ($bookingStats->completed_count ?? 0);
        $cancelledBookingsCount = (int) ($bookingStats->cancelled_count ?? 0);

        // Status Distribusi Pembayaran
        $allBookingsCount = (int) ($bookingStats->all_count ?? 0);
        $paidCount = (int) ($bookingStats->paid_count ?? 0);
        $pendingCount = (int) ($bookingStats->pending_count ?? 0);
        $cancelCount = $cancelledBookingsCount;

        if ($allBookingsCount > 0) {
            $paidPercentage = (int) round(($paidCount / $allBookingsCount) * 100);
            $pendingPercentage = (int) round(($pendingCount / $allBookingsCount) * 100);
            $cancelPercentage = max(0, 100 - $paidPercentage - $pendingPercentage);

            $upcomingPercentage = (int) round(($upcomingBookingsCount / $allBookingsCount) * 100);
            $completedPercentage = (int) round(($completedBookingsCount / $allBookingsCount) * 100);
        } else {
            $paidPercentage = 0;
            $pendingPercentage = 0;
            $cancelPercentage = 0;
            $upcomingPercentage = 0;
            $completedPercentage = 0;
        }

        // Data Grafik Omzet & Booking (Dukungan Rentang 7, 14, dan 30 Hari Terakhir) — 1 query GROUP BY
        $chartData = [
            '7' => ['days' => [], 'revenue' => [], 'bookings' => []],
            '14' => ['days' => [], 'revenue' => [], 'bookings' => []],
            '30' => ['days' => [], 'revenue' => [], 'bookings' => []],
        ];

        $dailyRows = Booking::selectRaw("
            DATE(created_at) as day,
            COUNT(*) as booking_count,
            COALESCE(SUM(CASE WHEN booking_status IN ('FULL_PAID', 'DP_PAID') THEN paid_amount ELSE 0 END), 0) as revenue
        ")
            ->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy('day');

        for ($i = 29; $i >= 0; $i--) {
            $dt = now()->subDays($i);
            $dateStr = $dt->toDateString();
            $dayLabel = $dt->translatedFormat('d M');

            $row = $dailyRows->get($dateStr);
            $rev = (int) ($row->revenue ?? 0);
            $bCount = (int) ($row->booking_count ?? 0);

            if ($i < 7) {
                $chartData['7']['days'][] = $dayLabel;
                $chartData['7']['revenue'][] = $rev;
                $chartData['7']['bookings'][] = $bCount;
            }
            if ($i < 14) {
                $chartData['14']['days'][] = $dayLabel;
                $chartData['14']['revenue'][] = $rev;
                $chartData['14']['bookings'][] = $bCount;
            }
            $chartData['30']['days'][] = $dayLabel;
            $chartData['30']['revenue'][] = $rev;
            $chartData['30']['bookings'][] = $bCount;
        }

        $chartDays = $chartData['7']['days'];
        $chartRevenue = $chartData['7']['revenue'];
        $chartBookings = $chartData['7']['bookings'];

        // 5 Booking Terkini untuk Tampilan Widget Cepat
        $recentBookings = Booking::with(['package', 'slot', 'pickupZone', 'assignments.jeep', 'assignments.driver', 'payments'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();
        $bookingAdminHistories = ActivityLog::bookingAdminHistoryMap($recentBookings);

        // Notifikasi dan Riwayat Aktivitas
        $recentActivities = ActivityLog::with('user')->orderBy('id', 'desc')->take(4)->get();
        $unreadNotificationsCount = ActivityLog::unread()->count();
        $notifications = ActivityLog::orderBy('id', 'desc')->take(10)->get();

        // Foto Background Beranda untuk Scenic Header Banner
        $settingsFile = BasecampService::settingsFilePath();
        $heroBg = null;
        if (file_exists($settingsFile)) {
            $basecampSettings = json_decode(file_get_contents($settingsFile), true);
            if (! empty($basecampSettings['hero_background'])) {
                $heroBg = str_starts_with($basecampSettings['hero_background'], 'http')
                    ? $basecampSettings['hero_background']
                    : asset($basecampSettings['hero_background']);
            }
        }
        if (! $heroBg) {
            $heroBg = asset('img/beranda.webp');
        }

        return view('admin.dashboard', compact(
            'totalRevenue',
            'totalCustomersCount',
            'readyJeepsCount',
            'onTripJeepsCount',
            'maintenanceJeepsCount',
            'totalJeepsCount',
            'todayBookingsCount',
            'yesterdayBookingsCount',
            'todayPercentChange',
            'upcomingBookingsCount',
            'upcomingPercentage',
            'completedBookingsCount',
            'completedPercentage',
            'cancelledBookingsCount',
            'paidCount',
            'pendingCount',
            'cancelCount',
            'allBookingsCount',
            'recentBookings',
            'bookingAdminHistories',
            'chartDays',
            'chartRevenue',
            'chartBookings',
            'chartData',
            'paidPercentage',
            'pendingPercentage',
            'cancelPercentage',
            'recentActivities',
            'unreadNotificationsCount',
            'notifications',
            'heroBg'
        ));
    }

    /**
     * Halaman Dedicated: Manajemen Booking Wisatawan
     */
    public function bookings(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        $search = $request->query('search');
        $tripDate = $request->query('trip_date');
        $validTripDate = $this->parseValidYmdDate($tripDate);
        $packageId = $request->query('package_id');
        $status = $request->query('status', 'ALL');

        $query = Booking::with(['package', 'slot', 'pickupZone', 'assignments.jeep', 'assignments.driver', 'payments']);

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($validTripDate) {
            $query->where('trip_date', $validTripDate->toDateString());
        }

        if (! empty($packageId) && $packageId !== 'ALL') {
            $query->where('package_id', $packageId);
        }

        if (! empty($status) && $status !== 'ALL') {
            $query->where('booking_status', $status);
        }

        $bookings = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $allBookingsCount = Booking::count();
        $bookingAdminHistories = ActivityLog::bookingAdminHistoryMap($bookings->getCollection());

        $packages = Package::all();
        $jeeps = Jeep::all();
        $drivers = Driver::where('is_active', true)->get();
        $slots = ScheduleSlot::where('is_active', true)->orderBy('start_time')->get();
        $unreadNotificationsCount = ActivityLog::unread()->count();

        return view('admin.bookings', compact(
            'bookings',
            'allBookingsCount',
            'bookingAdminHistories',
            'packages',
            'jeeps',
            'drivers',
            'slots',
            'search',
            'tripDate',
            'packageId',
            'status',
            'unreadNotificationsCount'
        ));
    }

    /**
     * Dapatkan total kapasitas armada Jeep fisik paguyuban.
     * Prioritas sumber:
     * (a) Jumlah jeep aktif dari tabel armada jika ada dan punya kolom status aktif yang jelas (misal is_active);
     * (b) Jika tidak ada, nilai kuota sesi terbesar dari sesi aktif (max_jeeps tertinggi).
     */
    private function getTotalCapacity(): int
    {
        // Nilai kuota sesi terbesar dari sesi aktif (tabel jeeps tidak memiliki kolom is_active)
        $maxSlotJeeps = (int) ScheduleSlot::where('is_active', true)->max('max_jeeps');

        return $maxSlotJeeps > 0 ? $maxSlotJeeps : 20;
    }

    /**
     * Halaman Dedicated: Monitoring Armada Jeep
     */
    public function armada(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        $readyJeepsCount = Jeep::where('status', 'READY')->count();
        $onTripJeepsCount = Jeep::where('status', 'ON_TRIP')->count();
        $maintenanceJeepsCount = Jeep::where('status', 'MAINTENANCE')->count();
        $totalJeepsCount = Jeep::count();

        $jeepsMonitoring = Jeep::with(['assignments' => function ($q) {
            $q->whereHas('booking', function ($b) {
                $b->whereIn('booking_status', ['FULL_PAID', 'DP_PAID']);
            })->with(['booking.package', 'booking.slot'])->latest();
        }])->get();

        // Data Driver Paguyuban (Aktif & Nonaktif)
        $activeDrivers = Driver::where('is_active', true)->orderBy('id')->get();
        $inactiveDrivers = Driver::where('is_active', false)->orderBy('id')->get();
        $totalDriversCount = Driver::count();
        $activeDriversCount = $activeDrivers->count();
        $inactiveDriversCount = $inactiveDrivers->count();

        $unreadNotificationsCount = ActivityLog::unread()->count();

        return view('admin.armada', compact(
            'readyJeepsCount',
            'onTripJeepsCount',
            'maintenanceJeepsCount',
            'totalJeepsCount',
            'jeepsMonitoring',
            'activeDrivers',
            'inactiveDrivers',
            'totalDriversCount',
            'activeDriversCount',
            'inactiveDriversCount',
            'unreadNotificationsCount'
        ));
    }

    /**
     * Halaman Dedicated: Notifikasi & Aktivitas Operasional
     */
    public function notifications(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        $type = $request->query('type', 'ALL');

        $categoryMap = [
            'PAYMENT_SUCCESS' => ['PAYMENT_SUCCESS', 'BOOKING_PAYMENT', 'BOOKING_CASH'],
            'AUTO_ASSIGN' => ['AUTO_ASSIGN'],
            'NOTIFICATION_WA' => ['NOTIFICATION_WA'],
            'ADMIN_ACTION' => ['ADMIN_ACTION', 'EXPENSE'],
            'BOOKING_NEW' => ['BOOKING_NEW'],
            'BOOKING_CANCELLED' => ['BOOKING_CANCELLED'],
            'SCHEDULE_FULL' => ['SCHEDULE_FULL'],
        ];

        $query = ActivityLog::with('user')->orderBy('id', 'desc');

        if ($type !== 'ALL' && ! empty($type)) {
            if (isset($categoryMap[$type])) {
                $query->whereIn('type', $categoryMap[$type]);
            } else {
                $query->where('type', $type);
            }
        }

        $activities = $query->paginate(20)->withQueryString();
        $unreadNotificationsCount = ActivityLog::unread()->count();
        $totalActivities = ActivityLog::count();
        $rawTypeCounts = ActivityLog::selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->toArray();

        $typeCounts = array_fill_keys(array_keys($categoryMap), 0);
        foreach ($rawTypeCounts as $rawType => $count) {
            $matched = false;
            foreach ($categoryMap as $categoryKey => $rawTypes) {
                if (in_array($rawType, $rawTypes, true)) {
                    $typeCounts[$categoryKey] += (int) $count;
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                $typeCounts['ADMIN_ACTION'] += (int) $count;
            }
        }

        return view('admin.notifications', compact(
            'activities',
            'type',
            'unreadNotificationsCount',
            'totalActivities',
            'typeCounts'
        ));
    }

    /**
     * LAPORAN PENJUALAN & LABA RUGI
     */
    public function reports(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $activeTab = $request->query('tab', 'penjualan');
        $periodData = $this->resolveReportPeriod($request);
        $period = $periodData['period'];
        $selectedDate = $periodData['selectedDate'];
        $selectedMonth = $periodData['selectedMonth'];
        $selectedYear = $periodData['selectedYear'];
        $startDate = $periodData['startDate'];
        $endDate = $periodData['endDate'];
        $filterStart = $periodData['filterStart'];
        $filterEnd = $periodData['filterEnd'];
        $periodLabel = $periodData['periodLabel'];
        $status = $request->query('status', 'ALL');
        $packageId = $request->query('package_id');

        // Query Rekapitulasi Kasir / Penjualan (Tab 1)
        $query = Booking::with(['package', 'slot']);

        if (! empty($startDate)) {
            $query->where('trip_date', '>=', $startDate);
        }
        if (! empty($endDate)) {
            $query->where('trip_date', '<=', $endDate);
        }
        if ($status && $status !== 'ALL') {
            $query->where('booking_status', $status);
        }
        if (! empty($packageId)) {
            $query->where('package_id', $packageId);
        }

        // Hitung KPIs Rekapitulasi Kasir
        $totalRevenue = (clone $query)->whereIn('booking_status', ['FULL_PAID', 'DP_PAID', 'COMPLETED'])->sum('paid_amount');
        $totalBilled = (clone $query)->sum('total_amount');
        $totalUnpaid = (clone $query)->where('booking_status', 'DP_PAID')->sum('remaining_amount');
        $totalOrders = (clone $query)->count();
        $totalJeepsBooked = (clone $query)->sum('jeep_quantity');
        $avgOrderValue = $totalOrders > 0 ? ($totalBilled / $totalOrders) : 0;

        $bookings = $query->orderBy('trip_date', 'desc')->paginate(15)->withQueryString();
        $packages = Package::all();

        // Query Laporan Laba Rugi (P&L) berdasarkan pesanan berbayar/selesai & periode terpilih
        $pnlQuery = Booking::with(['package', 'slot'])
            ->whereIn('booking_status', ['FULL_PAID', 'DP_PAID', 'COMPLETED']);

        if ($filterStart) {
            $pnlQuery->where('trip_date', '>=', $filterStart->toDateString());
        }
        if ($filterEnd) {
            $pnlQuery->where('trip_date', '<=', $filterEnd->toDateString());
        }
        if (! empty($packageId)) {
            $pnlQuery->where('package_id', $packageId);
        }

        $pnlBookings = $pnlQuery->orderBy('trip_date', 'asc')->get();

        $incomePackage = (float) $pnlBookings->sum('package_subtotal');
        $incomePickup = (float) $pnlBookings->sum('pickup_fee');
        $grossIncome = $incomePackage + $incomePickup;
        $pnlJeepsCount = (int) $pnlBookings->sum('jeep_quantity');
        $pnlOrdersCount = (int) $pnlBookings->count();

        $pnlBookingIds = $pnlBookings->pluck('id');
        $settledPayments = Payment::whereIn('booking_id', $pnlBookingIds)
            ->where('payment_status', 'SETTLED')
            ->get();

        $paymentGatewayFee = 0;
        foreach ($settledPayments as $pay) {
            $method = strtolower($pay->payment_method ?? '');
            $type = strtolower($pay->payment_type ?? '');
            $amt = (float) $pay->gross_amount;

            // Manual transfer BPD DIY dan Cash/Loket Basecamp tidak dikenakan fee gateway
            if (str_contains($method, 'manual') || str_contains($method, 'cash') || str_contains($type, 'cash')) {
                continue;
            }
            if (str_contains($method, 'qris') || str_contains($type, 'qris')) {
                $paymentGatewayFee += round($amt * 0.007); // 0.7% QRIS standar
            } elseif (str_contains($method, 'gopay') || str_contains($method, 'shopeepay') || str_contains($type, 'wallet')) {
                $paymentGatewayFee += round($amt * 0.02); // 2.0% E-Wallet
            } elseif (str_contains($method, 'va') || str_contains($method, 'virtual') || str_contains($type, 'bank_transfer') || str_contains($type, 'echannel')) {
                $paymentGatewayFee += 4000; // Rp 4.000 flat Virtual Account
            } else {
                $paymentGatewayFee += round($amt * 0.015);
            }
        }

        $expenseQuery = Expense::query();
        if ($filterStart) {
            $expenseQuery->where('date', '>=', $filterStart->toDateString());
        }
        if ($filterEnd) {
            $expenseQuery->where('date', '<=', $filterEnd->toDateString());
        }
        $periodExpenses = $expenseQuery->orderBy('date', 'asc')->get();
        $totalOperationalExpenses = (float) $periodExpenses->sum('amount');

        $expensesByCategory = [];
        foreach (Expense::CATEGORIES as $catKey => $catLabel) {
            $expensesByCategory[$catKey] = (float) $periodExpenses->where('category', $catKey)->sum('amount');
        }

        // Rumus Dasar Laba Rugi sesuai arahan:
        // Laba Bersih = Pendapatan Paket Wisata + Penggantian Biaya Admin - Biaya Payment Gateway - Total Pengeluaran Operasional
        $totalExpenses = $paymentGatewayFee + $totalOperationalExpenses;
        $netProfit = $grossIncome - $paymentGatewayFee - $totalOperationalExpenses;
        $netMargin = $grossIncome > 0 ? round(($netProfit / $grossIncome) * 100, 1) : 0;
        $avgProfitPerJeep = $pnlJeepsCount > 0 ? round($netProfit / $pnlJeepsCount) : 0;

        // Pemetaan untuk kompatibilitas tampilan rincian
        $driverCost = $expensesByCategory['Perawatan dan Servis Jeep'] ?? 0;
        $fuelMaintenanceCost = $expensesByCategory['BBM'] ?? 0;
        $retributionCost = $expensesByCategory['Perlengkapan Wisata'] ?? 0;
        $pickupCost = $expensesByCategory['Operasional Pos'] ?? 0;
        $totalCogs = $totalOperationalExpenses;
        $grossProfit = $grossIncome - $totalOperationalExpenses;
        $grossMargin = $grossIncome > 0 ? round(($grossProfit / $grossIncome) * 100, 1) : 0;
        $basecampCost = $totalOperationalExpenses;
        $adminSystemCost = $paymentGatewayFee;
        $totalOpex = $paymentGatewayFee;

        // Generate Time-Series Data untuk Grafik Pendapatan vs Pengeluaran
        $chartLabels = [];
        $chartRevenueData = [];
        $chartExpenseData = [];
        $chartNetProfitData = [];

        if ($period === 'daily') {
            $allSlots = ScheduleSlot::orderBy('start_time')->get();
            foreach ($allSlots as $slot) {
                $chartLabels[] = $slot->slot_label;
                $slotBookings = $pnlBookings->where('slot_id', $slot->id);
                $rev = (float) $slotBookings->sum(function ($b) {
                    return $b->package_subtotal + $b->pickup_fee;
                });
                $exp = count($allSlots) > 0 ? round($totalExpenses / count($allSlots)) : 0;
                $chartRevenueData[] = $rev;
                $chartExpenseData[] = $exp;
                $chartNetProfitData[] = $rev - $exp;
            }
        } elseif ($period === 'monthly') {
            $daysInMonth = $filterStart->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dayCarbon = Carbon::createFromDate($selectedYear, $selectedMonth, $d);
                $dayString = $dayCarbon->toDateString();
                $chartLabels[] = $dayCarbon->format('d M');

                $dayBookings = $pnlBookings->filter(function ($b) use ($dayString) {
                    return Carbon::parse($b->trip_date)->toDateString() === $dayString;
                });
                $rev = (float) $dayBookings->sum(function ($b) {
                    return $b->package_subtotal + $b->pickup_fee;
                });
                $dayExp = (float) $periodExpenses->filter(function ($e) use ($dayString) {
                    return Carbon::parse($e->date)->toDateString() === $dayString;
                })->sum('amount');

                $chartRevenueData[] = $rev;
                $chartExpenseData[] = $dayExp;
                $chartNetProfitData[] = $rev - $dayExp;
            }
        } elseif ($period === 'yearly') {
            $monthShortNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            for ($m = 1; $m <= 12; $m++) {
                $chartLabels[] = $monthShortNames[$m];
                $mBookings = $pnlBookings->filter(function ($b) use ($selectedYear, $m) {
                    $dt = Carbon::parse($b->trip_date);

                    return (int) $dt->year === (int) $selectedYear && (int) $dt->month === $m;
                });
                $rev = (float) $mBookings->sum(function ($b) {
                    return $b->package_subtotal + $b->pickup_fee;
                });
                $mExp = (float) $periodExpenses->filter(function ($e) use ($selectedYear, $m) {
                    $dt = Carbon::parse($e->date);

                    return (int) $dt->year === (int) $selectedYear && (int) $dt->month === $m;
                })->sum('amount');

                $chartRevenueData[] = $rev;
                $chartExpenseData[] = $mExp;
                $chartNetProfitData[] = $rev - $mExp;
            }
        } else { // custom
            $cStart = $filterStart ? $filterStart->copy() : ($pnlBookings->min('trip_date') ? Carbon::parse($pnlBookings->min('trip_date')) : Carbon::now()->subDays(14));
            $cEnd = $filterEnd ? $filterEnd->copy() : Carbon::now();
            if ($cStart->diffInDays($cEnd) > 45) {
                // Kelompokkan per bulan jika rentang panjang
                $curr = $cStart->copy()->startOfMonth();
                while ($curr->lte($cEnd)) {
                    $y = $curr->year;
                    $m = $curr->month;
                    $chartLabels[] = $curr->format('M Y');
                    $mBookings = $pnlBookings->filter(function ($b) use ($y, $m) {
                        $dt = Carbon::parse($b->trip_date);

                        return (int) $dt->year === $y && (int) $dt->month === $m;
                    });
                    $rev = (float) $mBookings->sum(function ($b) {
                        return $b->package_subtotal + $b->pickup_fee;
                    });
                    $mExp = (float) $periodExpenses->filter(function ($e) use ($y, $m) {
                        $dt = Carbon::parse($e->date);

                        return (int) $dt->year === $y && (int) $dt->month === $m;
                    })->sum('amount');

                    $chartRevenueData[] = $rev;
                    $chartExpenseData[] = $mExp;
                    $chartNetProfitData[] = $rev - $mExp;
                    $curr->addMonth();
                }
            } else {
                // Kelompokkan per hari
                $curr = $cStart->copy();
                while ($curr->lte($cEnd)) {
                    $dayString = $curr->toDateString();
                    $chartLabels[] = $curr->format('d M');
                    $dayBookings = $pnlBookings->filter(function ($b) use ($dayString) {
                        return Carbon::parse($b->trip_date)->toDateString() === $dayString;
                    });
                    $rev = (float) $dayBookings->sum(function ($b) {
                        return $b->package_subtotal + $b->pickup_fee;
                    });
                    $dayExp = (float) $periodExpenses->filter(function ($e) use ($dayString) {
                        return Carbon::parse($e->date)->toDateString() === $dayString;
                    })->sum('amount');

                    $chartRevenueData[] = $rev;
                    $chartExpenseData[] = $dayExp;
                    $chartNetProfitData[] = $rev - $dayExp;
                    $curr->addDay();
                }
            }
        }

        // Rincian Berdasarkan Paket Wisata
        $packageBreakdown = [];
        foreach ($packages as $pkg) {
            $pkgBookings = $pnlBookings->where('package_id', $pkg->id);
            $pkgOrders = $pkgBookings->count();
            $pkgJeeps = (int) $pkgBookings->sum('jeep_quantity');
            $pkgRevenue = (float) $pkgBookings->sum('package_subtotal');
            $pkgDriver = round($pkgRevenue * 0.45);
            $pkgFuel = round($pkgRevenue * 0.20);
            $pkgRetribution = round($pkgRevenue * 0.10);
            $pkgOpex = round($pkgRevenue * 0.07);
            $pkgTotalCost = $pkgDriver + $pkgFuel + $pkgRetribution + $pkgOpex;
            $pkgNet = $pkgRevenue - $pkgTotalCost;
            $pkgMargin = $pkgRevenue > 0 ? round(($pkgNet / $pkgRevenue) * 100, 1) : 0;

            $packageBreakdown[] = [
                'id' => $pkg->id,
                'name' => $pkg->name,
                'orders' => $pkgOrders,
                'jeeps' => $pkgJeeps,
                'revenue' => $pkgRevenue,
                'driver_cost' => $pkgDriver,
                'fuel_cost' => $pkgFuel,
                'retribution_cost' => $pkgRetribution,
                'opex_cost' => $pkgOpex,
                'total_cost' => $pkgTotalCost,
                'net_profit' => $pkgNet,
                'margin' => $pkgMargin,
            ];
        }

        return view('admin.reports', compact(
            'activeTab',
            'period',
            'selectedDate',
            'selectedMonth',
            'selectedYear',
            'periodLabel',
            'bookings',
            'packages',
            'packageBreakdown',
            'pnlBookings',
            'totalRevenue',
            'totalBilled',
            'totalUnpaid',
            'totalOrders',
            'totalJeepsBooked',
            'avgOrderValue',
            'startDate',
            'endDate',
            'status',
            'packageId',
            'incomePackage',
            'incomePickup',
            'grossIncome',
            'paymentGatewayFee',
            'totalOperationalExpenses',
            'expensesByCategory',
            'periodExpenses',
            'pnlJeepsCount',
            'pnlOrdersCount',
            'driverCost',
            'fuelMaintenanceCost',
            'retributionCost',
            'pickupCost',
            'totalCogs',
            'grossProfit',
            'grossMargin',
            'basecampCost',
            'adminSystemCost',
            'totalOpex',
            'totalExpenses',
            'netProfit',
            'netMargin',
            'avgProfitPerJeep',
            'chartLabels',
            'chartRevenueData',
            'chartExpenseData',
            'chartNetProfitData'
        ));
    }

    /**
     * EKSPOR LAPORAN KE CSV (PENJUALAN ATAU LABA RUGI)
     */
    public function exportReportsCsv(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403);
        }

        $activeTab = $request->query('tab', 'penjualan');
        $periodData = $this->resolveReportPeriod($request);
        $period = $periodData['period'];
        $startDate = $periodData['startDate'];
        $endDate = $periodData['endDate'];
        $filterStart = $periodData['filterStart'];
        $filterEnd = $periodData['filterEnd'];
        $periodLabel = $periodData['periodLabel'];
        $status = $request->query('status', 'ALL');
        $packageId = $request->query('package_id');

        if ($activeTab === 'laba_rugi') {

            $pnlQuery = Booking::whereIn('booking_status', ['FULL_PAID', 'DP_PAID', 'COMPLETED']);
            if ($filterStart) {
                $pnlQuery->whereDate('trip_date', '>=', $filterStart->toDateString());
            }
            if ($filterEnd) {
                $pnlQuery->whereDate('trip_date', '<=', $filterEnd->toDateString());
            }
            if (! empty($packageId)) {
                $pnlQuery->where('package_id', $packageId);
            }

            $pnlBookings = $pnlQuery->get();
            $incomePackage = (float) $pnlBookings->sum('package_subtotal');
            $incomePickup = (float) $pnlBookings->sum('pickup_fee');
            $grossIncome = $incomePackage + $incomePickup;
            $pnlJeepsCount = (int) $pnlBookings->sum('jeep_quantity');
            $pnlOrdersCount = (int) $pnlBookings->count();

            // Biaya Payment Gateway Aktual
            $pnlBookingIds = $pnlBookings->pluck('id');
            $settledPayments = Payment::whereIn('booking_id', $pnlBookingIds)
                ->where('payment_status', 'SETTLED')
                ->get();

            $paymentGatewayFee = 0;
            foreach ($settledPayments as $pay) {
                $method = strtolower($pay->payment_method ?? '');
                $type = strtolower($pay->payment_type ?? '');
                $amt = (float) $pay->gross_amount;

                if (str_contains($method, 'manual') || str_contains($method, 'cash') || str_contains($type, 'cash')) {
                    continue;
                }
                if (str_contains($method, 'qris') || str_contains($type, 'qris')) {
                    $paymentGatewayFee += round($amt * 0.007);
                } elseif (str_contains($method, 'gopay') || str_contains($method, 'shopeepay') || str_contains($type, 'wallet')) {
                    $paymentGatewayFee += round($amt * 0.02);
                } elseif (str_contains($method, 'va') || str_contains($method, 'virtual') || str_contains($type, 'bank_transfer') || str_contains($type, 'echannel')) {
                    $paymentGatewayFee += 4000;
                } else {
                    $paymentGatewayFee += round($amt * 0.015);
                }
            }

            // Data Pengeluaran Operasional Aktual
            $expQuery = Expense::query();
            if ($filterStart) {
                $expQuery->where('date', '>=', $filterStart->toDateString());
            }
            if ($filterEnd) {
                $expQuery->where('date', '<=', $filterEnd->toDateString());
            }
            $periodExpenses = $expQuery->get();
            $totalOperationalExpenses = (float) $periodExpenses->sum('amount');

            $expensesByCategory = [];
            foreach (Expense::CATEGORIES as $catKey => $catLabel) {
                $expensesByCategory[$catKey] = (float) $periodExpenses->where('category', $catKey)->sum('amount');
            }

            $totalExpenses = $paymentGatewayFee + $totalOperationalExpenses;
            $netProfit = $grossIncome - $paymentGatewayFee - $totalOperationalExpenses;
            $netMargin = $grossIncome > 0 ? round(($netProfit / $grossIncome) * 100, 1) : 0;

            $filename = 'Laporan_Laba_Rugi_Jeep_Wukirsari_'.date('Ymd_His').'.csv';

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            $callback = function () use ($periodLabel, $grossIncome, $incomePackage, $incomePickup, $paymentGatewayFee, $totalOperationalExpenses, $expensesByCategory, $totalExpenses, $netProfit, $netMargin, $pnlJeepsCount, $pnlOrdersCount) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));

                fputcsv($handle, ['PAGUYUBAN JEEP WUKIRSARI ADVENTURE TOUR']);
                fputcsv($handle, ['LAPORAN LABA RUGI KOMPREHENSIF']);
                fputcsv($handle, ['Periode Filter', $periodLabel]);
                fputcsv($handle, ['Total Booking Berhasil', $pnlOrdersCount.' Order ('.$pnlJeepsCount.' Unit Jeep)']);
                fputcsv($handle, []);
                fputcsv($handle, ['KOMPONEN AKUN KEUANGAN', 'NOMINAL (RP)', 'PERSENTASE (%)']);
                fputcsv($handle, ['I. PENDAPATAN USAHA (OMZET)', '', '']);
                fputcsv($handle, ['- Pendapatan Sewa Paket Jeep Wisata', $incomePackage, '']);
                fputcsv($handle, ['- Penggantian Biaya Admin & Antar-Jemput', $incomePickup, '']);
                fputcsv($handle, ['TOTAL PENDAPATAN', $grossIncome, '100%']);
                fputcsv($handle, []);
                fputcsv($handle, ['II. BIAYA TRANSAKSI & PAYMENT GATEWAY', '', '']);
                fputcsv($handle, ['- Biaya Payment Gateway (Midtrans QRIS/VA/E-Wallet)', -$paymentGatewayFee, $grossIncome > 0 ? round(($paymentGatewayFee / $grossIncome) * 100, 1).'%' : '0%']);
                fputcsv($handle, []);
                fputcsv($handle, ['III. BEBAN PENGELUARAN OPERASIONAL AKTUAL', '', '']);
                foreach ($expensesByCategory as $catName => $catAmount) {
                    if ($catAmount > 0) {
                        fputcsv($handle, ['- '.$catName, -$catAmount, $grossIncome > 0 ? round(($catAmount / $grossIncome) * 100, 1).'%' : '0%']);
                    }
                }
                fputcsv($handle, ['TOTAL PENGELUARAN OPERASIONAL', -$totalOperationalExpenses, $grossIncome > 0 ? round(($totalOperationalExpenses / $grossIncome) * 100, 1).'%' : '0%']);
                fputcsv($handle, []);
                fputcsv($handle, ['TOTAL BIAYA & BEBAN (GATEWAY + OPERASIONAL)', -$totalExpenses, $grossIncome > 0 ? round(($totalExpenses / $grossIncome) * 100, 1).'%' : '0%']);
                fputcsv($handle, []);
                fputcsv($handle, ['IV. LABA BERSIH PAGUYUBAN (NET PROFIT)', $netProfit, $netMargin.'%']);
                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        }

        $query = Booking::with(['package', 'slot']);

        if (! empty($startDate)) {
            $query->where('trip_date', '>=', $startDate);
        }
        if (! empty($endDate)) {
            $query->where('trip_date', '<=', $endDate);
        }
        if ($status && $status !== 'ALL') {
            $query->where('booking_status', $status);
        }
        if (! empty($packageId)) {
            $query->where('package_id', $packageId);
        }

        $bookings = $query->orderBy('trip_date', 'desc')->get();

        $filename = 'Laporan_Penjualan_Jeep_Wukirsari_'.date('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($bookings) {
            $handle = fopen('php://output', 'w');
            // Menulis BOM agar Excel membuka dengan UTF-8
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'No',
                'Kode Booking',
                'Tanggal Trip',
                'Nama Pemesan',
                'No WhatsApp',
                'Email',
                'Paket Wisata',
                'Sesi Jam',
                'Jumlah Jeep',
                'Status Pembayaran',
                'Total Tagihan (Rp)',
                'Sudah Dibayar (Rp)',
                'Sisa Pelunasan (Rp)',
            ]);

            $safeCsv = static function ($value) {
                if (! is_string($value)) {
                    return $value;
                }

                return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
            };

            foreach ($bookings as $idx => $b) {
                fputcsv($handle, [
                    $idx + 1,
                    $safeCsv($b->booking_code),
                    $b->trip_date ? $b->trip_date->format('d/m/Y') : '-',
                    $safeCsv($b->customer_name),
                    $safeCsv($b->customer_phone),
                    $safeCsv($b->customer_email),
                    $safeCsv($b->package->name ?? '-'),
                    $safeCsv($b->slot->slot_label ?? '-'),
                    $b->jeep_quantity,
                    $b->booking_status,
                    $b->total_amount,
                    $b->paid_amount,
                    $b->remaining_amount,
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * KELOLA PAKET WISATA
     */
    public function packages()
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $packages = Package::orderBy('id', 'asc')->get();

        return view('admin.packages', compact('packages'));
    }

    private const STALE_RECORD_MESSAGE = 'Data ini baru saja diperbarui oleh admin lain. Silakan muat ulang halaman dan coba lagi.';

    /**
     * Cek konflik optimistic locking berbasis updated_at bila klien mengirim expected_updated_at.
     */
    private function isStaleVersion(Request $request, $model): bool
    {
        $expected = $request->input('expected_updated_at');
        if (! is_string($expected) || trim($expected) === '' || ! $model || ! $model->updated_at) {
            return false;
        }

        try {
            $expectedDt = Carbon::parse($expected);
        } catch (\Throwable) {
            return false;
        }

        return $model->updated_at->getTimestamp() !== $expectedDt->getTimestamp();
    }

    public function storePackage(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => 'nullable|string|max:150|unique:packages,slug',
            'price_per_jeep' => 'required|numeric|min:0',
            'duration_minutes' => 'required|integer|min:10',
            'duration_text' => 'nullable|string|max:100',
            'category_badge' => 'nullable|string|max:50',
            'cover_image' => 'nullable|string|max:500',
            'cover_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'description' => 'required|string',
            'routes_raw' => 'nullable|string',
        ]);

        $routesList = [];
        if (! empty($validated['routes_raw'])) {
            $routesList = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $validated['routes_raw']))));
        }

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);

        $coverImage = $validated['cover_image'] ?? 'img/beranda.webp';
        if ($request->hasFile('cover_image_file')) {
            $file = $request->file('cover_image_file');
            $fileName = 'package_'.time().'_'.Str::random(8).'.'.strtolower($file->extension() ?: 'webp');
            $destinationPath = public_path('uploads/packages');
            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $coverImage = 'uploads/packages/'.$fileName;
        }

        $package = Package::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'price_per_jeep' => $validated['price_per_jeep'],
            'duration_minutes' => $validated['duration_minutes'],
            'duration_text' => $validated['duration_text'] ?? ($validated['duration_minutes'].' Menit'),
            'destinations_count' => count($routesList),
            'routes_list' => $routesList,
            'category_badge' => $validated['category_badge'] ?? 'Paket Pilihan',
            'cover_image' => $coverImage,
            'description' => $validated['description'],
            'is_active' => true,
        ]);

        ActivityLog::logAdmin(
            'Penambahan Paket Wisata',
            "Menambahkan paket wisata baru: {$package->name}.",
            'admin',
            route('admin.packages'),
            ['package_id' => $package->id],
            false
        );

        return redirect()->back()->with('success', "Paket wisata {$validated['name']} berhasil ditambahkan!");
    }

    public function updatePackage(Request $request, int $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => 'nullable|string|max:150|unique:packages,slug,'.$id,
            'price_per_jeep' => 'required|numeric|min:0',
            'duration_minutes' => 'required|integer|min:10',
            'duration_text' => 'nullable|string|max:100',
            'category_badge' => 'nullable|string|max:50',
            'cover_image' => 'nullable|string|max:500',
            'cover_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'description' => 'required|string',
            'routes_raw' => 'nullable|string',
            'expected_updated_at' => 'nullable|string',
        ]);

        $routesList = [];
        if (! empty($validated['routes_raw'])) {
            $routesList = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $validated['routes_raw']))));
        }

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
        $newCoverFile = null;
        $oldFileToDelete = null;

        if ($request->hasFile('cover_image_file')) {
            $file = $request->file('cover_image_file');
            $fileName = 'package_'.time().'_'.Str::random(8).'.'.strtolower($file->extension() ?: 'webp');
            $destinationPath = public_path('uploads/packages');
            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $newCoverFile = 'uploads/packages/'.$fileName;
        }

        $result = DB::transaction(function () use ($id, $request, $validated, $routesList, $slug, $newCoverFile, &$oldFileToDelete) {
            $package = Package::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($this->isStaleVersion($request, $package)) {
                return null;
            }

            $coverImage = $package->getRawOriginal('cover_image');
            if ($newCoverFile !== null) {
                if ($coverImage && str_starts_with($coverImage, 'uploads/packages/')) {
                    $oldFileToDelete = public_path($coverImage);
                }
                $coverImage = $newCoverFile;
            } elseif ($request->filled('cover_image')) {
                $coverImage = $validated['cover_image'];
            } elseif ($request->has('cover_image') && empty($request->input('cover_image'))) {
                $coverImage = null;
            }

            $package->update([
                'name' => $validated['name'],
                'slug' => $slug,
                'price_per_jeep' => $validated['price_per_jeep'],
                'duration_minutes' => $validated['duration_minutes'],
                'duration_text' => $validated['duration_text'] ?? $package->duration_text,
                'destinations_count' => count($routesList) > 0 ? count($routesList) : $package->destinations_count,
                'routes_list' => count($routesList) > 0 ? $routesList : $package->routes_list,
                'category_badge' => $validated['category_badge'] ?? $package->category_badge,
                'cover_image' => $coverImage,
                'description' => $validated['description'],
            ]);

            ActivityLog::logAdmin(
                'Pembaruan Paket Wisata',
                "Memperbarui data paket wisata: {$package->name}.",
                'admin',
                route('admin.packages'),
                ['package_id' => $package->id],
                false
            );

            return $package;
        });

        if ($result === null) {
            if ($newCoverFile !== null && file_exists(public_path($newCoverFile))) {
                @unlink(public_path($newCoverFile));
            }

            return redirect()->back()->with('error', self::STALE_RECORD_MESSAGE);
        }

        // Hapus file lama hanya setelah transaksi DB berhasil commit
        if ($oldFileToDelete && file_exists($oldFileToDelete)) {
            @unlink($oldFileToDelete);
        }

        return redirect()->back()->with('success', "Paket wisata {$result->name} berhasil diperbarui!");
    }

    public function updatePackagePhotos(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        $package = Package::findOrFail($id);

        $request->validate([
            'cover_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'cover_image_url' => 'nullable|string|max:500',
            'gallery_files' => 'nullable|array',
            'gallery_files.*' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'gallery_urls' => 'nullable|array',
            'gallery_urls.*' => 'nullable|string|max:500',
            'reset_cover' => 'nullable',
            'reset_gallery' => 'nullable|array',
        ]);

        $destinationPath = public_path('uploads/packages');
        if (! file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        if ($request->input('reset_cover') == '1') {
            $oldRaw = $package->getRawOriginal('cover_image');
            if ($oldRaw && str_starts_with($oldRaw, 'uploads/packages/')) {
                $oldFile = public_path($oldRaw);
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $package->cover_image = Package::getDefaultCoverForSlug($package->slug);
        } elseif ($request->hasFile('cover_image_file')) {
            $file = $request->file('cover_image_file');
            $fileName = 'cover_'.$package->id.'_'.time().'_'.Str::random(6).'.'.strtolower($file->extension() ?: 'webp');
            $file->move($destinationPath, $fileName);

            $oldRaw = $package->getRawOriginal('cover_image');
            if ($oldRaw && str_starts_with($oldRaw, 'uploads/packages/')) {
                $oldFile = public_path($oldRaw);
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $package->cover_image = 'uploads/packages/'.$fileName;
        } elseif ($request->filled('cover_image_url')) {
            $package->cover_image = trim($request->input('cover_image_url'));
        }

        $defaultGallery = Package::getDefaultGalleryForSlug($package->slug);
        $currentGallery = is_array($package->gallery_images) ? $package->gallery_images : [];
        for ($i = 0; $i < 4; $i++) {
            if (! isset($currentGallery[$i]) || empty($currentGallery[$i])) {
                $currentGallery[$i] = $defaultGallery[$i] ?? 'img/7.webp';
            }
        }

        $resetGallery = $request->input('reset_gallery', []);
        $galleryUrls = $request->input('gallery_urls', []);

        for ($i = 0; $i < 4; $i++) {
            $isReset = isset($resetGallery[$i]) && ($resetGallery[$i] == '1' || $resetGallery[$i] == 1 || $resetGallery[$i] === true);
            if ($isReset) {
                // Hapus file fisik lama jika ada di uploads/packages/
                $oldVal = $currentGallery[$i] ?? null;
                if ($oldVal && str_starts_with($oldVal, 'uploads/packages/')) {
                    $oldFile = public_path($oldVal);
                    if (file_exists($oldFile)) {
                        @unlink($oldFile);
                    }
                }
                $currentGallery[$i] = $defaultGallery[$i] ?? 'img/7.webp';
            } elseif ($request->hasFile("gallery_files.{$i}")) {
                $file = $request->file("gallery_files.{$i}");
                if ($file && $file->isValid()) {
                    $fileName = 'gallery_'.$package->id.'_'.$i.'_'.time().'_'.Str::random(6).'.'.strtolower($file->extension() ?: 'webp');
                    $file->move($destinationPath, $fileName);

                    $oldVal = $currentGallery[$i] ?? null;
                    if ($oldVal && str_starts_with($oldVal, 'uploads/packages/')) {
                        $oldFile = public_path($oldVal);
                        if (file_exists($oldFile)) {
                            @unlink($oldFile);
                        }
                    }
                    $currentGallery[$i] = 'uploads/packages/'.$fileName;
                }
            } elseif (isset($galleryUrls[$i]) && trim($galleryUrls[$i]) !== '') {
                $currentGallery[$i] = trim($galleryUrls[$i]);
            }
        }

        $package->gallery_images = array_values($currentGallery);
        $package->save();

        return redirect()->back()->with('success', 'Foto paket wisata "'.$package->name.'" berhasil diperbarui!');
    }

    public function togglePackage(int $id)
    {
        return DB::transaction(function () use ($id) {
            $package = Package::where('id', $id)->lockForUpdate()->firstOrFail();
            $package->is_active = ! $package->is_active;
            $package->save();

            $status = $package->is_active ? 'Diaktifkan' : 'Dinonaktifkan';

            ActivityLog::logAdmin(
                'Perubahan Status Paket Wisata',
                "Status paket wisata {$package->name} diubah menjadi {$status}.",
                'admin',
                route('admin.packages'),
                ['package_id' => $package->id, 'is_active' => (bool) $package->is_active],
                false
            );

            return redirect()->back()->with('success', "Status paket {$package->name} berhasil {$status}!");
        });
    }

    public function destroyPackage(int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $package = Package::findOrFail($id);
        $name = $package->name;

        try {
            DB::transaction(function () use ($id, &$name) {
                $locked = Package::where('id', $id)->lockForUpdate()->firstOrFail();
                $name = $locked->name;
                // Ubah slug agar slug lama bisa dipakai kembali jika admin membuat paket baru dengan nama yang sama
                $locked->slug = $locked->slug.'-deleted-'.time();
                $locked->is_active = false;
                $locked->save();

                $locked->delete();

                ActivityLog::logAdmin(
                    'Penghapusan Paket Wisata',
                    "Menghapus paket wisata: {$name}.",
                    'admin',
                    route('admin.packages'),
                    ['package_id' => $id],
                    false
                );
            });

            return redirect()->back()->with('success', "Paket wisata {$name} berhasil dihapus!");
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus paket wisata: '.$e->getMessage());

            return redirect()->back()->withErrors([
                "Gagal menghapus paket wisata {$name}: ".$e->getMessage(),
            ]);
        }
    }

    /**
     * Manajemen pengeluaran operasional basecamp.
     */
    public function expenses(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $search = $request->query('search');
        $category = $request->query('category');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $period = $request->query('period', 'all');
        $sortBy = $request->query('sort_by', 'date');
        $sortOrder = $request->query('sort_order', 'desc');

        if (! in_array($sortBy, ['date', 'amount', 'created_at', 'name'])) {
            $sortBy = 'date';
        }
        if (! in_array(strtolower($sortOrder), ['asc', 'desc'])) {
            $sortOrder = 'desc';
        }

        // Quick Period presets
        if ($period === 'today') {
            $startDate = Carbon::today()->toDateString();
            $endDate = Carbon::today()->toDateString();
        } elseif ($period === 'this_month') {
            $startDate = Carbon::now()->startOfMonth()->toDateString();
            $endDate = Carbon::now()->endOfMonth()->toDateString();
        } elseif ($period === 'this_year') {
            $startDate = Carbon::now()->startOfYear()->toDateString();
            $endDate = Carbon::now()->endOfYear()->toDateString();
        }

        $query = Expense::with('user');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('expense_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (! empty($category) && $category !== 'ALL') {
            $query->where('category', $category);
        }

        if (! empty($startDate)) {
            $query->where('date', '>=', $startDate);
        }
        if (! empty($endDate)) {
            $query->where('date', '<=', $endDate);
        }

        // Ringkasan Pengeluaran (Cards)
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();
        $totalThisMonth = Expense::whereBetween('date', [$monthStart, $monthEnd])->sum('amount');
        $totalToday = Expense::where('date', Carbon::today()->toDateString())->sum('amount');
        $totalTransactions = Expense::count();
        $largestExpense = Expense::orderBy('amount', 'desc')->first();

        // Total filtered
        $filteredTotal = (clone $query)->sum('amount');

        $expenses = $query->orderBy($sortBy, $sortOrder)
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $categories = Expense::CATEGORIES;

        return view('admin.expenses', compact(
            'expenses',
            'categories',
            'totalThisMonth',
            'totalToday',
            'totalTransactions',
            'largestExpense',
            'filteredTotal',
            'user',
            'search',
            'category',
            'startDate',
            'endDate',
            'period',
            'sortBy',
            'sortOrder'
        ));
    }

    public function storeExpense(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|in:'.implode(',', array_keys(Expense::CATEGORIES)),
            'date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string|max:1000',
            'receipt_file' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
        ], [
            'name.required' => 'Nama pengeluaran wajib diisi.',
            'category.required' => 'Kategori pengeluaran wajib dipilih.',
            'date.required' => 'Tanggal pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran harus lebih besar dari Rp 0.',
            'receipt_file.mimes' => 'File bukti harus berupa format JPG, PNG, WEBP, atau PDF.',
            'receipt_file.max' => 'Ukuran file bukti pengeluaran maksimal 5 MB.',
        ]);

        $receiptPath = null;
        $receiptOriginalName = null;

        if ($request->hasFile('receipt_file') && $request->file('receipt_file')->isValid()) {
            $file = $request->file('receipt_file');
            $receiptOriginalName = $file->getClientOriginalName();
            $ext = strtolower($file->extension() ?: 'bin');
            $fileName = 'expense_'.time().'_'.Str::random(8).'.'.$ext;
            $receiptPath = Storage::disk('local')->putFileAs('expenses', $file, $fileName);
        }

        $expense = Expense::create([
            'user_id' => $user->id,
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'receipt_path' => $receiptPath,
            'receipt_original_name' => $receiptOriginalName,
        ]);

        ActivityLog::logAdmin(
            'Pengeluaran Dicatat',
            "Mencatat pengeluaran \"{$expense->name}\" [{$expense->category}] sebesar {$expense->formatted_amount}.",
            'payment',
            route('admin.expenses'),
            ['expense_id' => $expense->id, 'amount' => (float) $expense->amount],
            false
        );

        return redirect()->route('admin.expenses')->with('success', "Pengeluaran \"{$expense->name}\" sebesar {$expense->formatted_amount} berhasil dicatat!");
    }

    public function showExpense(int $id)
    {
        $expense = Expense::with('user')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $expense->id,
                'expense_number' => $expense->expense_number,
                'name' => $expense->name,
                'category' => $expense->category,
                'amount' => $expense->amount,
                'formatted_amount' => $expense->formatted_amount,
                'date' => $expense->date ? $expense->date->format('Y-m-d') : null,
                'formatted_date' => $expense->formatted_date,
                'description' => $expense->description,
                'receipt_url' => $expense->receipt_url,
                'receipt_original_name' => $expense->receipt_original_name,
                'is_receipt_pdf' => $expense->is_receipt_pdf,
                'is_receipt_image' => $expense->is_receipt_image,
                'recorded_by' => $expense->user ? $expense->user->name : 'Administrator',
                'created_at' => $expense->created_at ? $expense->created_at->translatedFormat('d M Y H:i') : null,
            ],
        ]);
    }

    public function showExpenseReceipt(int $id)
    {
        $expense = Expense::findOrFail($id);
        $path = trim((string) ($expense->receipt_path ?? ''));
        if ($path === '' || str_contains($path, '..')) {
            abort(404, 'Bukti pengeluaran tidak ditemukan.');
        }

        $privateBase = realpath(Storage::disk('local')->path(''));
        $privateFile = realpath(Storage::disk('local')->path($path));
        if ($privateBase && $privateFile && str_starts_with($privateFile, $privateBase.DIRECTORY_SEPARATOR) && is_file($privateFile)) {
            return response()->file($privateFile);
        }

        // Kompatibilitas file lama di public/uploads/expenses/
        if (str_starts_with($path, 'uploads/expenses/')) {
            $legacyBase = realpath(public_path('uploads/expenses'));
            $legacyFile = realpath(public_path($path));
            if ($legacyBase && $legacyFile && str_starts_with($legacyFile, $legacyBase.DIRECTORY_SEPARATOR) && is_file($legacyFile)) {
                return response()->file($legacyFile);
            }
        }

        abort(404, 'Bukti pengeluaran tidak ditemukan.');
    }

    public function updateExpense(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|in:'.implode(',', array_keys(Expense::CATEGORIES)),
            'date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string|max:1000',
            'receipt_file' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
            'remove_receipt' => 'nullable|boolean',
            'expected_updated_at' => 'nullable|string',
        ], [
            'name.required' => 'Nama pengeluaran wajib diisi.',
            'category.required' => 'Kategori pengeluaran wajib dipilih.',
            'date.required' => 'Tanggal pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran harus lebih besar dari Rp 0.',
            'receipt_file.mimes' => 'File bukti harus berupa format JPG, PNG, WEBP, atau PDF.',
            'receipt_file.max' => 'Ukuran file bukti pengeluaran maksimal 5 MB.',
        ]);

        $newReceiptPath = null;
        $newReceiptOriginalName = null;
        if ($request->hasFile('receipt_file') && $request->file('receipt_file')->isValid()) {
            $file = $request->file('receipt_file');
            $newReceiptOriginalName = $file->getClientOriginalName();
            $ext = strtolower($file->extension() ?: 'bin');
            $fileName = 'expense_'.time().'_'.Str::random(8).'.'.$ext;
            $newReceiptPath = Storage::disk('local')->putFileAs('expenses', $file, $fileName);
        }

        $oldReceiptToDelete = null;
        $updatedExpense = DB::transaction(function () use ($id, $request, $validated, $newReceiptPath, $newReceiptOriginalName, &$oldReceiptToDelete) {
            $expense = Expense::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($this->isStaleVersion($request, $expense)) {
                return null;
            }

            $receiptPath = $expense->receipt_path;
            $receiptOriginalName = $expense->receipt_original_name;

            if ($request->boolean('remove_receipt')) {
                $oldReceiptToDelete = $receiptPath;
                $receiptPath = null;
                $receiptOriginalName = null;
            } elseif ($newReceiptPath !== null) {
                $oldReceiptToDelete = $receiptPath;
                $receiptPath = $newReceiptPath;
                $receiptOriginalName = $newReceiptOriginalName;
            }

            $expense->update([
                'name' => trim($validated['name']),
                'category' => $validated['category'],
                'date' => $validated['date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'] ?? null,
                'receipt_path' => $receiptPath,
                'receipt_original_name' => $receiptOriginalName,
            ]);

            ActivityLog::logAdmin(
                'Pembaruan Pengeluaran',
                "Memperbarui pengeluaran \"{$expense->name}\" menjadi {$expense->formatted_amount}.",
                'payment',
                route('admin.expenses'),
                ['expense_id' => $expense->id, 'amount' => (float) $expense->amount],
                false
            );

            return $expense;
        });

        if ($updatedExpense === null) {
            if ($newReceiptPath !== null) {
                Storage::disk('local')->delete($newReceiptPath);
            }

            return redirect()->back()->with('error', self::STALE_RECORD_MESSAGE);
        }

        if ($oldReceiptToDelete) {
            if (str_starts_with($oldReceiptToDelete, 'expenses/')) {
                Storage::disk('local')->delete($oldReceiptToDelete);
            } elseif (str_starts_with($oldReceiptToDelete, 'uploads/expenses/')) {
                $oldFile = public_path($oldReceiptToDelete);
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }
        }

        return redirect()->back()->with('success', "Data pengeluaran \"{$updatedExpense->name}\" berhasil diperbarui!");
    }

    public function destroyExpense(int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $name = DB::transaction(function () use ($id) {
            $expense = Expense::where('id', $id)->lockForUpdate()->firstOrFail();
            $expenseName = $expense->name;
            $expense->delete();

            ActivityLog::logAdmin(
                'Penghapusan Pengeluaran',
                "Menghapus data pengeluaran \"{$expenseName}\".",
                'payment',
                route('admin.expenses'),
                ['expense_id' => $id],
                false
            );

            return $expenseName;
        });

        return redirect()->back()->with('success', "Data pengeluaran \"{$name}\" berhasil dihapus.");
    }

    /**
     * KELOLA JADWAL & SESI
     */
    public function schedules(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin.');
        }

        $targetDate = $request->query('date', now('Asia/Jakarta')->toDateString());
        $slots = ScheduleSlot::withCount('bookings')->orderBy('start_time', 'asc')->get();

        foreach ($slots as $slot) {
            $slot->day_booked = SlotAvailabilityService::getBookedJeeps($slot->id, $targetDate);
            $slot->day_remaining = max(0, $slot->max_jeeps - $slot->day_booked);
        }

        return view('admin.schedules', compact('slots', 'targetDate'));
    }

    /**
     * Mem-parsing string tanggal format Y-m-d secara aman tanpa melempar exception.
     */
    private function parseValidYmdDate(mixed $value): ?Carbon
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return null;
        }

        $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);
        if (! $parsed || $parsed->format('Y-m-d') !== $trimmed) {
            return null;
        }

        return $parsed;
    }

    /**
     * Menyelesaikan parameter periode laporan secara aman dari query request.
     */
    private function resolveReportPeriod(Request $request): array
    {
        $now = Carbon::now();
        $period = $request->query('period', 'monthly');
        if (! is_string($period) || ! in_array($period, ['daily', 'monthly', 'yearly', 'custom'], true)) {
            $period = ($request->filled('start_date') || $request->filled('end_date')) ? 'custom' : 'monthly';
        }

        $parsedSelectedDate = $this->parseValidYmdDate($request->query('date')) ?? $now->copy();
        $selectedDate = $parsedSelectedDate->toDateString();

        $rawMonth = $request->query('month', (int) $now->format('m'));
        $rawYear = $request->query('year', (int) $now->format('Y'));

        if (is_string($rawMonth) && str_contains($rawMonth, '-')) {
            $parts = explode('-', $rawMonth, 2);
            $selectedYear = (int) $parts[0];
            $selectedMonth = (int) $parts[1];
        } else {
            $selectedYear = (int) $rawYear;
            $selectedMonth = (int) $rawMonth;
        }

        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = (int) $now->format('m');
        }
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = (int) $now->format('Y');
        }

        $parsedStart = $this->parseValidYmdDate($request->query('start_date'));
        $parsedEnd = $this->parseValidYmdDate($request->query('end_date'));
        if ($parsedStart && $parsedEnd && $parsedStart->gt($parsedEnd)) {
            [$parsedStart, $parsedEnd] = [$parsedEnd, $parsedStart];
        }

        $startDate = $parsedStart?->toDateString();
        $endDate = $parsedEnd?->toDateString();

        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        if ($period === 'daily') {
            $filterStart = $parsedSelectedDate->copy()->startOfDay();
            $filterEnd = $parsedSelectedDate->copy()->endOfDay();
            $periodLabel = 'Harian ('.$parsedSelectedDate->format('d/m/Y').')';
        } elseif ($period === 'monthly') {
            $filterStart = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->startOfMonth();
            $filterEnd = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->endOfMonth();
            $periodLabel = 'Bulan '.($monthNames[$selectedMonth] ?? $selectedMonth).' '.$selectedYear;
        } elseif ($period === 'yearly') {
            $filterStart = Carbon::createFromDate($selectedYear, 1, 1)->startOfYear();
            $filterEnd = Carbon::createFromDate($selectedYear, 12, 31)->endOfYear();
            $periodLabel = 'Tahun '.$selectedYear;
        } else {
            $filterStart = $parsedStart ? $parsedStart->copy()->startOfDay() : null;
            $filterEnd = $parsedEnd ? $parsedEnd->copy()->endOfDay() : null;
            $periodLabel = ($parsedStart ? $parsedStart->format('d/m/Y') : 'Awal')
                .' s/d '
                .($parsedEnd ? $parsedEnd->format('d/m/Y') : 'Sekarang');
        }

        return compact(
            'period',
            'selectedDate',
            'selectedMonth',
            'selectedYear',
            'startDate',
            'endDate',
            'filterStart',
            'filterEnd',
            'periodLabel'
        );
    }

    public function storeSchedule(Request $request)
    {
        $totalCapacity = $this->getTotalCapacity();
        $validated = $this->validateScheduleInput($request, $totalCapacity);

        $slot = ScheduleSlot::create([
            'slot_label' => $validated['slot_label'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'max_jeeps' => $validated['max_jeeps'] ?? 20,
            'is_active' => true,
        ]);

        ActivityLog::logAdmin(
            'Penambahan Sesi Jadwal',
            "Menambahkan sesi jadwal baru: {$slot->slot_label} ({$slot->start_time} - {$slot->end_time}).",
            'schedule',
            route('admin.schedules'),
            ['slot_id' => $slot->id],
            false
        );

        return redirect()->back()->with('success', "Sesi jadwal {$validated['slot_label']} berhasil ditambahkan!");
    }

    public function updateSchedule(Request $request, int $id)
    {
        $totalCapacity = $this->getTotalCapacity();
        $validated = $this->validateScheduleInput($request, $totalCapacity);

        $updatedSlot = DB::transaction(function () use ($id, $request, $validated) {
            $slot = ScheduleSlot::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($this->isStaleVersion($request, $slot)) {
                return null;
            }

            $slot->update([
                'slot_label' => $validated['slot_label'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'max_jeeps' => $validated['max_jeeps'] ?? $slot->max_jeeps ?? 20,
            ]);

            ActivityLog::logAdmin(
                'Pembaruan Sesi Jadwal',
                "Memperbarui sesi jadwal {$slot->slot_label} ({$slot->start_time} - {$slot->end_time}, kuota {$slot->max_jeeps}).",
                'schedule',
                route('admin.schedules'),
                ['slot_id' => $slot->id],
                false
            );

            return $slot;
        });

        if ($updatedSlot === null) {
            return redirect()->back()->with('error', self::STALE_RECORD_MESSAGE);
        }

        return redirect()->back()->with('success', "Jadwal sesi {$updatedSlot->slot_label} berhasil diperbarui!");
    }

    /**
     * Memvalidasi input sesi jadwal (mendukung format HH:MM / HH:MM:SS serta jadwal lintas tengah malam).
     */
    private function validateScheduleInput(Request $request, int $totalCapacity): array
    {
        $timeRegex = '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/';

        $validated = $request->validate([
            'slot_label' => 'required|string|max:100',
            'start_time' => ['required', 'string', "regex:{$timeRegex}"],
            'end_time' => ['required', 'string', "regex:{$timeRegex}"],
            'max_jeeps' => "nullable|integer|min:1|max:{$totalCapacity}",
        ], [
            'start_time.regex' => 'Format jam mulai tidak valid. Gunakan format HH:MM (contoh: 08:00).',
            'end_time.regex' => 'Format jam selesai tidak valid. Gunakan format HH:MM (contoh: 10:30).',
            'max_jeeps.max' => "Jumlah kuota jeep per sesi tidak boleh melebihi total armada ({$totalCapacity} Jeep).",
        ]);

        if (substr($validated['start_time'], 0, 5) === substr($validated['end_time'], 0, 5)) {
            throw ValidationException::withMessages([
                'end_time' => 'Jam selesai tidak boleh sama persis dengan jam mulai.',
            ]);
        }

        return $validated;
    }

    public function toggleSchedule(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($id, $request) {
            $slot = ScheduleSlot::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($this->isStaleVersion($request, $slot)) {
                return null;
            }

            $slot->is_active = ! $slot->is_active;
            $slot->save();

            $status = $slot->is_active ? 'Diaktifkan (Siaga)' : 'Dinonaktifkan (Libur)';

            ActivityLog::logAdmin(
                'Perubahan Status Sesi Jadwal',
                "Status sesi {$slot->slot_label} diubah menjadi {$status}.",
                'schedule',
                route('admin.schedules'),
                ['slot_id' => $slot->id, 'is_active' => (bool) $slot->is_active],
                false
            );

            return [
                'slot' => $slot,
                'message' => "Status sesi {$slot->slot_label} berhasil {$status}!",
            ];
        });

        if ($result === null) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'status' => 'conflict',
                    'message' => self::STALE_RECORD_MESSAGE,
                ], 409);
            }

            return redirect()->back()->with('error', self::STALE_RECORD_MESSAGE);
        }

        $slot = $result['slot'];
        $message = $result['message'];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => (bool) $slot->is_active,
                'status_label' => $slot->is_active ? 'Buka (Aktif)' : 'Tutup (Libur)',
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function destroySchedule(int $id)
    {
        $label = DB::transaction(function () use ($id) {
            $slot = ScheduleSlot::where('id', $id)->lockForUpdate()->firstOrFail();
            $slotLabel = $slot->slot_label;
            $slot->delete();

            ActivityLog::logAdmin(
                'Penghapusan Sesi Jadwal',
                "Menghapus sesi jadwal: {$slotLabel}.",
                'schedule',
                route('admin.schedules'),
                ['slot_id' => $id],
                false
            );

            return $slotLabel;
        });

        return redirect()->back()->with('success', "Sesi jadwal {$label} berhasil dihapus!");
    }

    /**
     * MANAJEMEN ULASAN
     */
    public function reviews(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || ! $user->isAdmin()) {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        $rawRating = $request->query('rating');
        $rating = (is_scalar($rawRating) && in_array((int) $rawRating, [1, 2, 3, 4, 5], true))
            ? (string) ((int) $rawRating)
            : null;

        $rawStatus = $request->query('status');
        $status = in_array($rawStatus, ['approved', 'hidden'], true) ? $rawStatus : null;

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? Review::sanitizeText(mb_substr($rawSearch, 0, 100)) : null;

        $query = Review::with(['user', 'package']);

        if ($rating !== null) {
            $query->where('rating', (int) $rating);
        }

        if ($status === 'approved') {
            $query->where('is_approved', true);
        } elseif ($status === 'hidden') {
            $query->where('is_approved', false);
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

        $reviews = $query->latest()->paginate(10)->withQueryString();
        $totalReviews = Review::count();
        $avgRating = Review::avg('rating') ?: 5.0;
        $fiveStarCount = Review::where('rating', 5)->count();

        return view('admin.reviews', compact(
            'reviews',
            'totalReviews',
            'avgRating',
            'fiveStarCount',
            'rating',
            'status',
            'search'
        ));
    }

    /**
     * Tampilkan atau sembunyikan ulasan dari halaman publik (moderasi admin)
     */
    public function toggleReviewApproval(int $id)
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        if (! $actor || ! $actor->isAdmin()) {
            abort(403);
        }

        $result = DB::transaction(function () use ($id) {
            $review = Review::with('user')->where('id', $id)->lockForUpdate()->firstOrFail();
            $review->is_approved = ! (bool) $review->is_approved;
            $review->save();

            $reviewerName = $review->user?->name ?? 'Wisatawan';
            $statusLabel = $review->is_approved ? 'ditampilkan di publik' : 'disembunyikan dari publik';

            ActivityLog::logAdmin(
                'Moderasi Status Ulasan',
                "Ulasan #{$review->id} milik {$reviewerName} kini {$statusLabel}.",
                'admin',
                route('admin.reviews'),
                ['review_id' => $review->id, 'is_approved' => (bool) $review->is_approved],
                false
            );

            return [
                'is_approved' => (bool) $review->is_approved,
                'statusLabel' => $statusLabel,
            ];
        });

        return redirect()->back()->with('success', "Ulasan berhasil {$result['statusLabel']}.");
    }

    private function recordRemainingSettlement(
        Booking $booking,
        string $paymentType,
        string $paymentMethodLabel,
        string $orderPrefix,
        string $transactionRef,
        string $activityChannel,
        ?string $notes = null,
        string $source = 'settle'
    ): float {
        $remaining = (float) $booking->remaining_amount;
        $admin = Auth::user();
        $adminName = $admin ? $admin->name : 'Admin Loket';
        $payload = [
            'settled_by_admin_id' => $admin?->id,
            'settled_by_admin_name' => $adminName,
            'settled_at' => now()->toDateTimeString(),
            'method' => $paymentMethodLabel,
            'source' => $source,
        ];
        if (is_string($notes) && trim($notes) !== '') {
            $payload['notes'] = trim($notes);
        }

        Payment::create([
            'booking_id' => $booking->id,
            'order_id' => $orderPrefix.'-'.$booking->booking_code.'-'.time().'-'.strtoupper(Str::random(4)),
            'transaction_ref' => $transactionRef,
            'payment_stage' => 'SETTLEMENT',
            'base_amount' => $remaining,
            'admin_fee' => 0.00,
            'gross_amount' => $remaining,
            'payment_type' => $paymentType,
            'payment_method' => $paymentMethodLabel,
            'payment_status' => 'SETTLED',
            'paid_at' => now(),
            'payload_response' => $payload,
        ]);

        $booking->update([
            'booking_status' => 'FULL_PAID',
            'paid_amount' => $booking->total_amount,
            'remaining_amount' => 0.00,
            'lock_expires_at' => null,
        ]);

        BookingAssignmentService::autoAssign($booking);
        BookingEmailService::sendTicket($booking->fresh());

        ActivityLog::logPaymentSuccess($booking, $remaining, $activityChannel, [
            'source' => $source,
        ]);

        return $remaining;
    }

    public function settleDp(int $id)
    {
        return DB::transaction(function () use ($id) {
            $booking = Booking::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($booking->booking_status !== 'DP_PAID' || (float) $booking->remaining_amount <= 0) {
                return redirect()->back()->with('error', "Booking {$booking->booking_code} tidak dalam status DP atau sudah lunas.");
            }

            $this->recordRemainingSettlement(
                $booking,
                'CASH_BASECAMP',
                'Tunai di Loket',
                'CASH',
                'CASH-BASECAMP',
                'Pelunasan di Loket Kasir Basecamp',
                null,
                'settle_dp'
            );

            return redirect()->back()->with('success', "Pelunasan untuk booking {$booking->booking_code} berhasil diterima!");
        });
    }

    public function assignDriver(Request $request, int $id)
    {
        if (! $request->filled('driver_id') || $request->input('driver_id') === 'random') {
            $autoDriver = Driver::where('is_active', true)
                ->withCount('assignments')
                ->orderBy('assignments_count', 'asc')
                ->inRandomOrder()
                ->first()
                ?? Driver::first();
            $request->merge(['driver_id' => $autoDriver?->id]);
        }

        if (! $request->filled('jeep_id') || $request->input('jeep_id') === 'random') {
            $existingAssign = BookingAssignment::where('booking_id', $id)->first();
            $jeepId = $existingAssign?->jeep_id;
            if (! $jeepId) {
                $randomJeep = Jeep::where('status', 'READY')->inRandomOrder()->first() ?? Jeep::inRandomOrder()->first();
                $jeepId = $randomJeep?->id;
            }
            $request->merge(['jeep_id' => $jeepId]);
        }

        $validated = $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'jeep_id' => 'nullable|exists:jeeps,id',
        ]);

        try {
            $driverName = DB::transaction(function () use ($id, $validated) {
                $booking = Booking::where('id', $id)->lockForUpdate()->firstOrFail();

                if (in_array($booking->booking_status, ['CANCELLED', 'EXPIRED'], true)) {
                    throw new \DomainException("Booking #{$booking->booking_code} sudah dibatalkan/kedaluwarsa dan tidak dapat ditugaskan armada.");
                }

                $driver = Driver::where('id', $validated['driver_id'])->lockForUpdate()->firstOrFail();
                $jeep = ! empty($validated['jeep_id'])
                    ? Jeep::where('id', $validated['jeep_id'])->lockForUpdate()->first()
                    : null;

                $tripDate = $booking->trip_date ? $booking->trip_date->toDateString() : null;
                $slotId = $booking->slot_id;

                if ($tripDate && $slotId) {
                    $driverConflict = BookingAssignment::where('driver_id', $driver->id)
                        ->where('booking_id', '!=', $booking->id)
                        ->whereHas('booking', function ($q) use ($tripDate, $slotId) {
                            $q->where('trip_date', $tripDate)
                                ->where('slot_id', $slotId)
                                ->whereNotIn('booking_status', ['CANCELLED', 'EXPIRED']);
                        })
                        ->lockForUpdate()
                        ->exists();

                    if ($driverConflict) {
                        throw new \DomainException("Driver {$driver->full_name} baru saja ditugaskan ke pesanan lain pada tanggal dan sesi yang sama. Silakan muat ulang halaman dan pilih driver lain.");
                    }

                    if ($jeep) {
                        $jeepConflict = BookingAssignment::where('jeep_id', $jeep->id)
                            ->where('booking_id', '!=', $booking->id)
                            ->whereHas('booking', function ($q) use ($tripDate, $slotId) {
                                $q->where('trip_date', $tripDate)
                                    ->where('slot_id', $slotId)
                                    ->whereNotIn('booking_status', ['CANCELLED', 'EXPIRED']);
                            })
                            ->lockForUpdate()
                            ->exists();

                        if ($jeepConflict) {
                            throw new \DomainException("Armada {$jeep->model_name} baru saja ditugaskan ke pesanan lain pada tanggal dan sesi yang sama. Silakan muat ulang halaman dan pilih armada lain.");
                        }
                    }
                }

                BookingAssignment::updateOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'jeep_id' => $jeep?->id,
                        'driver_id' => $driver->id,
                        'assigned_at' => now(),
                    ]
                );

                if ($booking->trip_date?->isToday() && $jeep) {
                    $jeep->update(['status' => 'ON_TRIP']);
                }

                // Riwayat Aktivitas: Penugasan Driver
                ActivityLog::logAdmin(
                    'Penugasan Driver',
                    "Menugaskan Driver Paguyuban: {$driver->full_name} untuk booking #{$booking->booking_code} ({$booking->customer_name}).",
                    'admin',
                    route('admin.dashboard', ['search' => $booking->booking_code]),
                    ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code, 'driver_id' => $driver->id, 'jeep_id' => $jeep?->id]
                );

                return $driver->full_name;
            });
        } catch (\DomainException $de) {
            return redirect()->back()->with('error', $de->getMessage());
        }

        return redirect()->back()->with('success', "Driver {$driverName} berhasil ditugaskan!");
    }

    /**
     * Daftarkan unit kendaraan / armada Jeep dan Driver baru ke dalam sistem.
     */
    public function storeJeep(Request $request)
    {
        $numericPlates = Jeep::pluck('plate_number')->filter(fn ($p) => is_numeric($p))->map(fn ($p) => (int) $p);
        $nextNumber = $numericPlates->isNotEmpty() ? $numericPlates->max() + 1 : (Jeep::count() + 1);

        if (! $request->filled('plate_number')) {
            $request->merge(['plate_number' => (string) $nextNumber]);
        }

        $validated = $request->validate([
            'plate_number' => 'required|string|max:20|unique:jeeps,plate_number',
            'driver_name' => 'required|string|max:100',
            'model_name' => 'nullable|string|max:100',
            'status' => 'required|in:READY,MAINTENANCE',
        ], [
            'plate_number.unique' => 'Nomor unit / plat tersebut sudah terdaftar pada armada lain.',
            'driver_name.required' => 'Nama driver wajib diisi.',
            'status.required' => 'Status awal armada wajib dipilih.',
        ]);

        $driverName = trim($validated['driver_name']);
        $plateNumber = trim($validated['plate_number']);
        $status = $validated['status'];
        $isActive = ($status === 'READY');

        $driver = Driver::create([
            'full_name' => $driverName,
            'phone_number' => '-',
            'license_number' => 'SIM-B1-'.(1000 + Driver::count() + 1),
            'is_active' => $isActive,
        ]);

        $modelName = ! empty($validated['model_name'])
            ? trim($validated['model_name'])
            : "Jeep #{$plateNumber} ({$driverName})";

        $jeep = Jeep::create([
            'plate_number' => $plateNumber,
            'model_name' => $modelName,
            'status' => $status,
        ]);

        ActivityLog::logAdmin(
            'Penambahan Armada & Driver',
            "Menambahkan unit armada baru: {$jeep->model_name} (No: {$jeep->plate_number}) bersama driver {$driverName}.",
            'admin',
            route('admin.armada')
        );

        return redirect()->back()->with('success', "Armada {$jeep->model_name} dan Driver {$driverName} berhasil ditambahkan ke Paguyuban!");
    }

    /**
     * Update status operasional armada Jeep (READY / ON_TRIP / MAINTENANCE)
     */
    public function updateJeepStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:READY,ON_TRIP,MAINTENANCE',
        ]);

        $statusLabel = [
            'READY' => 'Tersedia (Ready Pangkalan)',
            'ON_TRIP' => 'Sedang Digunakan (On Trip)',
            'MAINTENANCE' => 'Tidak Tersedia (Perbaikan/Servis)',
        ][$validated['status']] ?? $validated['status'];

        $jeepName = DB::transaction(function () use ($id, $validated, $statusLabel) {
            $jeep = Jeep::where('id', $id)->lockForUpdate()->firstOrFail();
            $jeep->update(['status' => $validated['status']]);

            // Sinkronkan status driver pasangannya
            preg_match('/\((.*?)\)/', $jeep->model_name, $m);
            $driverName = $m[1] ?? null;
            if ($driverName) {
                $driver = Driver::where('full_name', 'like', "%{$driverName}%")->lockForUpdate()->first();
                if ($driver) {
                    $driver->update(['is_active' => in_array($validated['status'], ['READY', 'ON_TRIP'])]);
                }
            }

            // Riwayat Aktivitas: Perubahan Status Jeep
            ActivityLog::logAdmin(
                'Pembaruan Status Armada',
                "Memperbarui status {$jeep->model_name} menjadi {$statusLabel}.",
                'admin',
                route('admin.armada')
            );

            return $jeep->model_name;
        });

        return redirect()->back()->with('success', "Status {$jeepName} berhasil diperbarui: {$statusLabel}!");
    }

    /**
     * Aktifkan seluruh armada Jeep menjadi TERSEDIA (READY)
     */
    public function activateAllJeeps()
    {
        DB::transaction(function () {
            Jeep::query()->update(['status' => 'READY']);
            Driver::query()->update(['is_active' => true]);

            ActivityLog::logAdmin(
                'Aktivasi Seluruh Armada & Driver',
                'Mengaktifkan seluruh armada Jeep dan personel Driver Paguyuban menjadi status TERSEDIA (Ready).',
                'admin',
                route('admin.armada')
            );
        });

        return redirect()->back()->with('success', 'Seluruh unit armada Jeep dan personel Driver Paguyuban berhasil diaktifkan menjadi TERSEDIA (Ready)!');
    }

    /**
     * Ubah status driver (Aktif / Nonaktif) - Selalu sinkron dengan status unit Jeep
     */
    public function toggleDriverStatus(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($id) {
            $driver = Driver::where('id', $id)->lockForUpdate()->firstOrFail();
            $newStatus = ! $driver->is_active;
            $driver->update(['is_active' => $newStatus]);

            // Sinkronkan status unit Jeep pasangannya
            $newJeepStatus = $newStatus ? 'READY' : 'MAINTENANCE';
            $jeep = Jeep::where('model_name', 'like', "%({$driver->full_name})%")->lockForUpdate()->first()
                ?? Jeep::where('model_name', 'like', "%{$driver->full_name}%")->lockForUpdate()->first();

            if (! $jeep) {
                $allDrivers = Driver::orderBy('id')->pluck('id')->toArray();
                $idx = array_search($id, $allDrivers);
                if ($idx !== false) {
                    $allJeeps = Jeep::orderBy('id')->get();
                    if (isset($allJeeps[$idx])) {
                        $jeep = Jeep::where('id', $allJeeps[$idx]->id)->lockForUpdate()->first();
                    }
                }
            }

            if ($jeep && $jeep->status !== 'ON_TRIP') {
                $jeep->update(['status' => $newJeepStatus]);
            }

            $statusText = $newStatus ? 'AKTIF (Siap Jalan & Unit Ready)' : 'NONAKTIF (Libur / Izin & Unit Servis)';

            ActivityLog::logAdmin(
                'Pembaruan Status Driver & Armada',
                "Mengubah status driver {$driver->full_name} beserta armada Jeep pasangannya menjadi {$statusText}.",
                'admin',
                route('admin.armada')
            );

            return ['name' => $driver->full_name, 'statusText' => $statusText];
        });

        return redirect()->back()->with('success', "Status driver {$result['name']} dan armada Jeep pasangannya berhasil diubah menjadi {$result['statusText']}!");
    }

    /**
     * Hapus data driver dari sistem paguyuban - Selalu sinkron menghapus armada Jeep pasangannya
     */
    public function destroyDriver(int $id)
    {
        try {
            $name = DB::transaction(function () use ($id) {
                $driver = Driver::where('id', $id)->lockForUpdate()->firstOrFail();
                $driverName = $driver->full_name;

                // Cek apakah driver memiliki riwayat penugasan booking
                if ($driver->assignments()->lockForUpdate()->exists()) {
                    throw new \DomainException("Driver {$driverName} tidak dapat dihapus karena memiliki riwayat penugasan transaksi booking. Silakan gunakan tombol 'Nonaktifkan' agar driver tidak lagi ditugaskan pada trip baru.");
                }

                // Cari armada Jeep yang berpasangan dengan driver ini
                $jeep = Jeep::where('model_name', 'like', "%({$driverName})%")->lockForUpdate()->first()
                    ?? Jeep::where('model_name', 'like', "%{$driverName}%")->lockForUpdate()->first();

                if (! $jeep && Jeep::count() > 0) {
                    $allDrivers = Driver::orderBy('id')->pluck('id')->toArray();
                    $driverIdx = array_search($id, $allDrivers);
                    if ($driverIdx !== false) {
                        $allJeeps = Jeep::orderBy('id')->get();
                        if (isset($allJeeps[$driverIdx])) {
                            $candidateJeep = Jeep::where('id', $allJeeps[$driverIdx]->id)->lockForUpdate()->first();
                            if ($candidateJeep && ! $candidateJeep->assignments()->lockForUpdate()->exists()) {
                                $jeep = $candidateJeep;
                            }
                        }
                    }
                }

                if ($jeep && $jeep->assignments()->lockForUpdate()->exists()) {
                    throw new \DomainException("Armada {$jeep->model_name} memiliki riwayat penugasan transaksi booking sehingga tidak dapat dihapus.");
                }

                $driver->delete();
                if ($jeep) {
                    $jeep->delete();
                }

                ActivityLog::logAdmin(
                    'Penghapusan Driver & Armada',
                    "Menghapus data driver {$driverName} beserta unit armada Jeep pasangannya dari daftar paguyuban.",
                    'admin',
                    route('admin.armada')
                );

                return $driverName;
            });
        } catch (\DomainException $de) {
            return redirect()->back()->withErrors([$de->getMessage()]);
        }

        return redirect()->back()->with('success', "Driver {$name} beserta unit armada Jeep pasangannya berhasil dihapus dari sistem!");
    }

    /**
     * Hapus unit armada Jeep dari sistem - Selalu sinkron menghapus driver pasangannya
     */
    public function destroyJeep(int $id)
    {
        try {
            $name = DB::transaction(function () use ($id) {
                $jeep = Jeep::where('id', $id)->lockForUpdate()->firstOrFail();
                $jeepName = $jeep->model_name;

                if ($jeep->assignments()->lockForUpdate()->exists()) {
                    throw new \DomainException("Armada {$jeepName} tidak dapat dihapus karena memiliki riwayat penugasan transaksi booking.");
                }

                preg_match('/\((.*?)\)/', $jeepName, $matches);
                $driverName = $matches[1] ?? null;
                $driver = null;
                if ($driverName) {
                    $driver = Driver::where('full_name', 'like', "%{$driverName}%")->lockForUpdate()->first();
                }

                if ($driver && $driver->assignments()->lockForUpdate()->exists()) {
                    throw new \DomainException("Driver {$driver->full_name} memiliki riwayat transaksi booking sehingga tidak dapat dihapus.");
                }

                $jeep->delete();
                $driver?->delete();

                ActivityLog::logAdmin(
                    'Penghapusan Armada & Driver',
                    "Menghapus unit armada: {$jeepName} beserta driver pasangannya dari daftar paguyuban.",
                    'admin',
                    route('admin.armada')
                );

                return $jeepName;
            });
        } catch (\DomainException $de) {
            return redirect()->back()->withErrors([$de->getMessage()]);
        }

        return redirect()->back()->with('success', "Armada {$name} berhasil dihapus dari sistem!");
    }

    /**
     * Batalkan Reservasi / Booking
     */
    public function cancelBooking(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        $actorName = $user ? "Admin: {$user->name}" : 'Admin Loket';

        return DB::transaction(function () use ($id, $actorName) {
            $booking = Booking::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($booking->booking_status === 'CANCELLED') {
                return redirect()->back()->with('error', "Booking #{$booking->booking_code} sudah dibatalkan sebelumnya oleh admin lain.");
            }

            if ($booking->booking_status === 'COMPLETED') {
                return redirect()->back()->with('error', "Booking #{$booking->booking_code} sudah selesai (COMPLETED) dan tidak dapat dibatalkan.");
            }

            $booking->update(['booking_status' => 'CANCELLED']);

            // Bebaskan penugasan armada jika ada dan sinkronkan status jeep hari ini
            $assignments = BookingAssignment::where('booking_id', $id)->lockForUpdate()->get();
            $jeepIds = $assignments->pluck('jeep_id')->filter()->unique()->all();
            BookingAssignment::where('booking_id', $id)->delete();

            if (! empty($jeepIds) && $booking->trip_date?->isToday()) {
                foreach ($jeepIds as $jeepId) {
                    $hasOtherTripToday = BookingAssignment::where('jeep_id', $jeepId)
                        ->whereHas('booking', function ($q) {
                            $q->where('trip_date', now()->toDateString())
                                ->whereIn('booking_status', ['DP_PAID', 'FULL_PAID']);
                        })->exists();
                    if (! $hasOtherTripToday) {
                        Jeep::where('id', $jeepId)->where('status', 'ON_TRIP')->update(['status' => 'READY']);
                    }
                }
            }

            // Notifikasi & Riwayat Aktivitas: Pembatalan Booking
            ActivityLog::logBookingCancelled($booking, $actorName);

            return redirect()->back()->with('success', "Booking #{$booking->booking_code} berhasil dibatalkan.");
        });
    }

    /**
     * Ubah Jadwal Booking (Reschedule untuk Menyelesaikan Bentrok / Cuaca / Permintaan Wisatawan)
     */
    public function rescheduleBooking(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        $booking = Booking::with(['package', 'slot', 'assignments.jeep', 'assignments.driver'])->findOrFail($id);

        $validated = $request->validate([
            'trip_date' => 'required|date',
            'slot_id' => 'required|exists:schedule_slots,id',
            'reason' => 'nullable|string|max:255',
            'admin_note' => 'nullable|string|max:500',
            'force' => 'nullable|boolean',
            'expected_updated_at' => 'nullable|string',
        ]);

        $newTripDate = $validated['trip_date'];
        $oldTripDate = $booking->trip_date ? $booking->trip_date->format('Y-m-d') : '-';
        $oldSlotLabel = $booking->slot ? ($booking->slot->slot_label.' ('.$booking->slot->start_time.' - '.$booking->slot->end_time.' WIB)') : '-';

        // Cek apakah ada perubahan
        if ($oldTripDate === $newTripDate && (int) $booking->slot_id === (int) $validated['slot_id']) {
            return redirect()->back()->with('info', "Jadwal booking {$booking->booking_code} tidak berubah (tanggal dan sesi waktu sama).");
        }

        $reason = $validated['reason'] ?? 'Penyelesaian Bentrok / Reschedule';
        $note = $validated['admin_note'] ?? null;

        try {
            DB::transaction(function () use ($id, $newTripDate, $validated, $oldTripDate, $oldSlotLabel, $reason, $note, $user, $request) {
                $booking = Booking::with(['assignments.jeep'])->where('id', $id)->lockForUpdate()->firstOrFail();

                if ($this->isStaleVersion($request, $booking)) {
                    throw new \DomainException(self::STALE_RECORD_MESSAGE);
                }

                // Lock baris ScheduleSlot tujuan
                $newSlot = ScheduleSlot::whereKey($validated['slot_id'])->lockForUpdate()->firstOrFail();

                // Hitung sisa sesi tujuan dengan MENGECUALIKAN booking yang sedang diubah
                $remaining = SlotAvailabilityService::getRemainingJeeps($newSlot->id, $newTripDate, $booking->id);

                if ($booking->jeep_quantity > $remaining && ! $request->boolean('force')) {
                    throw new \DomainException("Bentrok Jadwal / Kuota Penuh: Sesi {$newSlot->slot_label} pada tanggal ".date('d/m/Y', strtotime($newTripDate))." hanya tersisa {$remaining} Jeep (booking ini butuh {$booking->jeep_quantity} Jeep). Silakan pilih sesi lain atau centang 'Tetap Jadwalkan (Override Kuota Paguyuban)'.");
                }

                $booking->trip_date = $newTripDate;
                $booking->slot_id = $newSlot->id;

                // Catat log reschedule ke customer_notes untuk jejak audit
                $rescheduleNote = '[Reschedule: '.date('d/m/Y H:i').' oleh '.($user->name ?? 'Admin')." - {$reason}";
                if ($note) {
                    $rescheduleNote .= " ({$note})";
                }
                $rescheduleNote .= ']';

                if (! empty($booking->customer_notes)) {
                    $booking->customer_notes .= "\n".$rescheduleNote;
                } else {
                    $booking->customer_notes = $rescheduleNote;
                }

                $booking->save();

                // Perbarui status armada Jeep jika tanggal dipindahkan ke atau dari hari ini
                $assignment = $booking->assignments->first();
                if ($assignment && $assignment->jeep) {
                    if ($booking->trip_date->isToday()) {
                        $assignment->jeep->update(['status' => 'ON_TRIP']);
                    } else {
                        if ($assignment->jeep->status === 'ON_TRIP') {
                            $hasOtherTripToday = BookingAssignment::where('jeep_id', $assignment->jeep_id)
                                ->where('booking_id', '!=', $booking->id)
                                ->whereHas('booking', function ($q) {
                                    $q->where('trip_date', now()->toDateString())
                                        ->whereIn('booking_status', ['DP_PAID', 'FULL_PAID']);
                                })->exists();

                            if (! $hasOtherTripToday) {
                                $assignment->jeep->update(['status' => 'READY']);
                            }
                        }
                    }
                }

                // Catat riwayat aktivitas admin & notifikasi sistem
                ActivityLog::logAdmin(
                    'Perubahan Jadwal Booking (Reschedule)',
                    "Mengubah jadwal booking #{$booking->booking_code} ({$booking->customer_name}) dari {$oldTripDate} ({$oldSlotLabel}) menjadi {$newTripDate} sesi {$newSlot->slot_label} ({$newSlot->start_time} - {$newSlot->end_time} WIB). Alasan: {$reason}.",
                    'schedule',
                    route('admin.bookings', ['search' => $booking->booking_code]),
                    ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code, 'old_trip_date' => $oldTripDate, 'new_trip_date' => $newTripDate, 'new_slot_id' => $newSlot->id, 'reason' => $reason]
                );
            });
        } catch (\DomainException $de) {
            return redirect()->back()->with('error', $de->getMessage());
        }

        $newSlot = ScheduleSlot::find($validated['slot_id']);

        return redirect()->back()->with('success', "Jadwal booking {$booking->booking_code} berhasil diubah ke tanggal ".date('d F Y', strtotime($newTripDate))." ({$newSlot?->slot_label})!");
    }

    /**
     * Cek Ketersediaan Kuota Sesi Jadwal Secara Dinamis (AJAX / Realtime untuk Modal Reschedule)
     */
    public function checkSlotAvailability(Request $request)
    {
        $rawDate = $request->query('date', date('Y-m-d'));
        $parsedDate = $this->parseValidYmdDate($rawDate);
        if (! $parsedDate) {
            return response()->json(['error' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.'], 422);
        }

        $date = $parsedDate->toDateString();
        $excludeBookingId = (int) $request->query('exclude_booking_id', 0);

        $result = SlotAvailabilityService::getSlotAvailability($date, 1, $excludeBookingId);

        return response()->json([
            'date' => $date,
            'slots' => $result['slots'],
        ]);
    }

    /**
     * Tandai Semua Notifikasi Sudah Dibaca
     */
    public function markAllNotificationsRead(Request $request)
    {
        ActivityLog::unread()->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Tandai Satu Notifikasi Sudah Dibaca
     */
    public function markNotificationRead(Request $request, int $id)
    {
        $activity = ActivityLog::findOrFail($id);
        if (! $activity->is_read) {
            $activity->update(['is_read' => true]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => ActivityLog::unread()->count(),
            ]);
        }

        return redirect()->back();
    }

    /**
     * Halaman Pengaturan Sistem & Operasional Basecamp Paguyuban
     */
    public function settings(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403);
        }

        $settingsFile = BasecampService::settingsFilePath();
        $basecamp = [
            'name' => 'Paguyuban Jeep Wukirsari Adventure',
            'basecamp_address' => 'Jl. Bebeng - Cangkringan, Wukirsari, Kapanewon Cangkringan, Kabupaten Sleman, D.I. Yogyakarta 55583',
            'cs_phone' => '+62 812-2867-7843',
            'operational_hours' => '06:00 - 18:00 WIB',
            'dp_percentage' => 30,
            'max_pax_per_jeep' => 4,
            'checkin_lead_minutes' => 30,
            'google_maps_url' => 'https://maps.app.goo.gl/4JDthdZY315Qpf6D6',
            'hero_badge' => 'Offroad Lereng Merapi',
            'hero_headline' => 'Jelajahi Keindahan Alam Merapi Bersama Jeep Wukirsari',
            'hero_subtitle' => 'Rasakan petualangan seru menyusuri jalur lava dan menikmati panorama Merapi bersama pemandu lokal berpengalaman.',
            'cancellation_terms' => 'Pembatalan maksimal H-1 sebelum jam keberangkatan dengan pengembalian dana DP 50% atau perubahan jadwal gratis 1x.',
            'payment_channel' => 'Midtrans Payment Gateway (QRIS, VA, E-Wallet)',
            'qris_info' => 'QRIS Dinamis Otomatis via Midtrans / QRIS Statis Loket Pangkalan',
            'bank_account_info' => 'Bank Mandiri: 137-00-1234567-8 a/n Paguyuban Jeep Wukirsari',
            'hero_background' => null,
            'auth_background' => null,
            'hero_location_0' => 'Susur Kali Gendol',
            'hero_slide_1' => null,
            'hero_location_1' => 'Spot Sunrise',
            'hero_slide_2' => null,
            'hero_location_2' => 'Jalur Offroad',
            'hero_slide_3' => null,
            'hero_location_3' => 'Museum Kampung Hilang',
            'hero_slide_4' => null,
            'hero_location_4' => 'Manuver Air',
            'gallery_title' => 'Jelajahi Momen Indah Bersama Kami',
            'gallery_subtitle' => 'Kumpulan foto perjalanan seru di berbagai rute wisata.',
            'gallery_image_1' => null,
            'gallery_caption_1' => 'Petualangan Jeep Merapi',
            'gallery_image_2' => null,
            'gallery_caption_2' => 'Sunrise Tour Merapi',
            'gallery_image_3' => null,
            'gallery_caption_3' => 'Bunker Kaliadem Merapi',
            'gallery_image_4' => null,
            'gallery_caption_4' => 'Rute Kali Kuning Offroad',
            'gallery_image_5' => null,
            'gallery_caption_5' => 'Lembah Panorama Merapi',
            'notify_booking_new' => true,
            'notify_payment_success' => true,
            'notify_cancellation' => true,
            'notify_wa' => true,
        ];

        if (file_exists($settingsFile)) {
            $saved = json_decode(file_get_contents($settingsFile), true);
            if (is_array($saved)) {
                $basecamp = array_merge($basecamp, $saved);
            }
        }

        $adminAccounts = User::where('role', 'admin')
            ->orderByDesc('is_active')
            ->orderByDesc('last_seen_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'is_active', 'last_seen_at', 'created_at', 'updated_at']);

        return view('admin.settings', compact('user', 'basecamp', 'adminAccounts'));
    }

    /**
     * Simpan Perubahan Profil & Password Admin
     */
    public function updateAdminProfile(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:100|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:25',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
            'expected_updated_at' => 'nullable|string',
        ]);

        if ($this->isStaleVersion($request, $user->fresh())) {
            return redirect()->back()->with('error', self::STALE_RECORD_MESSAGE);
        }

        $emailChanged = ! empty($validated['email']) && $validated['email'] !== $user->email;
        if ($emailChanged && (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password))) {
            return redirect()->back()->withErrors(['current_password' => 'Password saat ini wajib diisi dan benar untuk mengubah email admin.'])->withInput();
        }

        $passwordChanged = false;
        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password)) {
                return redirect()->back()->withErrors(['current_password' => 'Password saat ini yang Anda masukkan salah.'])->withInput();
            }
            $user->password = Hash::make($validated['new_password']);
            $passwordChanged = true;
        }

        if (! empty($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (! empty($validated['email'])) {
            $user->email = $validated['email'];
        }
        if (isset($validated['phone'])) {
            $user->phone = $validated['phone'];
        }
        $user->save();

        if ($passwordChanged) {
            Auth::logoutOtherDevices($validated['new_password']);
        }

        ActivityLog::logAdmin(
            'Pembaruan Akun Admin',
            "Admin memperbarui profil & kredensial akun ({$user->email}).",
            'admin',
            route('admin.settings')
        );

        $redirect = redirect()->back()->with('success', 'Profil dan kredensial akun admin berhasil diperbarui!');
        if ($passwordChanged && ! $emailChanged && $user->email_verified_at !== null) {
            $freshUser = $user->fresh();
            if ($freshUser) {
                $redirect->withCookie(app(\App\Services\EmailOtpService::class)->makeTrustedCookie($freshUser, $request));
            }
        }

        return $redirect;
    }

    /**
     * Simpan Konfigurasi Operasional Basecamp & Kebijakan Trip
     */
    public function updateBasecampSettings(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'basecamp_address' => 'nullable|string|max:255',
            'cs_phone' => 'nullable|string|max:30',
            'operational_hours' => 'nullable|string|max:100',
            'dp_percentage' => 'nullable|numeric|min:10|max:100',
            'max_pax_per_jeep' => 'nullable|integer|min:1|max:6',
            'checkin_lead_minutes' => 'nullable|integer|min:10|max:120',
            'google_maps_url' => 'nullable|url|max:255',
            'hero_badge' => 'nullable|string|max:100',
            'hero_headline' => 'nullable|string|max:200',
            'hero_subtitle' => 'nullable|string|max:500',
            'cancellation_terms' => 'nullable|string|max:1000',
            'payment_channel' => 'nullable|string|max:150',
            'qris_info' => 'nullable|string|max:255',
            'bank_account_info' => 'nullable|string|max:255',
            'notify_booking_new' => 'nullable',
            'notify_payment_success' => 'nullable',
            'notify_cancellation' => 'nullable',
            'notify_wa' => 'nullable',
            // Hero Background fields
            'hero_background' => 'nullable|string|max:500',
            'hero_background_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_hero_background' => 'nullable',
            'auth_background' => 'nullable|string|max:500',
            'auth_background_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_auth_background' => 'nullable',
            'hero_location_0' => 'nullable|string|max:100',
            'hero_slide_1' => 'nullable|string|max:500',
            'hero_slide_1_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_hero_slide_1' => 'nullable',
            'hero_location_1' => 'nullable|string|max:100',
            'hero_slide_2' => 'nullable|string|max:500',
            'hero_slide_2_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_hero_slide_2' => 'nullable',
            'hero_location_2' => 'nullable|string|max:100',
            'hero_slide_3' => 'nullable|string|max:500',
            'hero_slide_3_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_hero_slide_3' => 'nullable',
            'hero_location_3' => 'nullable|string|max:100',
            'hero_slide_4' => 'nullable|string|max:500',
            'hero_slide_4_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_hero_slide_4' => 'nullable',
            'hero_location_4' => 'nullable|string|max:100',
            // Gallery Beranda fields
            'gallery_title' => 'nullable|string|max:150',
            'gallery_subtitle' => 'nullable|string|max:255',
            'gallery_image_1' => 'nullable|string|max:1000',
            'gallery_image_1_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_gallery_image_1' => 'nullable',
            'gallery_caption_1' => 'nullable|string|max:100',
            'gallery_image_2' => 'nullable|string|max:1000',
            'gallery_image_2_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_gallery_image_2' => 'nullable',
            'gallery_caption_2' => 'nullable|string|max:100',
            'gallery_image_3' => 'nullable|string|max:1000',
            'gallery_image_3_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_gallery_image_3' => 'nullable',
            'gallery_caption_3' => 'nullable|string|max:100',
            'gallery_image_4' => 'nullable|string|max:1000',
            'gallery_image_4_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_gallery_image_4' => 'nullable',
            'gallery_caption_4' => 'nullable|string|max:100',
            'gallery_image_5' => 'nullable|string|max:1000',
            'gallery_image_5_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'reset_gallery_image_5' => 'nullable',
            'gallery_caption_5' => 'nullable|string|max:100',
        ]);

        $settingsFile = BasecampService::settingsFilePath();
        $existing = [];
        if (file_exists($settingsFile)) {
            $existing = json_decode(file_get_contents($settingsFile), true) ?: [];
        }

        // Folder upload background
        $destinationPath = public_path('uploads/hero');
        if (! file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        if ($request->boolean('reset_hero_background')) {
            unset($existing['hero_background']);
        } elseif ($request->hasFile('hero_background_file')) {
            $file = $request->file('hero_background_file');
            $ext = $file->guessExtension() ?: 'jpg';
            $fileName = 'hero_bg_'.time().'_'.Str::random(6).'.'.$ext;
            $file->move($destinationPath, $fileName);
            $existing['hero_background'] = 'uploads/hero/'.$fileName;
        } elseif ($request->filled('hero_background')) {
            $bgVal = trim((string) $request->input('hero_background'));
            if (! preg_match('/^(?:https?:\/\/|\/|uploads\/|img\/|images\/)/i', $bgVal)) {
                return back()->withErrors(['hero_background' => 'URL gambar harus berupa http(s):// atau path lokal yang valid.']);
            }
            $existing['hero_background'] = $bgVal;
        }

        if ($request->boolean('reset_auth_background')) {
            unset($existing['auth_background']);
        } elseif ($request->hasFile('auth_background_file')) {
            $file = $request->file('auth_background_file');
            $ext = $file->guessExtension() ?: 'jpg';
            $fileName = 'auth_bg_'.time().'_'.Str::random(6).'.'.$ext;
            $file->move($destinationPath, $fileName);
            $existing['auth_background'] = 'uploads/hero/'.$fileName;
        } elseif ($request->filled('auth_background')) {
            $authBgVal = trim((string) $request->input('auth_background'));
            if (! preg_match('/^(?:https?:\/\/|\/|uploads\/|img\/|images\/)/i', $authBgVal)) {
                return back()->withErrors(['auth_background' => 'URL gambar harus berupa http(s):// atau path lokal yang valid.']);
            }
            $existing['auth_background'] = $authBgVal;
        }

        for ($i = 1; $i <= 4; $i++) {
            $resetKey = "reset_hero_slide_{$i}";
            $fileKey = "hero_slide_{$i}_file";
            $textKey = "hero_slide_{$i}";
            if ($request->boolean($resetKey)) {
                unset($existing[$textKey]);
            } elseif ($request->hasFile($fileKey)) {
                $file = $request->file($fileKey);
                $ext = $file->guessExtension() ?: 'jpg';
                $fileName = "hero_slide_{$i}_".time().'_'.Str::random(6).'.'.$ext;
                $file->move($destinationPath, $fileName);
                $existing[$textKey] = 'uploads/hero/'.$fileName;
            } elseif ($request->filled($textKey)) {
                $slideVal = trim((string) $request->input($textKey));
                if (! preg_match('/^(?:https?:\/\/|\/|uploads\/|img\/|images\/)/i', $slideVal)) {
                    return back()->withErrors([$textKey => 'URL gambar harus berupa http(s):// atau path lokal yang valid.']);
                }
                $existing[$textKey] = $slideVal;
            }
        }

        $galleryDestination = public_path('uploads/gallery');
        if (! file_exists($galleryDestination)) {
            mkdir($galleryDestination, 0755, true);
        }

        for ($i = 1; $i <= 5; $i++) {
            $resetKey = "reset_gallery_image_{$i}";
            $fileKey = "gallery_image_{$i}_file";
            $textKey = "gallery_image_{$i}";
            $captionKey = "gallery_caption_{$i}";

            if ($request->boolean($resetKey)) {
                unset($existing[$textKey]);
            } elseif ($request->hasFile($fileKey)) {
                $file = $request->file($fileKey);
                $ext = $file->guessExtension() ?: 'jpg';
                $fileName = "gallery_{$i}_".time().'_'.Str::random(6).'.'.$ext;
                $file->move($galleryDestination, $fileName);
                $existing[$textKey] = 'uploads/gallery/'.$fileName;
            } elseif ($request->filled($textKey)) {
                $galVal = trim((string) $request->input($textKey));
                if (! preg_match('/^(?:https?:\/\/|\/|uploads\/|img\/|images\/)/i', $galVal)) {
                    return back()->withErrors([$textKey => 'URL gambar harus berupa http(s):// atau path lokal yang valid.']);
                }
                $existing[$textKey] = $galVal;
            }

            if ($request->has($captionKey)) {
                $existing[$captionKey] = $request->input($captionKey);
            }
        }

        // Tangani boolean checkbox bila form notifikasi dikirimkan
        if ($request->has('is_notification_form')) {
            $validated['notify_booking_new'] = $request->boolean('notify_booking_new');
            $validated['notify_payment_success'] = $request->boolean('notify_payment_success');
            $validated['notify_cancellation'] = $request->boolean('notify_cancellation');
            $validated['notify_wa'] = $request->boolean('notify_wa');
        }

        // Bersihkan objek UploadedFile dari $validated sebelum simpan
        $cleanValidated = array_filter($validated, fn ($val) => ! ($val instanceof UploadedFile));
        unset(
            $cleanValidated['hero_background_file'],
            $cleanValidated['auth_background_file'],
            $cleanValidated['hero_slide_1_file'],
            $cleanValidated['hero_slide_2_file'],
            $cleanValidated['hero_slide_3_file'],
            $cleanValidated['hero_slide_4_file'],
            $cleanValidated['gallery_image_1_file'],
            $cleanValidated['gallery_image_2_file'],
            $cleanValidated['gallery_image_3_file'],
            $cleanValidated['gallery_image_4_file'],
            $cleanValidated['gallery_image_5_file']
        );

        $expectedSettingsVersion = $request->input('expected_settings_updated_at');
        if (is_string($expectedSettingsVersion) && trim($expectedSettingsVersion) !== '' && ! empty($existing['updated_at'])) {
            try {
                $currentTs = Carbon::parse($existing['updated_at'])->getTimestamp();
                $expectedTs = Carbon::parse($expectedSettingsVersion)->getTimestamp();
                if ($currentTs !== $expectedTs) {
                    return redirect()->back()->with('error', self::STALE_RECORD_MESSAGE);
                }
            } catch (\Throwable) {
                // Abaikan jika format timestamp lama tidak valid
            }
        }

        $merged = array_merge($existing, array_filter($cleanValidated, fn ($val) => $val !== null));
        $merged['updated_at'] = now()->toISOString();
        file_put_contents($settingsFile, json_encode($merged, JSON_PRETTY_PRINT), LOCK_EX);

        ActivityLog::logAdmin(
            'Pembaruan Pengaturan Basecamp',
            'Admin memperbarui konfigurasi sistem, operasional, atau kebijakan pangkalan.',
            'admin',
            route('admin.settings')
        );

        return redirect()->back()->with('success', 'Pengaturan berhasil diperbarui!');
    }

    /**
     * Tambah akun administrator baru (Opsi B: multi-admin dengan soft-disable).
     */
    public function storeAdminAccount(Request $request)
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        if (! $actor || ! $actor->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'admin_name' => 'required|string|max:100',
            'admin_email' => 'required|email|max:100|unique:users,email',
            'admin_phone' => 'nullable|string|max:25',
            'admin_password' => 'required|string|min:6|confirmed',
        ], [
            'admin_name.required' => 'Nama admin baru wajib diisi.',
            'admin_email.required' => 'Email admin baru wajib diisi.',
            'admin_email.unique' => 'Email tersebut sudah terdaftar di sistem.',
            'admin_password.min' => 'Password minimal 6 karakter.',
            'admin_password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $newAdmin = User::create([
            'name' => trim($validated['admin_name']),
            'email' => Str::lower(trim($validated['admin_email'])),
            'phone' => isset($validated['admin_phone']) ? trim((string) $validated['admin_phone']) : null,
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make($validated['admin_password']),
        ]);

        ActivityLog::logAdmin(
            'Penambahan Akun Admin',
            "Menambahkan akun admin baru: {$newAdmin->name} ({$newAdmin->email}).",
            'admin',
            route('admin.settings').'#admin',
            ['target_admin_id' => $newAdmin->id, 'target_admin_email' => $newAdmin->email],
            false
        );

        return redirect(route('admin.settings').'#admin')
            ->with('success', "Akun admin {$newAdmin->name} berhasil ditambahkan.");
    }

    /**
     * Aktifkan atau nonaktifkan akun administrator (soft-disable agar audit trail tetap utuh).
     */
    public function toggleAdminAccount(Request $request, int $id)
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        if (! $actor || ! $actor->isAdmin()) {
            abort(403);
        }

        try {
            $result = DB::transaction(function () use ($id, $actor, $request) {
                $target = User::where('id', $id)->where('role', 'admin')->lockForUpdate()->firstOrFail();

                if ($this->isStaleVersion($request, $target)) {
                    throw new \DomainException(self::STALE_RECORD_MESSAGE);
                }

                $currentlyActive = (bool) ($target->is_active ?? true);

                if ($currentlyActive && $target->id === $actor->id) {
                    throw new \DomainException('Anda tidak dapat menonaktifkan akun admin Anda sendiri.');
                }

                if ($currentlyActive) {
                    $activeAdminCount = User::where('role', 'admin')
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->count();

                    if ($activeAdminCount <= 1) {
                        throw new \DomainException('Tidak dapat menonaktifkan admin aktif terakhir di sistem.');
                    }
                }

                $target->is_active = ! $currentlyActive;
                $target->save();

                $statusLabel = $target->is_active ? 'DIAKTIFKAN' : 'DINONAKTIFKAN';

                ActivityLog::logAdmin(
                    'Perubahan Status Akun Admin',
                    "Akun admin {$target->name} ({$target->email}) telah {$statusLabel}.",
                    'admin',
                    route('admin.settings').'#admin',
                    ['target_admin_id' => $target->id, 'is_active' => (bool) $target->is_active],
                    false
                );

                return [
                    'name' => $target->name,
                    'statusLabel' => $target->is_active ? 'diaktifkan' : 'dinonaktifkan',
                ];
            });
        } catch (\DomainException $de) {
            return redirect(route('admin.settings').'#admin')->with('error', $de->getMessage());
        }

        return redirect(route('admin.settings').'#admin')
            ->with('success', "Akun admin {$result['name']} berhasil {$result['statusLabel']}.");
    }

    /**
     * Menyetujui bukti transfer manual Bank BPD DIY
     */
    public function verifyPayment(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        return DB::transaction(function () use ($id, $user) {
            /** @var Booking $booking */
            $booking = Booking::where('id', $id)->lockForUpdate()->firstOrFail();

            // Guard status: hanya proses jika masih menunggu konfirmasi
            if ($booking->booking_status !== 'WAITING_CONFIRMATION') {
                return redirect()->back()->with('error', "Pesanan {$booking->booking_code} sudah diproses atau statusnya telah berubah.");
            }

            // Temukan transaksi pembayaran pending terkait transfer manual
            $payment = Payment::where('booking_id', $booking->id)
                ->where('payment_type', 'MANUAL_BPD_DIY')
                ->where('payment_status', 'PENDING')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return redirect()->back()->with('error', "Tidak ditemukan data bukti transfer pending untuk booking {$booking->booking_code}.");
            }

            $totalAmountInt = (int) round($booking->total_amount);
            $grossInt = (int) round($payment->gross_amount);

            // Tentukan status akhir: FULL_PAID atau DP_PAID
            if ($payment->payment_stage === 'FULL_PAYMENT' || $booking->payment_mode === 'FULL' || $grossInt >= $totalAmountInt) {
                $newBookingStatus = 'FULL_PAID';
                $newPaidAmount = $totalAmountInt;
                $newRemainingAmount = 0.00;
            } else {
                $newBookingStatus = 'DP_PAID';
                $newPaidAmount = $grossInt;
                $newRemainingAmount = max(0.00, $totalAmountInt - $grossInt);
            }

            $adminVerificationMeta = [
                'verified_by_admin_id' => $user->id,
                'verified_by_admin_name' => $user->name,
                'verified_at' => now()->toDateTimeString(),
                'method' => 'Bank BPD DIY Manual Transfer Verification',
            ];

            $existingPayload = is_array($payment->payload_response) ? $payment->payload_response : [];
            $payment->update([
                'payment_status' => 'SETTLED',
                'paid_at' => now(),
                'payload_response' => array_merge($existingPayload, $adminVerificationMeta),
            ]);

            Payment::where('booking_id', $booking->id)
                ->where('id', '!=', $payment->id)
                ->where('payment_status', 'PENDING')
                ->update(['payment_status' => 'EXPIRED']);

            $booking->update([
                'booking_status' => $newBookingStatus,
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
                'lock_expires_at' => null,
            ]);

            ActivityLog::logPaymentSuccess(
                $booking,
                (float) $grossInt,
                'Transfer Manual Bank BPD DIY (Pengirim: '.($payment->sender_name ?? ($existingPayload['sender_name'] ?? '-')).' - '.($payment->sender_bank ?? ($existingPayload['sender_bank'] ?? '-')).')'
            );
            // Otomatis alokasikan Driver dan Armada Jeep saat verifikasi transfer bank disetujui
            BookingAssignmentService::autoAssign($booking);
            BookingEmailService::sendTicket($booking->fresh());

            return redirect()->back()->with('success', 'Pembayaran transfer Bank BPD DIY sebesar Rp '.number_format($grossInt, 0, ',', '.')." untuk booking {$booking->booking_code} berhasil disetujui ({$newBookingStatus})!");
        });
    }

    /**
     * Mengonfirmasi penerimaan pembayaran uang tunai (Cash) di kasir loket basecamp
     */
    public function confirmCashPayment(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        return DB::transaction(function () use ($id, $user) {
            /** @var Booking $booking */
            $booking = Booking::where('id', $id)->lockForUpdate()->firstOrFail();

            if (in_array($booking->booking_status, ['FULL_PAID', 'DP_PAID'])) {
                return redirect()->back()->with('error', "Pesanan {$booking->booking_code} sudah berstatus terbayar sah sebelumnya.");
            }

            if ($booking->booking_status === 'CANCELLED') {
                return redirect()->back()->with('error', "Pesanan {$booking->booking_code} telah dibatalkan dan tidak dapat dikonfirmasi.");
            }

            if ($booking->booking_status === 'PENDING' && $booking->lock_expires_at && $booking->lock_expires_at->isPast()) {
                $booking->update(['booking_status' => 'CANCELLED']);
                $booking->payments()->where('payment_status', 'PENDING')->update(['payment_status' => 'EXPIRED']);

                return redirect()->back()->with('error', "Batas waktu pembayaran tunai untuk pesanan {$booking->booking_code} telah berakhir (kedaluwarsa).");
            }

            // Temukan transaksi pembayaran pending terkait CASH
            $payment = Payment::where('booking_id', $booking->id)
                ->where('payment_type', 'CASH')
                ->where('payment_status', 'PENDING')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $totalAmountInt = (int) round($booking->total_amount);
            $payableAmount = (int) round($booking->paid_amount);
            $grossInt = $payment ? (int) round($payment->gross_amount) : $payableAmount;

            // Tentukan status akhir: FULL_PAID atau DP_PAID
            if (($payment && $payment->payment_stage === 'FULL_PAYMENT') || $booking->payment_mode === 'FULL' || $grossInt >= $totalAmountInt) {
                $newBookingStatus = 'FULL_PAID';
                $newPaidAmount = $totalAmountInt;
                $newRemainingAmount = 0.00;
                $stage = 'FULL_PAYMENT';
            } else {
                $newBookingStatus = 'DP_PAID';
                $newPaidAmount = $grossInt;
                $newRemainingAmount = max(0.00, $totalAmountInt - $grossInt);
                $stage = 'DOWN_PAYMENT';
            }

            $adminConfirmationMeta = [
                'confirmed_by_admin_id' => $user->id,
                'confirmed_by_admin_name' => $user->name,
                'confirmed_at' => now()->toDateTimeString(),
                'location' => 'Loket Kasir Basecamp Jeep Wukirsari',
            ];

            if ($payment) {
                $payment->update([
                    'payment_status' => 'SETTLED',
                    'paid_at' => now(),
                    'payload_response' => $adminConfirmationMeta,
                ]);
            } else {
                $payment = Payment::create([
                    'booking_id' => $booking->id,
                    'order_id' => 'CASH-'.$booking->booking_code.'-'.strtoupper(Str::random(6)),
                    'transaction_ref' => 'LOKET-'.strtoupper(Str::random(8)),
                    'payment_stage' => $stage,
                    'payment_type' => 'CASH',
                    'payment_method' => 'cash_counter',
                    'gross_amount' => $grossInt,
                    'payment_status' => 'SETTLED',
                    'paid_at' => now(),
                    'payload_response' => $adminConfirmationMeta,
                ]);
            }

            // Batalkan pembayaran pending metode lain jika ada
            Payment::where('booking_id', $booking->id)
                ->where('id', '!=', $payment->id)
                ->where('payment_status', 'PENDING')
                ->update(['payment_status' => 'EXPIRED']);

            // Perbarui status booking
            $booking->update([
                'booking_status' => $newBookingStatus,
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
                'lock_expires_at' => null,
            ]);

            // Otomatis alokasikan Driver dan Armada Jeep saat pembayaran tunai dikonfirmasi
            BookingAssignmentService::autoAssign($booking);
            BookingEmailService::sendTicket($booking->fresh());

            ActivityLog::logPaymentSuccess(
                $booking,
                (float) $grossInt,
                'Pembayaran Tunai Loket Basecamp'
            );

            return redirect()->back()->with('success', 'Pembayaran tunai sebesar Rp '.number_format($grossInt, 0, ',', '.')." untuk booking {$booking->booking_code} berhasil dikonfirmasi ({$newBookingStatus}) oleh {$user->name}. E-Tiket resmi telah aktif!");
        });
    }

    /**
     * Menolak bukti transfer manual Bank BPD DIY
     */
    public function rejectPayment(Request $request, int $id)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ], [
            'rejection_reason.required' => 'Alasan penolakan bukti transfer wajib diisi.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        return DB::transaction(function () use ($id, $validated, $user) {
            /** @var Booking $booking */
            $booking = Booking::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($booking->booking_status !== 'WAITING_CONFIRMATION') {
                return redirect()->back()->with('error', "Pesanan {$booking->booking_code} sudah diproses atau statusnya telah berubah.");
            }

            $payment = Payment::where('booking_id', $booking->id)
                ->where('payment_type', 'MANUAL_BPD_DIY')
                ->where('payment_status', 'PENDING')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($payment) {
                $existingPayload = is_array($payment->payload_response) ? $payment->payload_response : [];
                $payment->update([
                    'payment_status' => 'FAILED',
                    'rejection_reason' => $validated['rejection_reason'],
                    'payload_response' => array_merge($existingPayload, [
                        'rejected_by_admin_id' => $user->id,
                        'rejected_by_admin_name' => $user->name,
                        'rejected_at' => now()->toDateTimeString(),
                        'rejection_reason' => $validated['rejection_reason'],
                    ]),
                ]);
            }

            // Hitung toleransi waktu perbaikan (maksimal 2 jam atau sampai sesi dimulai)
            $slotStartTime = $booking->slot ? $booking->slot->start_time : '08:00:00';
            $tripDateStr = $booking->trip_date instanceof \DateTimeInterface
                ? $booking->trip_date->format('Y-m-d')
                : \Illuminate\Support\Carbon::parse($booking->trip_date)->format('Y-m-d');
            $sessionDateTime = \Illuminate\Support\Carbon::parse($tripDateStr.' '.$slotStartTime);
            $reuploadExpiry = now()->addHours(2);
            if ($reuploadExpiry->greaterThan($sessionDateTime)) {
                $reuploadExpiry = $sessionDateTime;
            }

            // Kembalikan status booking menjadi PENDING agar customer dapat mengunggah bukti perbaikan
            $booking->update([
                'booking_status' => 'PENDING',
                'lock_expires_at' => $reuploadExpiry,
            ]);

            ActivityLog::logAdmin(
                'Penolakan Bukti Transfer',
                "Menolak bukti transfer booking #{$booking->booking_code} ({$booking->customer_name}). Alasan: {$validated['rejection_reason']}.",
                'payment',
                route('admin.bookings', ['search' => $booking->booking_code]),
                ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code, 'reason' => $validated['rejection_reason']],
                false
            );

            return redirect()->back()->with('info', "Bukti transfer booking {$booking->booking_code} ditolak. Wisatawan dapat mengunggah ulang struk yang sah.");
        });
    }

    /**
     * Menyajikan berkas bukti transfer privat khusus untuk Admin Paguyuban
     */
    public function viewProof(int $id, int $paymentId)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Akses ditolak. Berkas bukti pembayaran hanya dapat diakses oleh Admin Paguyuban.');
        }

        $payment = Payment::where('id', $paymentId)->where('booking_id', $id)->firstOrFail();

        $proofPath = trim((string) ($payment->proof_image ?? ''));
        if ($proofPath === '' || str_contains($proofPath, '..')) {
            abort(404, 'Berkas fisik bukti transfer tidak ditemukan di penyimpanan server.');
        }

        $privateBase = realpath(Storage::disk('local')->path(''));
        $privateFile = realpath(Storage::disk('local')->path($proofPath));
        if ($privateBase && $privateFile && str_starts_with($privateFile, $privateBase.DIRECTORY_SEPARATOR) && is_file($privateFile)) {
            return response()->file($privateFile);
        }

        // Kompatibilitas file lama di public/uploads/proofs/ tanpa menghapus atau memindahkan data lama
        if (str_starts_with($proofPath, 'uploads/proofs/')) {
            $legacyBase = realpath(public_path('uploads/proofs'));
            $legacyFile = realpath(public_path($proofPath));
            if ($legacyBase && $legacyFile && str_starts_with($legacyFile, $legacyBase.DIRECTORY_SEPARATOR) && is_file($legacyFile)) {
                return response()->file($legacyFile);
            }
        }

        abort(404, 'Berkas fisik bukti transfer tidak ditemukan di penyimpanan server.');
    }

    /**
     * QR Scanner E-Tiket untuk Pelunasan & Check-in Loket
     */
    public function qrScanner(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin untuk membuka QR Scanner.');
        }

        $recentSettlements = Payment::with(['booking.package', 'booking.slot'])
            ->where('payment_stage', 'SETTLEMENT')
            ->orderBy('created_at', 'desc')
            ->take(15)
            ->get();

        $unreadCount = ActivityLog::unread()->count();

        return view('admin.scanner', compact('recentSettlements', 'unreadCount'));
    }

    /**
     * Lookup booking data dari scan QR Code atau manual input
     */
    public function scanQrLookup(Request $request)
    {
        $rawInput = $request->input('token') ?? $request->input('code');

        if ($rawInput === null || (is_string($rawInput) && trim($rawInput) === '')) {
            return response()->json([
                'status' => 'error',
                'code' => 'EMPTY_INPUT',
                'message' => 'Silakan pindai QR code atau masukkan kode tiket/booking terlebih dahulu.',
            ], 400);
        }

        if (! is_string($rawInput) || mb_strlen(trim($rawInput)) > 500) {
            return response()->json([
                'status' => 'error',
                'code' => 'INVALID_INPUT',
                'message' => 'Format atau panjang token QR / kode booking tidak valid.',
            ], 422);
        }

        $rawQuery = trim($rawInput);

        // Ekstraksi jika admin memindai full URL e-tiket
        $token = $rawQuery;
        if (filter_var($rawQuery, FILTER_VALIDATE_URL)) {
            $parsedUrl = parse_url($rawQuery);
            $extracted = '';
            if (! empty($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                foreach (['token', 'code', 'booking_code'] as $key) {
                    if (! empty($queryParams[$key]) && is_string($queryParams[$key])) {
                        $extracted = trim($queryParams[$key]);
                        break;
                    }
                }
            }
            // Fallback ke segmen terakhir path URL (mis. /tiket/WKR-XXXXXX) bila query tidak berisi token/code
            if ($extracted === '' && ! empty($parsedUrl['path'])) {
                $segments = explode('/', trim($parsedUrl['path'], '/'));
                $extracted = trim((string) end($segments));
            }
            $token = $extracted;
        }

        if ($token === '' || mb_strlen($token) > 100 || ! preg_match('/^[A-Za-z0-9\-_]+$/', $token)) {
            return response()->json([
                'status' => 'error',
                'code' => 'INVALID_INPUT',
                'message' => 'Token QR atau kode booking tidak valid.',
            ], 422);
        }

        // Cari booking berdasarkan qr_token atau booking_code
        $booking = Booking::with(['package', 'slot', 'payments' => function ($q) {
            $q->where('payment_status', 'SETTLED')->orderBy('created_at', 'asc');
        }])
            ->where('qr_token', $token)
            ->orWhere('booking_code', strtoupper($token))
            ->first();

        if (! $booking) {
            return response()->json([
                'status' => 'error',
                'code' => 'NOT_FOUND',
                'message' => 'E-Tiket tidak ditemukan dalam sistem. Pastikan QR Code valid atau input kode booking dengan benar.',
            ], 404);
        }

        $packageName = $booking->package?->name ?? 'Paket Trip Jeep Wukirsari';
        $tripDateFormatted = $booking->trip_date ? Carbon::parse($booking->trip_date)->translatedFormat('d F Y') : '-';
        $timeSlot = $booking->slot?->slot_label ?? '-';

        $totalAmount = (float) $booking->total_amount;
        $paidAmount = (float) $booking->paid_amount;
        $remainingAmount = (float) $booking->remaining_amount;

        $bookingData = [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'qr_token' => $booking->qr_token,
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'customer_email' => $booking->customer_email,
            'package_name' => $packageName,
            'trip_date' => $tripDateFormatted,
            'time_slot' => $timeSlot,
            'jeep_quantity' => $booking->jeep_quantity ?? 1,
            'passenger_count' => $booking->passenger_count ?? 4,
            'arrival_type' => $booking->arrival_type,
            'pickup_address' => $booking->pickup_address ?? '-',
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'formatted_total' => 'Rp '.number_format($totalAmount, 0, ',', '.'),
            'formatted_paid' => 'Rp '.number_format($paidAmount, 0, ',', '.'),
            'formatted_remaining' => 'Rp '.number_format($remainingAmount, 0, ',', '.'),
            'booking_status' => $booking->booking_status,
            'payment_mode' => $booking->payment_mode,
            'ticket_url' => route('ticket.check', ['code' => $booking->qr_token ?? $booking->booking_code]),
        ];

        // Validasi Status Booking
        if ($booking->booking_status === 'CANCELLED') {
            return response()->json([
                'status' => 'error',
                'code' => 'CANCELLED',
                'message' => "Pemesanan #{$booking->booking_code} telah DIBATALKAN. Tidak dapat diproses pelunasan.",
                'booking' => $bookingData,
            ], 200);
        }

        if ($booking->booking_status === 'PENDING') {
            $pendingCash = $booking->payments()
                ->where('payment_type', 'CASH')
                ->where('payment_status', 'PENDING')
                ->latest('id')
                ->first();

            return response()->json([
                'status' => 'warning',
                'code' => 'PENDING',
                'has_pending_cash' => (bool) $pendingCash,
                'pending_cash_amount' => $pendingCash ? ('Rp '.number_format((float) $pendingCash->gross_amount, 0, ',', '.')) : null,
                'admin_scan_url' => route('admin.scan', $booking->booking_code),
                'message' => $pendingCash
                    ? "Booking #{$booking->booking_code} menunggu pembayaran tunai di loket sebesar Rp ".number_format((float) $pendingCash->gross_amount, 0, ',', '.').'.'
                    : "Booking #{$booking->booking_code} belum membayar DP/Uang Muka (Status: PENDING). Pelanggan harus menyelesaikan pembayaran DP terlebih dahulu.",
                'booking' => $bookingData,
            ], 200);
        }

        if ($booking->booking_status === 'WAITING_CONFIRMATION') {
            return response()->json([
                'status' => 'warning',
                'code' => 'WAITING_CONFIRMATION',
                'message' => "Booking #{$booking->booking_code} sedang menunggu konfirmasi pembayaran DP oleh admin.",
                'booking' => $bookingData,
            ], 200);
        }

        if ($booking->booking_status === 'FULL_PAID' || $remainingAmount <= 0) {
            $settlePayment = $booking->payments->where('payment_stage', 'SETTLEMENT')->first();
            $settleInfo = null;
            if ($settlePayment) {
                $settleInfo = [
                    'amount' => 'Rp '.number_format((float) $settlePayment->gross_amount, 0, ',', '.'),
                    'method' => $settlePayment->payment_method ?? $settlePayment->payment_type,
                    'admin_name' => $settlePayment->payload_response['settled_by_admin_name'] ?? null,
                    'paid_at' => $settlePayment->paid_at ? Carbon::parse($settlePayment->paid_at)->format('d/m/Y H:i') : ($settlePayment->created_at ? Carbon::parse($settlePayment->created_at)->format('d/m/Y H:i') : '-'),
                ];
            }

            return response()->json([
                'status' => 'info',
                'code' => 'FULL_PAID',
                'message' => 'E-Tiket Valid & Booking sudah LUNAS! Tidak ada sisa tagihan yang perlu dilunasi.',
                'booking' => $bookingData,
                'settlement_info' => $settleInfo,
            ], 200);
        }

        // Kondisi DP_PAID (Siap Dilunasi di Loket)
        return response()->json([
            'status' => 'success',
            'code' => 'DP_PAID',
            'message' => 'E-Tiket Valid! Booking berstatus DP. Sisa tagihan Rp '.number_format($remainingAmount, 0, ',', '.').' siap dilunasi di loket.',
            'booking' => $bookingData,
        ], 200);
    }

    /**
     * Konfirmasi pelunasan booking dari scan QR code
     */
    public function scanQrSettle(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|integer',
            'payment_method' => 'required|in:CASH,TRANSFER',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                // Lock row to prevent race condition / double settlement
                $booking = Booking::with('package')->where('id', $request->booking_id)->lockForUpdate()->first();

                if (! $booking) {
                    return response()->json([
                        'status' => 'error',
                        'code' => 'NOT_FOUND',
                        'message' => 'Data booking tidak ditemukan di sistem.',
                    ], 404);
                }

                if ($booking->booking_status === 'FULL_PAID') {
                    return response()->json([
                        'status' => 'error',
                        'code' => 'ALREADY_SETTLED',
                        'message' => "Booking #{$booking->booking_code} sudah dilunasi oleh admin lain. Silakan muat ulang status tiket.",
                    ], 409);
                }

                if ($booking->booking_status !== 'DP_PAID') {
                    return response()->json([
                        'status' => 'error',
                        'code' => 'INVALID_STATUS',
                        'message' => "Booking #{$booking->booking_code} tidak dapat dilunasi karena statusnya baru berubah ({$booking->booking_status}). Silakan muat ulang status tiket.",
                    ], 409);
                }

                // Ambil nilai sisa tagihan asli dari database - JANGAN percaya dari client
                $remaining = (float) $booking->remaining_amount;
                if ($remaining <= 0) {
                    return response()->json([
                        'status' => 'error',
                        'code' => 'NO_REMAINING',
                        'message' => 'Sisa tagihan untuk booking ini sudah Rp 0.',
                    ], 422);
                }

                $adminUser = Auth::user();
                $adminName = $adminUser ? $adminUser->name : 'Admin Loket';
                $methodCode = $request->input('payment_method') === 'TRANSFER' ? 'TRANSFER_BASECAMP' : 'CASH_BASECAMP';
                $methodLabel = $request->input('payment_method') === 'TRANSFER' ? 'Transfer Bank Langsung' : 'Tunai di Loket';

                $this->recordRemainingSettlement(
                    $booking,
                    $methodCode,
                    $methodLabel,
                    'SETTLE',
                    'LOKET-'.strtoupper(Str::random(6)),
                    "Pelunasan QR ({$methodLabel})",
                    $request->input('notes'),
                    'scan_qr_settle'
                );

                return response()->json([
                    'status' => 'success',
                    'message' => 'Pelunasan sebesar Rp '.number_format($remaining, 0, ',', '.').' berhasil dikonfirmasi dan dicatat!',
                    'data' => [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $booking->customer_name,
                        'package_name' => $booking->package?->name ?? 'Paket Trip Jeep Wukirsari',
                        'remaining_paid' => $remaining,
                        'formatted_remaining_paid' => 'Rp '.number_format($remaining, 0, ',', '.'),
                        'payment_method' => $methodLabel,
                        'admin_name' => $adminName,
                        'paid_at' => now()->translatedFormat('d F Y, H:i:s'),
                        'ticket_url' => route('ticket.check', ['code' => $booking->qr_token ?? $booking->booking_code]),
                    ],
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('scanQrSettle gagal: '.$e->getMessage(), [
                'booking_id' => $request->input('booking_id'),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan sistem saat memproses pelunasan. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Halaman verifikasi & pelunasan tiket via QR Code (GET /admin/scan/{code})
     */
    public function scanTicket(string $code)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        $cleanCode = strtoupper(trim($code));
        $booking = Booking::with(['package', 'slot', 'assignments.jeep', 'assignments.driver', 'payments'])
            ->where('booking_code', $cleanCode)
            ->orWhere('qr_token', trim($code))
            ->first();

        $pendingCash = $booking
            ? $booking->payments->where('payment_type', 'CASH')->where('payment_status', 'PENDING')->sortByDesc('id')->first()
            : null;

        return view('admin.ticket_scan', [
            'booking' => $booking,
            'code' => $cleanCode,
            'pendingCash' => $pendingCash,
        ]);
    }

    /**
     * Proses pelunasan sisa tagihan DP dari halaman /admin/scan/{code}
     */
    public function settleTicket(Request $request, string $code)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            return redirect()->route('login')->with('info', 'Silakan masuk dengan akun Admin Paguyuban.');
        }

        $cleanCode = strtoupper(trim($code));
        $rawToken = trim($code);

        return DB::transaction(function () use ($cleanCode, $rawToken) {
            $booking = Booking::where('booking_code', $cleanCode)
                ->orWhere('qr_token', $rawToken)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->booking_status !== 'DP_PAID' || (float) $booking->remaining_amount <= 0) {
                return redirect()->route('admin.scan', $booking->booking_code)
                    ->with('info', "Booking #{$booking->booking_code} tidak memiliki sisa tagihan DP untuk dilunasi.");
            }

            $this->recordRemainingSettlement(
                $booking,
                'CASH_BASECAMP',
                'Tunai di Loket',
                'CASH',
                'CASH-BASECAMP',
                'Pelunasan Loket Kasir Basecamp (QR Scan)',
                null,
                'settle_ticket'
            );

            return redirect()->route('admin.scan', $booking->booking_code)
                ->with('success', "Pelunasan untuk booking #{$booking->booking_code} berhasil dikonfirmasi!");
        });
    }
}
