<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\SecurityMaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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
     * Memastikan hanya Admin berwenang yang dapat mengakses fitur Manajemen Keamanan.
     */
    private function authorizeAdmin(): ?RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || ! $user->isAdmin()) {
            return redirect()->route('login')
                ->with('info', 'Silakan masuk dengan akun Admin Paguyuban untuk membuka portal ini.');
        }

        return null;
    }

    /**
     * Halaman Utama Manajemen Keamanan.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        $unreadNotificationsCount = ActivityLog::unread()->count();
        $dbSummary = $this->securityService->getDatabaseSummary();
        $allBackups = $this->securityService->listBackups();
        $backupCount = count($allBackups);
        $latestBackup = $allBackups[0] ?? null;

        $perPage = 20;
        $currentPage = max(1, (int) $request->query('page', 1));
        $offset = ($currentPage - 1) * $perPage;
        $backups = (new LengthAwarePaginator(
            array_slice($allBackups, $offset, $perPage),
            $backupCount,
            $perPage,
            $currentPage,
            ['path' => route('admin.security')]
        ))->withQueryString()->fragment('backup');

        $auditReport = $this->securityService->getLatestAuditReport();
        $headersReport = Cache::remember(
            'security_headers_report',
            300,
            fn () => $this->securityService->inspectSecurityHeaders()
        );
        $maxUploadSizeHuman = $dbSummary['max_upload_size_human'] ?? '2.00 MB';

        return view('admin.security', compact(
            'unreadNotificationsCount',
            'dbSummary',
            'backups',
            'backupCount',
            'latestBackup',
            'auditReport',
            'headersReport',
            'maxUploadSizeHuman'
        ));
    }

    /**
     * Menjalankan backup database MySQL/MariaDB dengan mysqldump (tindakan eksplisit Admin).
     */
    public function createBackup(): RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $result = $this->securityService->createDatabaseBackup();

            ActivityLog::logAdmin(
                'Backup Database Berhasil',
                "Membuat backup database ({$result['filename']}, ukuran {$result['size_human']}) ke penyimpanan privat.",
                'admin',
                route('admin.security').'#backup',
                ['filename' => $result['filename'], 'size_bytes' => $result['size_bytes']],
                false
            );

            return redirect()->to(route('admin.security').'#backup')
                ->with('success', "Backup database berhasil dibuat: {$result['filename']} ({$result['size_human']}).");
        } catch (\Throwable $e) {
            Log::error('Backup database gagal dibuat.', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', $this->securityService->resolveFriendlyBackupError($e));
        }
    }

    /**
     * Mengunduh file backup SQL tervalidasi dari storage/app/private/backups/.
     */
    public function downloadBackup(string $filename): BinaryFileResponse|RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $path = $this->securityService->resolveBackupPath($filename);
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::warning('Gagal mengakses file backup untuk diunduh.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'File backup tidak ditemukan.');
        }

        ActivityLog::logAdmin(
            'Unduh File Backup Database',
            "Mengunduh salinan backup database ({$filename}).",
            'admin',
            route('admin.security').'#backup',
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
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $this->securityService->resolveBackupPath($filename);
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::warning('File backup untuk dihapus tidak ditemukan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'File backup tidak ditemukan.');
        }

        /** @var User|null $admin */
        $admin = Auth::user();
        $password = (string) $request->input('password', '');
        if ($password === '' || ! $admin || ! Hash::check($password, (string) $admin->password)) {
            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'Kata sandi admin tidak valid. Penghapusan file backup dibatalkan.');
        }

        try {
            $this->securityService->deleteBackup($filename);

            ActivityLog::logAdmin(
                'Hapus File Backup Database',
                "Menghapus arsip backup database ({$filename}) dari penyimpanan privat.",
                'admin',
                route('admin.security').'#backup',
                ['filename' => $filename],
                false
            );

            return redirect()->to(route('admin.security').'#backup')
                ->with('success', "File backup {$filename} berhasil dihapus.");
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus file backup database.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'File backup gagal dihapus. Silakan coba lagi.');
        }
    }

    /**
     * Memvalidasi dan menyimpan file backup .sql yang diunggah admin (tanpa menjalankan restore).
     */
    public function uploadBackup(Request $request): RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        /** @var User|null $admin */
        $admin = Auth::user();
        $password = (string) $request->input('password', '');

        if ($password === '' || ! $admin || ! Hash::check($password, (string) $admin->password)) {
            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'Kata sandi admin tidak valid. Unggahan file backup dibatalkan.');
        }

        $file = $request->file('backup_file');
        if (! $file) {
            return redirect()->to(route('admin.security').'#backup')
                ->with('error', "File backup (.sql) tidak ditemukan atau melebihi batas ukuran maksimum ({$this->securityService->getMaxUploadSizeHuman()}).");
        }

        try {
            $result = $this->securityService->storeUploadedBackup($file);

            ActivityLog::logAdmin(
                'Unggah File Backup Database',
                "Mengunggah arsip backup database ({$result['filename']}, ukuran {$result['size_human']}) ke penyimpanan privat.",
                'admin',
                route('admin.security').'#backup',
                ['filename' => $result['filename'], 'size_bytes' => $result['size_bytes']],
                false
            );

            return redirect()->to(route('admin.security').'#backup')
                ->with('success', "File backup berhasil diunggah dan tersimpan sebagai {$result['filename']} ({$result['size_human']}).");
        } catch (InvalidArgumentException $e) {
            return redirect()->to(route('admin.security').'#backup')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Unggah file backup gagal diproses.', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'File backup gagal diunggah. Silakan periksa format file dan coba lagi.');
        }
    }

    /**
     * Memulihkan database dari file backup SQL di penyimpanan privat setelah membuat pre-restore backup.
     */
    public function restoreBackup(Request $request, string $filename): RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $this->securityService->resolveBackupPath($filename);
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::warning('File backup untuk restore tidak ditemukan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'File backup tidak ditemukan.');
        }

        if (trim((string) $request->input('confirmation', '')) !== 'RESTORE') {
            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'Konfirmasi restore tidak valid. Ketik kata RESTORE untuk melanjutkan.');
        }

        /** @var User|null $adminBeforeRestore */
        $adminBeforeRestore = Auth::user();
        $password = (string) $request->input('password', '');
        if ($password === '' || ! $adminBeforeRestore || ! Hash::check($password, (string) $adminBeforeRestore->password)) {
            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'Kata sandi admin tidak valid. Restore database dibatalkan.');
        }
        $adminName = $adminBeforeRestore?->name ?? 'Admin Loket';
        $adminId = $adminBeforeRestore?->id;

        try {
            $result = $this->securityService->restoreDatabaseBackup($filename);
            $safetyFilename = $result['safety_backup']['filename'] ?? '-';

            // Catat log aktivitas SETELAH restore selesai agar tidak tertimpa isi backup
            $logPayload = [
                'user_id' => ($adminId && User::whereKey($adminId)->exists()) ? $adminId : null,
                'type' => 'ADMIN_ACTION',
                'title' => ActivityLog::cleanTitle('Restore Database Berhasil'),
                'message' => "{$adminName}: Memulihkan database dari file backup ({$filename}) dengan backup pengaman ({$safetyFilename}).",
                'icon_type' => 'admin',
                'link' => route('admin.security').'#backup',
                'is_read' => false,
                'metadata' => [
                    'filename' => $filename,
                    'safety_backup' => $safetyFilename,
                ],
            ];

            $logged = ActivityLog::create($logPayload);
            if (! ActivityLog::whereKey($logged->id)->exists()) {
                ActivityLog::create($logPayload);
            }

            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')
                ->with('success', 'Restore berhasil. Silakan masuk kembali.');
        } catch (\Throwable $e) {
            Log::error('Restore database gagal dijalankan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security').'#backup')
                ->with('error', 'Restore database belum berhasil dijalankan. Backup pengaman otomatis tersimpan sebelum proses dijalankan. Silakan coba lagi.');
        }
    }

    /**
     * Menjalankan Composer Audit & NPM Audit secara langsung dan menyimpan snapshot JSON.
     */
    public function runAudit(): RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $report = $this->securityService->runDependencyAudit();
            $total = $report['summary']['counts']['total'] ?? null;

            ActivityLog::logAdmin(
                'Audit Dependensi Dijalankan',
                $total !== null
                    ? "Menjalankan Composer & NPM audit: ditemukan {$total} kerentanan."
                    : 'Menjalankan Composer & NPM audit dengan kendala pembacaan tool.',
                'admin',
                route('admin.security').'#audit',
                ['total' => $total, 'has_error' => $report['has_error']]
            );

            if ($report['has_error'] && ! $report['any_success']) {
                return redirect()->to(route('admin.security').'#audit')
                    ->with('error', 'Audit dependensi gagal dijalankan pada Composer dan NPM. Periksa rincian error di bawah.');
            }

            if ($report['has_error']) {
                return redirect()->to(route('admin.security').'#audit')
                    ->with('error', 'Audit selesai sebagian, namun terdapat error pada salah satu tool audit. Periksa rincian di tab Audit Dependensi.');
            }

            return redirect()->to(route('admin.security').'#audit')
                ->with('success', "Audit dependensi selesai dijalankan: ditemukan {$total} kerentanan.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.security').'#audit')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Memeriksa ulang status Security Headers aplikasi secara read-only.
     */
    public function checkHeaders(): RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $report = $this->securityService->inspectSecurityHeaders();
            Cache::put('security_headers_report', $report, 300);

            ActivityLog::logAdmin(
                'Pemeriksaan Security Headers',
                "Memeriksa ulang status Security Headers (terdeteksi {$report['active_count']} dari {$report['total_checked']} header aktif).",
                'admin',
                route('admin.security').'#headers',
                ['active_count' => $report['active_count'], 'total_checked' => $report['total_checked']]
            );

            if ($report['http_error']) {
                return redirect()->to(route('admin.security').'#headers')
                    ->with('error', 'Pemeriksaan HTTP Security Headers mengalami kendala: '.$report['http_error']);
            }

            return redirect()->to(route('admin.security').'#headers')
                ->with('success', "Pemeriksaan Security Headers selesai: {$report['active_count']} dari {$report['total_checked']} header aktif pada respons aplikasi.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.security').'#headers')
                ->with('error', $e->getMessage());
        }
    }
}
