<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\SecurityMaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminSecurityController extends Controller
{
    public function __construct(
        private readonly SecurityMaintenanceService $securityService
    ) {
    }

    /**
     * Memastikan hanya Admin berwenang yang dapat mengakses fitur Manajemen Keamanan.
     */
    private function authorizeAdmin(): ?RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user || !$user->isAdmin()) {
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
        $headersReport = $this->securityService->inspectSecurityHeaders();

        return view('admin.security', compact(
            'unreadNotificationsCount',
            'dbSummary',
            'backups',
            'backupCount',
            'latestBackup',
            'auditReport',
            'headersReport'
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
                route('admin.security') . '#backup',
                ['filename' => $result['filename'], 'size_bytes' => $result['size_bytes']],
                false
            );

            return redirect()->to(route('admin.security') . '#backup')
                ->with('success', "Backup database berhasil dibuat: {$result['filename']} ({$result['size_human']}).");
        } catch (\Throwable $e) {
            Log::error('Backup database gagal dibuat.', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security') . '#backup')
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

            return redirect()->to(route('admin.security') . '#backup')
                ->with('error', 'File backup tidak ditemukan.');
        }

        ActivityLog::logAdmin(
            'Unduh File Backup Database',
            "Mengunduh salinan backup database ({$filename}).",
            'admin',
            route('admin.security') . '#backup',
            ['filename' => $filename],
            false
        );

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ], 'attachment');
    }

    /**
     * Menghapus file backup SQL tertentu atas tindakan eksplisit Admin.
     */
    public function deleteBackup(string $filename): RedirectResponse
    {
        if ($redirect = $this->authorizeAdmin()) {
            return $redirect;
        }

        try {
            $this->securityService->deleteBackup($filename);

            ActivityLog::logAdmin(
                'Hapus File Backup Database',
                "Menghapus arsip backup database ({$filename}) dari penyimpanan privat.",
                'admin',
                route('admin.security') . '#backup',
                ['filename' => $filename],
                false
            );

            return redirect()->to(route('admin.security') . '#backup')
                ->with('success', "File backup {$filename} berhasil dihapus.");
        } catch (InvalidArgumentException $e) {
            abort(404, 'File backup tidak valid.');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus file backup database.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security') . '#backup')
                ->with('error', 'File backup gagal dihapus. Silakan coba lagi.');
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

            return redirect()->to(route('admin.security') . '#backup')
                ->with('error', 'File backup tidak ditemukan.');
        }

        if (trim((string) $request->input('confirmation', '')) !== 'RESTORE') {
            return redirect()->to(route('admin.security') . '#backup')
                ->with('error', 'Konfirmasi restore tidak valid. Ketik kata RESTORE untuk melanjutkan.');
        }

        try {
            $result = $this->securityService->restoreDatabaseBackup($filename);
            $safetyFilename = $result['safety_backup']['filename'] ?? '-';

            ActivityLog::logAdmin(
                'Restore Database Berhasil',
                "Memulihkan database dari file backup ({$filename}) dengan backup pengaman ({$safetyFilename}).",
                'admin',
                route('admin.security') . '#backup',
                [
                    'filename' => $filename,
                    'safety_backup' => $safetyFilename,
                ],
                false
            );

            return redirect()->to(route('admin.security') . '#backup')
                ->with('success', "Database berhasil dipulihkan dari {$filename}. Backup pengaman tersimpan sebagai {$safetyFilename}.");
        } catch (\Throwable $e) {
            Log::error('Restore database gagal dijalankan.', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return redirect()->to(route('admin.security') . '#backup')
                ->with('error', 'Restore database belum berhasil dijalankan. Data sebelumnya tetap aman. Silakan coba lagi.');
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
                route('admin.security') . '#audit',
                ['total' => $total, 'has_error' => $report['has_error']]
            );

            if ($report['has_error'] && !$report['any_success']) {
                return redirect()->to(route('admin.security') . '#audit')
                    ->with('error', 'Audit dependensi gagal dijalankan pada Composer dan NPM. Periksa rincian error di bawah.');
            }

            if ($report['has_error']) {
                return redirect()->to(route('admin.security') . '#audit')
                    ->with('error', 'Audit selesai sebagian, namun terdapat error pada salah satu tool audit. Periksa rincian di tab Audit Dependensi.');
            }

            return redirect()->to(route('admin.security') . '#audit')
                ->with('success', "Audit dependensi selesai dijalankan: ditemukan {$total} kerentanan.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.security') . '#audit')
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

            ActivityLog::logAdmin(
                'Pemeriksaan Security Headers',
                "Memeriksa ulang status Security Headers (terdeteksi {$report['active_count']} dari {$report['total_checked']} header aktif).",
                'admin',
                route('admin.security') . '#headers',
                ['active_count' => $report['active_count'], 'total_checked' => $report['total_checked']]
            );

            if ($report['http_error']) {
                return redirect()->to(route('admin.security') . '#headers')
                    ->with('error', 'Pemeriksaan HTTP Security Headers mengalami kendala: ' . $report['http_error']);
            }

            return redirect()->to(route('admin.security') . '#headers')
                ->with('success', "Pemeriksaan Security Headers selesai: {$report['active_count']} dari {$report['total_checked']} header aktif pada respons aplikasi.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.security') . '#headers')
                ->with('error', $e->getMessage());
        }
    }
}
