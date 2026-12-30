<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;

class SecurityMaintenanceService
{
    private readonly DatabaseBackupRunner $backupRunner;

    public function __construct(?DatabaseBackupRunner $backupRunner = null)
    {
        $this->backupRunner = $backupRunner ?? new DatabaseBackupRunner;
    }

    /**
     * Direktori privat penyimpanan file backup database (tidak pernah di public/).
     */
    public function getBackupDirectory(): string
    {
        $path = Storage::disk('local')->path('backups');

        return DIRECTORY_SEPARATOR === '\\'
            ? str_replace('/', '\\', $path)
            : str_replace('\\', '/', $path);
    }

    /**
     * Informasi konfigurasi database non-rahasia untuk ditampilkan di ringkasan UI.
     * Tidak pernah menyertakan DB_PASSWORD ataupun APP_KEY.
     */
    public function getDatabaseSummary(): array
    {
        $connectionName = (string) config('database.default');
        $config = (array) config("database.connections.{$connectionName}", []);
        $driver = strtolower((string) ($config['driver'] ?? 'unknown'));
        $isSupported = in_array($driver, ['mysql', 'mariadb'], true);
        $canSpawn = DatabaseBackupRunner::canSpawnProcess();
        $hasPdoMysql = $isSupported && extension_loaded('pdo_mysql');
        $mysqldumpPath = $canSpawn ? $this->detectMysqldumpPath() : null;
        $mysqlPath = $canSpawn ? $this->detectMysqlPath() : null;

        return [
            'connection' => $connectionName,
            'driver' => $driver,
            'database' => (string) ($config['database'] ?? '-'),
            'host' => (string) ($config['host'] ?? '127.0.0.1'),
            'port' => (string) ($config['port'] ?? '3306'),
            'is_supported' => $isSupported,
            'can_spawn_process' => $canSpawn,
            'has_pdo_mysql' => $hasPdoMysql,
            'mysqldump_path' => $mysqldumpPath,
            'mysql_path' => $mysqlPath,
            'can_backup_via_pdo' => $hasPdoMysql && (! $canSpawn || $mysqldumpPath === null),
            'can_restore_via_pdo' => $hasPdoMysql && (! $canSpawn || $mysqlPath === null),
            'storage_path_display' => 'storage/app/private/backups/',
            'max_upload_size_human' => $this->getMaxUploadSizeHuman(),
        ];
    }

    /**
     * Deteksi otomatis lokasi binary mysqldump melalui PATH dan fallback XAMPP/cPanel.
     */
    public function detectMysqldumpPath(): ?string
    {
        return $this->detectBinaryPath('mysqldump', [
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'D:\\xampp\\mysql\\bin\\mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/usr/bin/mariadb-dump',
            '/usr/local/bin/mariadb-dump',
        ]);
    }

    /**
     * Deteksi otomatis lokasi binary mysql client untuk proses restore melalui PATH dan fallback XAMPP/cPanel.
     */
    public function detectMysqlPath(): ?string
    {
        return $this->detectBinaryPath('mysql', [
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            'D:\\xampp\\mysql\\bin\\mysql.exe',
            '/usr/bin/mysql',
            '/usr/local/bin/mysql',
            '/usr/bin/mariadb',
            '/usr/local/bin/mariadb',
        ]);
    }

