<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\SecurityMaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminSecurityController extends Controller
{
    public function __construct(
        private readonly SecurityMaintenanceService $securityService
    ) {}

    /**
     * Halaman utama Backup Database.
     */
    public function index(Request $request): View
    {
        $unreadNotificationsCount = ActivityLog::unread()->count();
        $dbSummary = $this->securityService->getDatabaseSummary();
        $allBackups = $this->securityService->listBackups();
        $backupCount = count($allBackups);
        $latestBackup = $allBackups[0] ?? null;
        $totalSizeBytes = array_sum(array_map(static fn (array $b): int => (int) ($b['size_bytes'] ?? 0), $allBackups));
        $totalSizeHuman = match (true) {
            $totalSizeBytes >= 1048576 => number_format($totalSizeBytes / 1048576, 2, ',', '.').' MB',
            $totalSizeBytes >= 1024 => number_format($totalSizeBytes / 1024, 1, ',', '.').' KB',
            default => $totalSizeBytes.' B',
        };

        $perPage = 20;
        $currentPage = max(1, (int) $request->query('page', 1));
        $offset = ($currentPage - 1) * $perPage;
        $backups = (new LengthAwarePaginator(
            array_slice($allBackups, $offset, $perPage),
            $backupCount,
            $perPage,
            $currentPage,
            ['path' => route('admin.security')]
        ))->withQueryString();

        $maxUploadSizeBytes = $this->securityService->getMaxUploadSizeBytes();
        $maxUploadSizeHuman = $dbSummary['max_upload_size_human'] ?? '2.00 MB';

        return view('admin.security', compact(
            'unreadNotificationsCount',
            'dbSummary',
            'backups',
            'backupCount',
            'latestBackup',
            'totalSizeHuman',
            'maxUploadSizeBytes',
            'maxUploadSizeHuman'
        ));
    }

    /**
     * Menjalankan backup database MySQL/MariaDB dengan mysqldump (tindakan eksplisit Admin).
     */
    public function createBackup(): RedirectResponse
    {
        try {
            $result = $this->securityService->createDatabaseBackup();

            ActivityLog::logAdmin(
                'Backup Database Berhasil',
                "Membuat backup database ({$result['filename']}, ukuran {$result['size_human']}) ke penyimpanan privat.",
                'admin',
                route('admin.security'),
                ['filename' => $result['filename'], 'size_bytes' => $result['size_bytes']],
                false
            );

            return redirect()->route('admin.security')
                ->with('success', "Backup database berhasil dibuat: {$result['filename']} ({$result['size_human']}).");
        } catch (\Throwable $e) {
            Log::error('Backup database gagal dibuat.', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', $this->securityService->resolveFriendlyBackupError($e));
        }
    }

    /**
     * Mengunduh file backup SQL tervalidasi dari storage/app/private/backups/.
     */
    public function downloadBackup(string $filename): BinaryFileResponse|RedirectResponse
    {
        try {
            $path = $this->securityService->resolveBackupPath($filename);
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::warning('Gagal mengakses file backup untuk diunduh.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', 'File backup tidak ditemukan.');
        }

        ActivityLog::logAdmin(
            'Unduh File Backup Database',
            "Mengunduh salinan backup database ({$filename}).",
            'admin',
            route('admin.security'),
            ['filename' => $filename],
            false
        );

        $response = response()->download($path, basename($path), [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Pragma' => 'no-cache',
        ], 'attachment');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');

        return $response;
    }

    /**
     * Menghapus file backup SQL tertentu atas tindakan eksplisit Admin.
     */
    public function deleteBackup(Request $request, string $filename): RedirectResponse
    {
        try {
            $this->securityService->resolveBackupPath($filename);
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::warning('File backup untuk dihapus tidak ditemukan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', 'File backup tidak ditemukan.');
        }

        /** @var User|null $admin */
        $admin = Auth::user();
        $password = (string) $request->input('password', '');
        if ($password === '' || ! $admin || ! Hash::check($password, (string) $admin->password)) {
            return redirect()->route('admin.security')
                ->with('error', 'Kata sandi admin tidak valid. Penghapusan file backup dibatalkan.');
        }

        try {
            $this->securityService->deleteBackup($filename);

            ActivityLog::logAdmin(
                'Hapus File Backup Database',
                "Menghapus arsip backup database ({$filename}) dari penyimpanan privat.",
                'admin',
                route('admin.security'),
                ['filename' => $filename],
                false
            );

            return redirect()->route('admin.security')
                ->with('success', "File backup {$filename} berhasil dihapus.");
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus file backup database.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', 'File backup gagal dihapus. Silakan coba lagi.');
        }
    }

    /**
     * Memvalidasi dan menyimpan file backup .sql yang diunggah admin (tanpa menjalankan restore).
     */
    public function uploadBackup(Request $request): RedirectResponse
    {
        /** @var User|null $admin */
        $admin = Auth::user();
        $password = (string) $request->input('password', '');

        if ($password === '' || ! $admin || ! Hash::check($password, (string) $admin->password)) {
            return redirect()->route('admin.security')
                ->with('error', 'Kata sandi admin tidak valid. Unggahan file backup dibatalkan.');
        }

        $file = $request->file('backup_file');
        if (! $file) {
            return redirect()->route('admin.security')
                ->with('error', "File backup (.sql) tidak ditemukan atau melebihi batas ukuran maksimum ({$this->securityService->getMaxUploadSizeHuman()}).");
        }

        try {
            $result = $this->securityService->storeUploadedBackup($file);

            ActivityLog::logAdmin(
                'Unggah File Backup Database',
                "Mengunggah arsip backup database ({$result['filename']}, ukuran {$result['size_human']}) ke penyimpanan privat.",
                'admin',
                route('admin.security'),
                ['filename' => $result['filename'], 'size_bytes' => $result['size_bytes']],
                false
            );

            return redirect()->route('admin.security')
                ->with('success', "File backup berhasil diunggah dan tersimpan sebagai {$result['filename']} ({$result['size_human']}).");
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.security')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Unggah file backup gagal diproses.', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', 'File backup gagal diunggah. Silakan periksa format file dan coba lagi.');
        }
    }

    /**
     * Memulihkan database dari file backup SQL di penyimpanan privat setelah membuat pre-restore backup.
     */
    public function restoreBackup(Request $request, string $filename): RedirectResponse
    {
        try {
            $this->securityService->resolveBackupPath($filename);
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::warning('File backup untuk restore tidak ditemukan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', 'File backup tidak ditemukan.');
        }

        if (trim((string) $request->input('confirmation', '')) !== 'RESTORE') {
            return redirect()->route('admin.security')
                ->with('error', 'Konfirmasi restore tidak valid. Ketik kata RESTORE untuk melanjutkan.');
        }

        /** @var User|null $adminBeforeRestore */
        $adminBeforeRestore = Auth::user();
        $password = (string) $request->input('password', '');
        if ($password === '' || ! $adminBeforeRestore || ! Hash::check($password, (string) $adminBeforeRestore->password)) {
            return redirect()->route('admin.security')
                ->with('error', 'Kata sandi admin tidak valid. Restore database dibatalkan.');
        }
        $adminName = $adminBeforeRestore?->name ?? 'Admin Loket';
        $adminId = $adminBeforeRestore?->id;

        try {
            $result = $this->securityService->restoreDatabaseBackup($filename);
            $safetyFilename = $result['safety_backup']['filename'] ?? '-';

            // Catat log aktivitas SETELAH restore selesai agar tidak tertimpa isi backup.
            // Bungkus terpisah agar error log/skema lama setelah DB tertimpa tidak dilaporkan sebagai gagal restore.
            try {
                DB::reconnect();
                $logPayload = [
                    'user_id' => ($adminId && User::whereKey($adminId)->exists()) ? $adminId : null,
                    'type' => 'ADMIN_ACTION',
                    'title' => ActivityLog::cleanTitle('Restore Database Berhasil'),
                    'message' => "{$adminName}: Memulihkan database dari file backup ({$filename}) dengan backup pengaman ({$safetyFilename}).",
                    'icon_type' => 'admin',
                    'link' => route('admin.security'),
                    'is_read' => false,
                    'metadata' => [
                        'filename' => $filename,
                        'safety_backup' => $safetyFilename,
                        'admin_id' => $adminId,
                        'admin_name' => $adminName,
                    ],
                ];

                $logged = ActivityLog::create($logPayload);
                if (! ActivityLog::whereKey($logged->id)->exists()) {
                    ActivityLog::create($logPayload);
                }
            } catch (\Throwable $logEx) {
                Log::warning('Restore database berhasil, tetapi gagal mencatat riwayat ActivityLog.', [
                    'filename' => $filename,
                    'error' => $logEx->getMessage(),
                ]);
            }

            try {
                Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            } catch (\Throwable $logoutEx) {
                Log::warning('Restore database berhasil, tetapi pembersihan sesi memunculkan peringatan.', [
                    'error' => $logoutEx->getMessage(),
                ]);
            }

            return redirect()->route('login')
                ->with('success', 'Restore berhasil. Silakan masuk kembali.');
        } catch (\Throwable $e) {
            Log::error('Restore database gagal dijalankan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.security')
                ->with('error', 'Restore database belum berhasil dijalankan. Backup pengaman otomatis tersimpan sebelum proses dijalankan. Silakan coba lagi.');
        }
    }
}
