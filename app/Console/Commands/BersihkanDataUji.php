<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BersihkanDataUji extends Command
{
    protected $signature = 'data:bersihkan-uji {--hapus : Hapus data uji secara nyata (bawaan: dry-run)}';

    protected $description = 'Menampilkan (dry-run) atau menghapus data uji booking & pengguna terkait secara aman di environment local/testing.';

    private const TEST_NAME_REGEX = '/^(?:Wisatawan(?:\s+(?:E2E|rbac|guest|dp|ops|review|Uji)|\s+\d+)*(?:\s+Updated)?|Sunrise(?:\s+Valid)?\s+Tester|Reguler\s+Tester|Online\s+Lock\s+Tester|Tester\s+\d+|Test\s+(?:Ekstrem|Anak\s+Berlebih|Jeep\s+Ekstrem|Invalid\s+WA|Valid\s+WA)|Peserta\s+(?:Kuota\s+Terakhir|Reschedule|Lunas\s+Lock\s+Masa\s+Lalu|Sesi\s+Pagi|Sesi\s+Siang)\b.*)$/i';

    private const TEST_EMAIL_REGEX = '/@example\.(com|test)$/i';

    public function handle(): int
    {
        if (!app()->isLocal() && !app()->environment('testing')) {
            $this->error('Perintah ini hanya boleh dijalankan di environment local atau testing (saat ini: ' . app()->environment() . ').');
            return self::FAILURE;
        }

        $adminEmails = User::where('role', 'admin')
            ->pluck('email')
            ->map(fn ($e) => strtolower((string) $e))
            ->all();

        $excludedEmails = array_unique(array_merge(['user@gmail.com'], $adminEmails));

        $candidateBookings = Booking::where('booking_code', 'not like', 'WKR-DM%')
            ->orderBy('id')
            ->get()
            ->filter(function (Booking $b) use ($excludedEmails) {
                $email = strtolower((string) ($b->customer_email ?? ''));
                if ($email !== '' && in_array($email, $excludedEmails, true)) {
                    return false;
                }

                $nameMatch = (bool) preg_match(self::TEST_NAME_REGEX, trim((string) $b->customer_name));
                $emailMatch = $email !== '' && (bool) preg_match(self::TEST_EMAIL_REGEX, $email);

                return $nameMatch || $emailMatch;
            })
            ->values();

        $candidateUsers = User::where('role', '!=', 'admin')
            ->orderBy('id')
            ->get()
            ->filter(function (User $u) {
                $email = strtolower((string) $u->email);
                if ($email === 'user@gmail.com') {
                    return false;
                }

                $nameMatch = (bool) preg_match(self::TEST_NAME_REGEX, trim((string) $u->name));
                $emailMatch = (bool) preg_match(self::TEST_EMAIL_REGEX, $email);

                return $nameMatch || $emailMatch;
            })
            ->values();

        $bookingIds = $candidateBookings->pluck('id')->all();
        $bookingCodes = $candidateBookings->pluck('booking_code')->all();
        $userIds = $candidateUsers->pluck('id')->all();

        $paymentsCount = empty($bookingIds) ? 0 : DB::table('payments')->whereIn('booking_id', $bookingIds)->count();
        $assignmentsCount = empty($bookingIds) ? 0 : DB::table('booking_assignments')->whereIn('booking_id', $bookingIds)->count();
        $reviewsCount = empty($userIds) ? 0 : DB::table('reviews')->whereIn('user_id', $userIds)->count();

        $activityLogQuery = ActivityLog::query()->where(function ($q) use ($userIds, $bookingCodes) {
            $hasCondition = false;
            if (!empty($userIds)) {
                $q->whereIn('user_id', $userIds);
                $hasCondition = true;
            }
            foreach ($bookingCodes as $code) {
                if ($hasCondition) {
                    $q->orWhere('message', 'like', '%' . $code . '%')
                        ->orWhere('link', 'like', '%' . $code . '%');
                } else {
                    $q->where('message', 'like', '%' . $code . '%')
                        ->orWhere('link', 'like', '%' . $code . '%');
                    $hasCondition = true;
                }
            }
            if (!$hasCondition) {
                $q->whereRaw('1 = 0');
            }
        });
        $activityLogsCount = $activityLogQuery->count();

        $isDelete = (bool) $this->option('hapus');
        $this->info($isDelete ? 'Mode: HAPUS NYATA (--hapus)' : 'Mode: DRY-RUN (tidak ada data yang dihapus)');

        $this->table(
            ['Tabel', 'Jumlah Baris'],
            [
                ['bookings', count($bookingIds)],
                ['payments', $paymentsCount],
                ['booking_assignments', $assignmentsCount],
                ['reviews', $reviewsCount],
                ['activity_logs', $activityLogsCount],
                ['users', count($userIds)],
            ]
        );

        $samples = $candidateBookings->take(10)->map(function (Booking $b) {
            return [
                $b->booking_code,
                $b->customer_name,
                $this->maskPhone((string) $b->customer_phone),
                optional($b->created_at)->format('Y-m-d H:i:s') ?? '-',
            ];
        })->all();

        if (!empty($samples)) {
            $this->info('Contoh kandidat booking (maks. 10 baris):');
            $this->table(['Kode Booking', 'Nama', 'Telepon', 'Tanggal Buat'], $samples);
        } else {
            $this->info('Tidak ada kandidat booking uji.');
        }

        if (!$isDelete) {
            $this->comment('Jalankan kembali dengan opsi --hapus untuk menghapus data kandidat di atas.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($bookingIds, $userIds, $activityLogQuery) {
            if (!empty($bookingIds)) {
                DB::table('payments')->whereIn('booking_id', $bookingIds)->delete();
                DB::table('booking_assignments')->whereIn('booking_id', $bookingIds)->delete();
            }
            if (!empty($userIds)) {
                DB::table('reviews')->whereIn('user_id', $userIds)->delete();
            }
            $activityLogQuery->delete();
            if (!empty($bookingIds)) {
                DB::table('bookings')->whereIn('id', $bookingIds)->delete();
            }
            if (!empty($userIds)) {
                DB::table('users')->whereIn('id', $userIds)->delete();
            }
        });

        $this->info('Pembersihan data uji selesai dalam satu transaksi database.');
        return self::SUCCESS;
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }
        if ($len <= 6) {
            return substr($phone, 0, 2) . str_repeat('*', $len - 4) . substr($phone, -2);
        }
        return substr($phone, 0, 4) . str_repeat('*', $len - 6) . substr($phone, -2);
    }
}