    private function detectBinaryPath(string $binaryName, array $fallbacks): ?string
    {
        try {
            $finder = new ExecutableFinder;
            $found = $finder->find($binaryName);
            if ($found && @is_file($found)) {
                return $found;
            }
        } catch (\Throwable) {
        }

        foreach ($fallbacks as $candidate) {
            if (@is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Membuat backup seluruh database MySQL/MariaDB menggunakan mysqldump via DatabaseBackupRunner.
     *
     * @return array{filename: string, path: string, size_bytes: int, size_human: string, created_at: string}
     */
    public function createDatabaseBackup(string $prefix = 'backup'): array
    {
        if (\function_exists('set_time_limit')) {
            @set_time_limit(360);
        }

        $lock = Cache::lock('db-maintenance-lock', 360);
        if (! $lock->get()) {
            throw new RuntimeException('Proses backup atau restore lain sedang berjalan oleh admin lain. Silakan tunggu hingga selesai.');
        }

        try {
            return $this->runDatabaseBackupUnlocked($prefix);
        } finally {
            $lock->release();
        }
    }

    /**
     * Eksekusi internal pembuatan backup database (harus dipanggil saat mutex dipegang).
     *
     * @return array{filename: string, path: string, size_bytes: int, size_human: string, created_at: string}
     */
    private function runDatabaseBackupUnlocked(string $prefix = 'backup'): array
    {

        $connectionName = (string) config('database.default', 'mysql');
        $config = $connectionName === 'mysql'
            ? (array) config('database.connections.mysql', [])
            : (array) config("database.connections.{$connectionName}", []);
        $driver = strtolower((string) ($config['driver'] ?? ''));

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Backup mysqldump hanya mendukung koneksi MySQL atau MariaDB (saat ini: {$driver}).");
        }

        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '' || $username === '') {
            throw new RuntimeException('Konfigurasi nama database atau username database tidak lengkap.');
        }

        $binary = DatabaseBackupRunner::canSpawnProcess() ? $this->detectMysqldumpPath() : null;
        if ($binary === null) {
            if (extension_loaded('pdo_mysql')) {
                $binary = 'pdo';
            } else {
                throw new RuntimeException('mysqldump tidak ditemukan di PATH maupun di C:\\xampp\\mysql\\bin\\mysqldump.exe.');
            }
        }

        $backupDir = $this->getBackupDirectory();
        if (! is_dir($backupDir) && ! @mkdir($backupDir, 0750, true) && ! is_dir($backupDir)) {
            throw new RuntimeException('Folder backup tidak dapat ditulis.');
        }
        if (! is_writable($backupDir)) {
            throw new RuntimeException('Folder backup tidak dapat ditulis.');
        }

        $config['ignore_tables'] = $this->resolveExcludedSessionAndCacheTables($config, $connectionName);

        $filename = $this->generateUniqueBackupFilename($backupDir, $database, $prefix);
        $finalPath = $backupDir.DIRECTORY_SEPARATOR.$filename;
        $tempPath = $backupDir.DIRECTORY_SEPARATOR.'.tmp_'.bin2hex(random_bytes(8)).'.sql';

        try {
            $this->backupRunner->dump($config, $binary, $tempPath);

            if (! is_file($tempPath) || filesize($tempPath) === 0) {
                throw new RuntimeException('File hasil backup kosong atau tidak berhasil ditulis.');
            }

            if (! @rename($tempPath, $finalPath)) {
                throw new RuntimeException('Folder backup tidak dapat ditulis: gagal memindahkan file backup ke direktori akhir.');
            }
        } catch (\Throwable $e) {
            throw new RuntimeException($this->sanitizeSensitiveText($e->getMessage(), $password), 0, $e);
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        $sizeBytes = (int) filesize($finalPath);
        $mtime = (int) filemtime($finalPath);

        return [
            'filename' => $filename,
            'path' => $finalPath,
            'size_bytes' => $sizeBytes,
            'size_human' => $this->formatBytes($sizeBytes),
            'created_at' => $this->formatJakartaDateTime($mtime),
        ];
    }

    /**
     * Memetakan error teknis backup menjadi pesan pendek yang ramah dan bebas kredensial untuk admin.
     */
    public function resolveFriendlyBackupError(\Throwable $e): string
    {
        $message = strtolower($e->getMessage());

        if (
            str_contains($message, 'sedang berjalan oleh admin lain')
        ) {
            return 'Proses backup atau restore lain sedang berjalan oleh admin lain. Silakan tunggu hingga selesai.';
        }

        if (
            str_contains($message, 'mysqldump tidak ditemukan')
            || str_contains($message, 'binary mysqldump tidak ditemukan')
            || str_contains($message, 'not recognized as an internal or external command')
        ) {
            return 'Backup belum berhasil dibuat: mysqldump tidak ditemukan.';
        }

        if (
            str_contains($message, 'folder backup tidak dapat ditulis')
            || str_contains($message, 'direktori penyimpanan backup')
            || str_contains($message, 'permission denied')
            || str_contains($message, 'is not writable')
        ) {
            return 'Backup belum berhasil dibuat: Folder backup tidak dapat ditulis.';
        }

        if (
            $e instanceof ProcessTimedOutException
            || $e->getPrevious() instanceof ProcessTimedOutException
            || str_contains($message, 'melebihi batas waktu')
            || str_contains($message, 'exceeded the timeout')
            || str_contains($message, 'timed out')
        ) {
            return 'Backup belum berhasil dibuat: Proses backup melebihi batas waktu.';
        }

        if (
            str_contains($message, 'tidak dapat terhubung ke database')
            || str_contains($message, "can't connect")
            || str_contains($message, "can't create tcp/ip socket")
            || str_contains($message, 'connection refused')
            || str_contains($message, 'unknown mysql server host')
            || str_contains($message, 'access denied for user')
            || str_contains($message, 'got error: 2002')
            || str_contains($message, 'got error: 2003')
            || str_contains($message, 'got error: 2004')
            || str_contains($message, 'got error: 1045')
        ) {
            return 'Backup belum berhasil dibuat: Tidak dapat terhubung ke database.';
        }

        return 'Backup belum berhasil dibuat. Silakan coba lagi.';
    }

    /**
     * Memulihkan database dari file backup SQL di folder private/backups/.
     * Selalu membuat backup pengaman pre-restore_{...}.sql sebelum menjalankan restore,
     * serta mengaktifkan mode pemeliharaan selama proses berlangsung.
     *
     * @return array{restored_filename: string, safety_backup: array<string, mixed>}
     */
    public function restoreDatabaseBackup(string $filename): array
    {
        $path = $this->resolveBackupPath($filename);
        if (! is_readable($path) || filesize($path) === 0) {
            throw new RuntimeException('File backup tidak dapat dibaca atau kosong.');
        }

        $connectionName = (string) config('database.default');
        $config = (array) config("database.connections.{$connectionName}", []);
        $driver = strtolower((string) ($config['driver'] ?? ''));

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Restore database hanya mendukung koneksi MySQL atau MariaDB (saat ini: {$driver}).");
        }

        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '' || $username === '') {
            throw new RuntimeException('Konfigurasi nama database atau username database tidak lengkap.');
        }

        $mysqlBinary = DatabaseBackupRunner::canSpawnProcess() ? $this->detectMysqlPath() : null;
        if ($mysqlBinary === null) {
            if (extension_loaded('pdo_mysql')) {
                $mysqlBinary = 'pdo';
            } else {
                throw new RuntimeException('Binary mysql client tidak ditemukan di PATH maupun di C:\\xampp\\mysql\\bin\\mysql.exe.');
            }
        }

        $lock = Cache::lock('db-maintenance-lock', 360);
        if (! $lock->get()) {
            throw new RuntimeException('Proses backup atau restore lain sedang berjalan oleh admin lain. Silakan tunggu hingga selesai.');
        }

        try {
            // 1. Wajib membuat backup pengaman terlebih dahulu sebelum mengubah database aktif
            $safetyBackup = $this->runDatabaseBackupUnlocked('pre-restore');

            // 2. Aktifkan mode pemeliharaan selama restore dan matikan kembali di blok finally / shutdown
            $enteredMaintenance = false;
            $maintenanceShuttleActive = false;
            if (! app()->isDownForMaintenance()) {
                try {
                    Artisan::call('down', [
                        '--retry' => 15,
                        '--secret' => bin2hex(random_bytes(16)),
                    ]);
                    $enteredMaintenance = true;
                    $maintenanceShuttleActive = true;
                    register_shutdown_function(static function () use (&$maintenanceShuttleActive): void {
                        if ($maintenanceShuttleActive && app()->isDownForMaintenance()) {
                            try {
                                Artisan::call('up');
                            } catch (\Throwable) {
                            }
                        }
                    });
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengaktifkan mode pemeliharaan sebelum restore.', [
                        'error' => $this->sanitizeSensitiveText($e->getMessage(), $password),
                    ]);
                }
            }

            try {
                $this->backupRunner->restore($config, $mysqlBinary, $path);
                // Segarkan koneksi PDO setelah subprocess mysql menimpa skema/tabel
                try {
                    DB::purge($connectionName);
                    DB::reconnect($connectionName);
                } catch (\Throwable) {
                }
            } catch (\Throwable $e) {
                throw new RuntimeException($this->sanitizeSensitiveText($e->getMessage(), $password), 0, $e);
            } finally {
                if ($enteredMaintenance) {
                    $maintenanceShuttleActive = false;
                    try {
                        Artisan::call('up');
                    } catch (\Throwable $upException) {
                        Log::error('Gagal mematikan mode pemeliharaan setelah restore.', [
                            'error' => $this->sanitizeSensitiveText($upException->getMessage(), $password),
                        ]);
                    }
                }
            }
        } finally {
            try {
                $lock->release();
            } catch (\Throwable) {
            }
        }

        return [
            'restored_filename' => $filename,
            'safety_backup' => $safetyBackup,
        ];
    }

    /**
     * Daftar seluruh file backup (.sql) yang tersimpan di storage/app/private/backups/.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listBackups(): array
    {
        $backupDir = $this->getBackupDirectory();
        if (! is_dir($backupDir)) {
            return [];
        }

        $files = glob($backupDir.DIRECTORY_SEPARATOR.'*.sql') ?: [];
        $items = [];

        foreach ($files as $filePath) {
            if (! is_file($filePath)) {
                continue;
            }

            $filename = basename($filePath);
            if (! preg_match('/^[A-Za-z0-9_\-]+\.sql$/', $filename) || str_starts_with($filename, '.tmp_')) {
                continue;
            }

            $mtime = (int) filemtime($filePath);
            $sizeBytes = (int) filesize($filePath);

            $items[] = [
                'filename' => $filename,
                'size_bytes' => $sizeBytes,
                'size_human' => $this->formatBytes($sizeBytes),
                'timestamp' => $mtime,
                'created_at_formatted' => $this->formatJakartaDateTime($mtime),
                'is_uploaded' => str_starts_with($filename, 'upload_'),
            ];
        }

        usort($items, static fn (array $a, array $b): int => ($b['timestamp'] <=> $a['timestamp']) ?: strcmp($b['filename'], $a['filename']));

        return $items;
    }

    /**
     * Batas ukuran unggah maksimum dalam byte berdasarkan konfigurasi upload_max_filesize dan post_max_size PHP.
     */
    public function getMaxUploadSizeBytes(): int
    {
        $uploadMax = $this->parsePhpIniSize((string) ini_get('upload_max_filesize'));
        $postMax = $this->parsePhpIniSize((string) ini_get('post_max_size'));

        $limits = array_filter([$uploadMax, $postMax], static fn (int $value): bool => $value > 0);
        if ($limits === []) {
            return 2 * 1024 * 1024;
        }

        return min($limits);
    }

    /**
     * Teks ukuran batas unggah maksimum yang mudah dibaca admin.
     */
    public function getMaxUploadSizeHuman(): string
    {
        return $this->formatBytes($this->getMaxUploadSizeBytes());
    }

    /**
     * Memvalidasi secara streaming dan menyimpan file backup (.sql) yang diunggah admin ke folder privat backups/.
     * Nama file ditentukan oleh sistem (upload_{YYYY-MM-DD}_{HH-mm-ss}.sql) dan tidak pernah menjalankan restore otomatis.
     *
     * @return array{filename: string, path: string, size_bytes: int, size_human: string, created_at: string}
     */
    public function storeUploadedBackup(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            $errCode = $file->getError();
            if (in_array($errCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                throw new InvalidArgumentException("Ukuran file melebihi batas maksimum unggahan ({$this->getMaxUploadSizeHuman()}).");
            }
            throw new InvalidArgumentException('File backup tidak dapat diterima atau gagal diunggah.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension !== 'sql') {
            throw new InvalidArgumentException('Format file tidak valid: hanya file berekstensi .sql yang diizinkan.');
        }

        $sourcePath = $file->getRealPath();
        $size = is_string($sourcePath) && is_file($sourcePath) ? (int) filesize($sourcePath) : (int) $file->getSize();
        if ($size <= 0) {
            throw new InvalidArgumentException('File backup kosong dan tidak dapat diunggah.');
        }

        $maxBytes = $this->getMaxUploadSizeBytes();
        if ($size > $maxBytes) {
            throw new InvalidArgumentException("Ukuran file melebihi batas maksimum unggahan ({$this->getMaxUploadSizeHuman()}).");
        }

        if (! is_string($sourcePath) || ! is_readable($sourcePath)) {
            throw new RuntimeException('File sementara hasil unggahan tidak dapat dibaca.');
        }

        // Validasi isi SQL secara streaming per baris (tanpa memuat seluruh file ke memori)
        $this->validateUploadedSqlFile($sourcePath);

        $backupDir = $this->getBackupDirectory();
        if (! is_dir($backupDir) && ! @mkdir($backupDir, 0750, true) && ! is_dir($backupDir)) {
            throw new RuntimeException('Folder backup tidak dapat ditulis.');
        }
        if (! is_writable($backupDir)) {
            throw new RuntimeException('Folder backup tidak dapat ditulis.');
        }

        $filename = null;
        $finalPath = null;
        $tempPath = $backupDir.DIRECTORY_SEPARATOR.'.tmp_up_'.bin2hex(random_bytes(8)).'.sql';

        $in = @fopen($sourcePath, 'rb');
        $out = @fopen($tempPath, 'wb');
        if ($in === false || $out === false) {
            if (is_resource($in)) {
                @fclose($in);
            }
            if (is_resource($out)) {
                @fclose($out);
            }
            @unlink($tempPath);
            throw new RuntimeException('Folder backup tidak dapat ditulis: gagal membuka aliran file backup.');
        }

        try {
            $copied = @stream_copy_to_stream($in, $out);
            @fclose($in);
            @fclose($out);
            $in = null;
            $out = null;

            if ($copied === false || $copied <= 0) {
                throw new RuntimeException('Gagal menyimpan file backup yang diunggah ke penyimpanan privat.');
            }

            // Kunci pemilihan nama file + rename agar upload konkuren di detik yang sama tidak saling menimpa
            $nameLock = Cache::lock('db-backup-upload-lock', 10);
            if (! $nameLock->get()) {
                throw new RuntimeException('Proses unggah backup lain sedang berlangsung. Silakan coba lagi sebentar.');
            }

            try {
                $filename = $this->generateUniqueUploadFilename($backupDir);
                $finalPath = $backupDir.DIRECTORY_SEPARATOR.$filename;
                if (! @rename($tempPath, $finalPath)) {
                    throw new RuntimeException('Gagal menyimpan file backup yang diunggah ke penyimpanan privat.');
                }
            } finally {
                $nameLock->release();
            }
        } finally {
            if (is_resource($in)) {
                @fclose($in);
            }
            if (is_resource($out)) {
                @fclose($out);
            }
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        $finalSize = (int) filesize($finalPath);
        $mtime = (int) filemtime($finalPath);

        return [
            'filename' => $filename,
            'path' => $finalPath,
            'size_bytes' => $finalSize,
            'size_human' => $this->formatBytes($finalSize),
            'created_at' => $this->formatJakartaDateTime($mtime),
        ];
    }

    /**
     * Memvalidasi file .sql hasil unggahan baris demi baris secara streaming.
     * Menolak file tanpa header MySQL/MariaDB dump, tanpa tabel inti (users & bookings),
     * atau berisi perintah SQL berisiko di luar komentar.
     */
    public function validateUploadedSqlFile(string $filePath): void
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membaca file backup untuk validasi.');
        }

        $hasDumpHeader = false;
        $hasUsersTable = false;
        $hasBookingsTable = false;
        $inBlockComment = false;
        $lineNumber = 0;
        $nonEmptyCount = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                if ($lineNumber === 1) {
                    $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
                }

                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }
                $nonEmptyCount++;

                if ($nonEmptyCount <= 20 && (stripos($trimmed, 'mysql dump') !== false || stripos($trimmed, 'mariadb dump') !== false)) {
                    $hasDumpHeader = true;
                }

                if ($inBlockComment) {
                    if (str_contains($trimmed, '*/')) {
                        $inBlockComment = false;
                    }

                    continue;
                }

                // Abaikan komentar baris standar (-- atau #)
                if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                    continue;
                }

                // Komentar blok non-eksekusi /* ... */ (bukan /*! conditional comment)
                if (str_starts_with($trimmed, '/*') && ! str_starts_with($trimmed, '/*!')) {
                    if (! str_contains($trimmed, '*/')) {
                        $inBlockComment = true;
                    }

                    continue;
                }

                // Ekstrak isi komentar kondisional MariaDB/MySQL (/*!40101 ... */) karena tetap dieksekusi server
                $candidateSql = $trimmed;
                if (str_starts_with($candidateSql, '/*!')) {
                    $candidateSql = preg_replace('/^\/\*!\d*\s*/', '', $candidateSql) ?? $candidateSql;
                    $candidateSql = preg_replace('/\*\/;?\s*$/', '', $candidateSql) ?? $candidateSql;
                    $candidateSql = trim($candidateSql);
                    if ($candidateSql === '') {
                        continue;
                    }
                }

                if (preg_match('/\bCREATE\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`[^`]+`\.)?`?(users)`?\b/i', $candidateSql)) {
                    $hasUsersTable = true;
                }
                if (preg_match('/\bCREATE\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`[^`]+`\.)?`?(bookings)`?\b/i', $candidateSql)) {
                    $hasBookingsTable = true;
                }

                // Hapus isi string literal secara O(N) tanpa regex backtracking (aman untuk baris INSERT >1MB)
                $sanitizedForScan = $this->stripSqlStringLiterals($candidateSql);

                if (preg_match('/\bINTO\s+(OUTFILE|DUMPFILE)\b/i', $sanitizedForScan, $outfileMatch)) {
                    $kw = strtoupper($outfileMatch[1]);
                    throw new InvalidArgumentException("Isi file ditolak: ditemukan perintah SQL berisiko (INTO {$kw}).");
                }

                // Periksa awal baris maupun pernyataan setelah ';' pada baris yang sama
                $segments = explode(';', $sanitizedForScan);
                foreach ($segments as $segment) {
                    $seg = ltrim($segment);
                    if ($seg === '' || str_starts_with($seg, '--') || str_starts_with($seg, '#')) {
                        continue;
                    }

                    if ($forbiddenLabel = $this->matchForbiddenSqlStatement($seg)) {
                        throw new InvalidArgumentException("Isi file ditolak: ditemukan perintah SQL berisiko ({$forbiddenLabel}).");
                    }
                }
            }
        } finally {
            @fclose($handle);
        }

        if (! $hasDumpHeader) {
            throw new InvalidArgumentException('Format file tidak valid: header MySQL dump atau MariaDB dump tidak ditemukan.');
        }

        if (! $hasUsersTable || ! $hasBookingsTable) {
            throw new InvalidArgumentException('Struktur file backup tidak lengkap: tabel inti sistem (users dan bookings) tidak ditemukan.');
        }
    }

    private function matchForbiddenSqlStatement(string $statement): ?string
    {
        $patterns = [
            '/^(?:DROP\s+(?:DATABASE|SCHEMA))(?:\s|`|$)/i' => 'DROP DATABASE',
            '/^(?:CREATE\s+(?:DATABASE|SCHEMA))(?:\s|`|$)/i' => 'CREATE DATABASE',
            '/^USE(?:\s|`|$)/i' => 'USE',
            '/^GRANT(?:\s|$)/i' => 'GRANT',
            '/^REVOKE(?:\s|$)/i' => 'REVOKE',
            '/^CREATE\s+(?:DEFINER\s*=\s*\S+\s+)?USER(?:\s|$)/i' => 'CREATE USER',
            '/^ALTER\s+USER(?:\s|$)/i' => 'ALTER USER',
            '/^DROP\s+USER(?:\s|$)/i' => 'DROP USER',
            '/^SET\s+PASSWORD(?:\s|=|$)/i' => 'SET PASSWORD',
            '/^SET\s+(?:GLOBAL|@@GLOBAL\.)/i' => 'SET GLOBAL',
            '/^LOAD\s+DATA(?:\s|$)/i' => 'LOAD DATA',
            '/^INSTALL\s+PLUGIN(?:\s|$)/i' => 'INSTALL PLUGIN',
            '/^CREATE\s+(?:DEFINER\s*=\s*\S+\s+)?FUNCTION(?:\s|$)/i' => 'CREATE FUNCTION',
            '/^CREATE\s+(?:DEFINER\s*=\s*\S+\s+)?EVENT(?:\s|$)/i' => 'CREATE EVENT',
            '/^SOURCE(?:\s|$)/i' => 'SOURCE',
        ];

        foreach ($patterns as $regex => $label) {
            if (preg_match($regex, $statement)) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Menghapus isi string literal '...' dalam SQL secara linear (tanpa PCRE backtracking).
     */
    private function stripSqlStringLiterals(string $sql): string
    {
        if (! str_contains($sql, "'")) {
            return $sql;
        }

        $out = '';
        $len = strlen($sql);
        $inString = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if (! $inString) {
                if ($ch === "'") {
                    $inString = true;
                    $out .= "''";
                } else {
                    $out .= $ch;
                }
                continue;
            }

            if ($ch === '\\') {
                $i++;
                continue;
            }
            if ($ch === "'") {
                if ($i + 1 < $len && $sql[$i + 1] === "'") {
                    $i++;
                } else {
                    $inString = false;
                }
            }
        }

        return $out;
    }

    /**
     * Menentukan daftar tabel sesi dan cache dari konfigurasi yang benar-benar ada di database target
     * untuk dikecualikan melalui opsi --ignore-table pada backup baru.
     *
     * @return array<int, string>
     */
    public function resolveExcludedSessionAndCacheTables(array $dbConfig, string $connectionName): array
    {
        $database = (string) ($dbConfig['database'] ?? '');
        if ($database === '') {
            return [];
        }

        $candidates = [];
        $sessionTable = config('session.table', 'sessions');
        if (is_string($sessionTable) && $sessionTable !== '') {
            $candidates[] = $sessionTable;
        }

        $defaultCacheStore = (string) config('cache.default', 'database');
        $cacheStores = array_unique(['database', $defaultCacheStore]);
        foreach ($cacheStores as $storeName) {
            $storeConfig = config("cache.stores.{$storeName}");
            if (! is_array($storeConfig) || ($storeConfig['driver'] ?? '') !== 'database') {
                continue;
            }

            $cacheTable = $storeConfig['table'] ?? null;
            if (is_string($cacheTable) && $cacheTable !== '') {
                $candidates[] = $cacheTable;
                $lockTable = $storeConfig['lock_table'] ?? null;
                $candidates[] = (is_string($lockTable) && $lockTable !== '') ? $lockTable : ($cacheTable.'_locks');
            }
        }

        $candidates = array_values(array_unique(array_filter(
            $candidates,
            static fn ($table): bool => is_string($table) && preg_match('/^[A-Za-z0-9_]+$/', $table) === 1
        )));

        if ($candidates === []) {
            return [];
        }

        try {
            $placeholders = implode(', ', array_fill(0, count($candidates), '?'));
            $rows = DB::connection($connectionName)->select(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ({$placeholders})",
                array_merge([$database], $candidates)
            );

            $existing = array_map(
                static fn ($row): string => (string) ($row->TABLE_NAME ?? $row->table_name ?? ''),
                $rows
            );

            return array_values(array_filter(
                $candidates,
                static fn (string $table): bool => in_array($table, $existing, true)
            ));
        } catch (\Throwable) {
            return [];
        }
    }

    private function generateUniqueUploadFilename(string $backupDir): string
    {
        $timestamp = Carbon::now('Asia/Jakarta')->format('Y-m-d_H-i-s');
        $base = "upload_{$timestamp}";
        $candidate = "{$base}.sql";
        $counter = 2;

        while (file_exists($backupDir.DIRECTORY_SEPARATOR.$candidate)) {
            $candidate = "{$base}_{$counter}.sql";
            $counter++;
        }

        return $candidate;
    }

    private function parsePhpIniSize(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '0' || str_starts_with($trimmed, '-')) {
            return 0;
        }

        if (! preg_match('/^(\d+)\s*([KMG])?B?$/i', $trimmed, $m)) {
            return (int) $trimmed;
        }

        $num = (int) $m[1];
        $unit = strtoupper($m[2] ?? '');

        return match ($unit) {
            'G' => $num * 1024 * 1024 * 1024,
            'M' => $num * 1024 * 1024,
            'K' => $num * 1024,
            default => $num,
        };
    }

    /**
     * Validasi nama file backup menggunakan regex ketat ^[A-Za-z0-9_\-]+\.sql$ + basename + realpath.
     */
    public function resolveBackupPath(string $filename): string
    {
        $safeName = basename($filename);

        if (
            $filename === '' ||
            $safeName !== $filename ||
            str_contains($safeName, '..') ||
            ! preg_match('/^[A-Za-z0-9_\-]+\.sql$/', $safeName)
        ) {
            throw new InvalidArgumentException('Nama file backup tidak valid.');
        }

        $backupDir = $this->getBackupDirectory();
        $baseReal = realpath($backupDir);

        if ($baseReal === false || ! is_dir($baseReal)) {
            throw new RuntimeException('Direktori backup belum tersedia.');
        }

        $targetReal = realpath($baseReal.DIRECTORY_SEPARATOR.$safeName);
        $expectedPrefix = rtrim($baseReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        if (
            $targetReal === false ||
            ! is_file($targetReal) ||
            ! str_starts_with(strtolower($targetReal), strtolower($expectedPrefix))
        ) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return $targetReal;
    }

    /**
     * Menghapus satu file backup berdasarkan nama file tervalidasi.
     */
    public function deleteBackup(string $filename): bool
    {
        $path = $this->resolveBackupPath($filename);

        if (! @unlink($path)) {
            throw new RuntimeException('Gagal menghapus file backup dari penyimpanan.');
        }

        return true;
    }

    private function generateUniqueBackupFilename(string $backupDir, string $database, string $prefix = 'backup'): string
    {
        $safeDb = preg_replace('/[^A-Za-z0-9_-]+/', '_', $database) ?? 'database';
        $safeDb = trim($safeDb, '_-');
        if ($safeDb === '') {
            $safeDb = 'database';
        }

        $timestamp = Carbon::now('Asia/Jakarta')->format('Y-m-d_H-i-s');
        $base = "{$prefix}_{$safeDb}_{$timestamp}";
        $candidate = "{$base}.sql";
        $counter = 2;

        while (file_exists($backupDir.DIRECTORY_SEPARATOR.$candidate)) {
            $candidate = "{$base}_{$counter}.sql";
            $counter++;
        }

        return $candidate;
    }

    private function formatJakartaDateTime(int $timestamp): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $dt = Carbon::createFromTimestamp($timestamp, 'Asia/Jakarta');
        $monthLabel = $months[(int) $dt->format('n')] ?? $dt->format('M');

        return $dt->format('d').' '.$monthLabel.' '.$dt->format('Y, H:i').' WIB';
    }

    private function sanitizeSensitiveText(string $text, string $dbPassword): string
    {
        $secrets = array_filter([
            $dbPassword,
            (string) config('app.key'),
        ], static fn (string $value): bool => $value !== '');

        if ($secrets !== []) {
            $text = str_replace($secrets, '[REDACTED]', $text);
        }

        return $text;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return number_format($bytes / 1048576, 2).' MB';
    }
}
