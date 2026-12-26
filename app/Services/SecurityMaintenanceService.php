<?php

namespace App\Services;

use App\Http\Middleware\SecurityHeaders;
use Carbon\Carbon;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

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

        return [
            'connection' => $connectionName,
            'driver' => $driver,
            'database' => (string) ($config['database'] ?? '-'),
            'host' => (string) ($config['host'] ?? '127.0.0.1'),
            'port' => (string) ($config['port'] ?? '3306'),
            'is_supported' => $isSupported,
            'mysqldump_path' => $this->detectMysqldumpPath(),
            'mysql_path' => $this->detectMysqlPath(),
            'storage_path_display' => 'storage/app/private/backups/',
            'max_upload_size_human' => $this->getMaxUploadSizeHuman(),
        ];
    }

    /**
     * Deteksi otomatis lokasi binary mysqldump melalui PATH dan fallback XAMPP.
     */
    public function detectMysqldumpPath(): ?string
    {
        return $this->detectBinaryPath('mysqldump', [
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'D:\\xampp\\mysql\\bin\\mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
        ]);
    }

    /**
     * Deteksi otomatis lokasi binary mysql client untuk proses restore melalui PATH dan fallback XAMPP.
     */
    public function detectMysqlPath(): ?string
    {
        return $this->detectBinaryPath('mysql', [
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            'D:\\xampp\\mysql\\bin\\mysql.exe',
            '/usr/bin/mysql',
            '/usr/local/bin/mysql',
        ]);
    }

    private function detectBinaryPath(string $binaryName, array $fallbacks): ?string
    {
        $finder = new ExecutableFinder;
        $found = $finder->find($binaryName);
        if ($found && is_file($found)) {
            return $found;
        }

        foreach ($fallbacks as $candidate) {
            if (is_file($candidate)) {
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

        $binary = $this->detectMysqldumpPath();
        if ($binary === null) {
            throw new RuntimeException('mysqldump tidak ditemukan di PATH maupun di C:\\xampp\\mysql\\bin\\mysqldump.exe.');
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

        $mysqlBinary = $this->detectMysqlPath();
        if ($mysqlBinary === null) {
            throw new RuntimeException('Binary mysql client tidak ditemukan di PATH maupun di C:\\xampp\\mysql\\bin\\mysql.exe.');
        }

        // 1. Wajib membuat backup pengaman terlebih dahulu sebelum mengubah database aktif
        $safetyBackup = $this->createDatabaseBackup('pre-restore');

        // 2. Aktifkan mode pemeliharaan selama restore dan matikan kembali di blok finally
        $enteredMaintenance = false;
        if (! app()->isDownForMaintenance()) {
            try {
                Artisan::call('down');
                $enteredMaintenance = true;
            } catch (\Throwable $e) {
                Log::warning('Gagal mengaktifkan mode pemeliharaan sebelum restore.', [
                    'error' => $this->sanitizeSensitiveText($e->getMessage(), $password),
                ]);
            }
        }

        try {
            $this->backupRunner->restore($config, $mysqlBinary, $path);
        } catch (\Throwable $e) {
            throw new RuntimeException($this->sanitizeSensitiveText($e->getMessage(), $password), 0, $e);
        } finally {
            if ($enteredMaintenance) {
                try {
                    Artisan::call('up');
                } catch (\Throwable $upException) {
                    Log::error('Gagal mematikan mode pemeliharaan setelah restore.', [
                        'error' => $this->sanitizeSensitiveText($upException->getMessage(), $password),
                    ]);
                }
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

        $filename = $this->generateUniqueUploadFilename($backupDir);
        $finalPath = $backupDir.DIRECTORY_SEPARATOR.$filename;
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

            if ($copied === false || $copied <= 0 || ! @rename($tempPath, $finalPath)) {
                throw new RuntimeException('Gagal menyimpan file backup yang diunggah ke penyimpanan privat.');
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

                // Hapus isi string literal '...' agar pengecekan perintah berbahaya tidak salah mendeteksi isi data
                $sanitizedForScan = preg_replace("/'(?:\\\\.|''|[^'\\\\])*'/s", "''", $candidateSql) ?? $candidateSql;

                if (preg_match('/\bINTO\s+(OUTFILE|DUMPFILE)\b/i', $sanitizedForScan, $outfileMatch)) {
                    $kw = strtoupper($outfileMatch[1]);
                    throw new InvalidArgumentException("Isi file ditolak: ditemukan perintah SQL berisiko (INTO {$kw}).");
                }

                // Periksa awal baris maupun pernyataan setelah ';' pada baris yang sama
                $segments = preg_split('/;\s*/', $sanitizedForScan) ?: [$sanitizedForScan];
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
            '/^SET\s+GLOBAL(?:\s|$)/i' => 'SET GLOBAL',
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

    /**
     * Direktori privat penyimpanan snapshot & laporan keamanan (non-public).
     */
    public function getSecurityDirectory(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'security');
    }

    /**
     * Lokasi file snapshot audit dependensi.
     */
    public function getAuditReportPath(): string
    {
        return $this->getSecurityDirectory().DIRECTORY_SEPARATOR.'audit_report.json';
    }

    /**
     * Membaca snapshot audit dependensi terakhir dari penyimpanan privat (jika sudah ada).
     */
    public function getLatestAuditReport(): ?array
    {
        $path = $this->getAuditReportPath();
        if (! is_file($path)) {
            return null;
        }

        $content = @file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return null;
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Menjalankan `composer audit --format=json --no-interaction` dan `npm.cmd audit --json`
     * secara langsung dari direktori proyek, mem-parsing JSON asli, lalu menyimpan snapshot.
     * Tidak pernah menjalankan composer update / npm update.
     */
    public function runDependencyAudit(): array
    {
        $composerResult = $this->runComposerAudit();
        $npmResult = $this->runNpmAudit();

        $severities = ['critical', 'high', 'moderate', 'low', 'informational'];
        $summaryCounts = [
            'critical' => 0,
            'high' => 0,
            'moderate' => 0,
            'low' => 0,
            'informational' => 0,
            'total' => 0,
        ];

        $anySuccess = false;
        $hasError = false;

        foreach ([$composerResult, $npmResult] as $toolResult) {
            if (($toolResult['status'] ?? '') === 'error' || ! is_array($toolResult['counts'] ?? null)) {
                $hasError = true;

                continue;
            }

            $anySuccess = true;
            foreach ($severities as $sev) {
                $summaryCounts[$sev] += (int) ($toolResult['counts'][$sev] ?? 0);
            }
            $summaryCounts['total'] += (int) ($toolResult['counts']['total'] ?? 0);
        }

        $allPackages = array_merge(
            $composerResult['packages'] ?? [],
            $npmResult['packages'] ?? []
        );

        $checkedAt = now('Asia/Jakarta');

        $report = [
            'checked_at' => $checkedAt->toIso8601String(),
            'checked_at_formatted' => $checkedAt->format('d M Y, H:i:s').' WIB',
            'storage_location' => 'storage/app/private/security/audit_report.json',
            'has_error' => $hasError,
            'any_success' => $anySuccess,
            'summary' => [
                'counts' => $anySuccess ? $summaryCounts : null,
                'status' => $hasError && ! $anySuccess
                    ? 'error'
                    : ($summaryCounts['total'] > 0 ? 'vulnerable' : ($hasError ? 'partial_error' : 'clean')),
            ],
            'composer' => $composerResult,
            'npm' => $npmResult,
            'packages' => $allPackages,
        ];

        $securityDir = $this->getSecurityDirectory();
        if (! is_dir($securityDir) && ! mkdir($securityDir, 0750, true) && ! is_dir($securityDir)) {
            throw new RuntimeException('Gagal membuat direktori penyimpanan laporan keamanan.');
        }

        $encoded = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false || file_put_contents($this->getAuditReportPath(), $encoded, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menyimpan snapshot hasil audit ke storage/app/private/security/audit_report.json.');
        }

        return $report;
    }

    /**
     * Deteksi binary composer.
     */
    public function detectComposerPath(): ?string
    {
        $finder = new ExecutableFinder;
        $candidates = PHP_OS_FAMILY === 'Windows' ? ['composer.bat', 'composer'] : ['composer'];

        foreach ($candidates as $name) {
            $found = $finder->find($name);
            if ($found && is_file($found)) {
                return $found;
            }
        }

        $fallbacks = [
            'C:\\xampp\\php\\composer.bat',
            'C:\\ProgramData\\ComposerSetup\\bin\\composer.bat',
            '/usr/local/bin/composer',
            '/usr/bin/composer',
        ];

        foreach ($fallbacks as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Deteksi binary npm (memprioritaskan npm.cmd pada Windows untuk menghindari blokir npm.ps1).
     */
    public function detectNpmPath(): ?string
    {
        $finder = new ExecutableFinder;
        $candidates = PHP_OS_FAMILY === 'Windows' ? ['npm.cmd', 'npm'] : ['npm'];

        foreach ($candidates as $name) {
            $found = $finder->find($name);
            if ($found && is_file($found)) {
                return $found;
            }
        }

        $fallbacks = [
            'C:\\Program Files\\nodejs\\npm.cmd',
            'C:\\Program Files (x86)\\nodejs\\npm.cmd',
            '/usr/local/bin/npm',
            '/usr/bin/npm',
        ];

        foreach ($fallbacks as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function buildAuditProcessEnvironment(): array
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return [];
        }

        $env = $this->backupRunner->buildProcessEnvironment();

        // Teruskan variabel profil Windows agar composer/npm/node dapat membaca cache & config
        foreach (['USERPROFILE', 'APPDATA', 'LOCALAPPDATA', 'HOMEDRIVE', 'HOMEPATH', 'COMPOSER_HOME', 'ProgramFiles', 'ProgramFiles(x86)'] as $key) {
            $value = getenv($key);
            if ($value === false || $value === '') {
                $value = $_SERVER[$key] ?? $_ENV[$key] ?? '';
            }
            if (is_string($value) && $value !== '') {
                $env[$key] = $value;
            }
        }

        // Pastikan direktori php.exe (PHP_BINARY) selalu ada di PATH agar composer.bat bisa memanggil php
        $phpDir = dirname(PHP_BINARY);
        if ($phpDir !== '' && is_dir($phpDir)) {
            $currentPath = (string) ($env['PATH'] ?? '');
            if ($currentPath === '' || stripos($currentPath, $phpDir) === false) {
                $env['PATH'] = $phpDir.($currentPath !== '' ? ';'.$currentPath : '');
            }
        }

        return $env;
    }

    private function runComposerAudit(): array
    {
        $binary = $this->detectComposerPath();
        if ($binary === null) {
            return $this->buildAuditErrorResult(
                'composer',
                'composer audit --format=json --no-interaction',
                'Executable composer tidak ditemukan di PATH maupun lokasi standar.'
            );
        }

        if (! is_file(base_path('composer.lock'))) {
            return $this->buildAuditErrorResult(
                'composer',
                'composer audit --format=json --no-interaction',
                'File composer.lock tidak ditemukan di direktori proyek.'
            );
        }

        $process = new Process(
            [$binary, 'audit', '--format=json', '--no-interaction'],
            base_path(),
            $this->buildAuditProcessEnvironment(),
            null,
            120
        );

        try {
            $process->run();
        } catch (\Throwable $e) {
            return $this->buildAuditErrorResult(
                'composer',
                'composer audit --format=json --no-interaction',
                $this->sanitizeOutput($e->getMessage())
            );
        }

        return $this->parseComposerAuditOutput(
            $process->getOutput(),
            $process->getErrorOutput(),
            $process->getExitCode()
        );
    }

    private function runNpmAudit(): array
    {
        $binary = $this->detectNpmPath();
        if ($binary === null) {
            return $this->buildAuditErrorResult(
                'npm',
                'npm.cmd audit --json',
                'Executable npm.cmd tidak ditemukan di PATH maupun C:\\Program Files\\nodejs\\npm.cmd.'
            );
        }

        if (! is_file(base_path('package-lock.json'))) {
            return $this->buildAuditErrorResult(
                'npm',
                'npm.cmd audit --json',
                'File package-lock.json tidak ditemukan di direktori proyek.'
            );
        }

        $command = str_ends_with(strtolower($binary), '.cmd')
            ? ['cmd', '/c', $binary, 'audit', '--json']
            : [$binary, 'audit', '--json'];

        $process = new Process($command, base_path(), $this->buildAuditProcessEnvironment(), null, 120);

        try {
            $process->run();
        } catch (\Throwable $e) {
            return $this->buildAuditErrorResult(
                'npm',
                'npm.cmd audit --json',
                $this->sanitizeOutput($e->getMessage())
            );
        }

        return $this->parseNpmAuditOutput(
            $process->getOutput(),
            $process->getErrorOutput(),
            $process->getExitCode()
        );
    }

    /**
     * Parsing output JSON asli `composer audit --format=json --no-interaction`.
     */
    public function parseComposerAuditOutput(string $stdout, string $stderr = '', ?int $exitCode = null): array
    {
        $command = 'composer audit --format=json --no-interaction';
        $trimmed = trim($stdout);
        $decoded = $trimmed !== '' ? json_decode($trimmed, true) : null;

        if (! is_array($decoded) || ! array_key_exists('advisories', $decoded) || ! is_array($decoded['advisories'])) {
            $rawError = trim($stderr !== '' ? $stderr : $stdout);
            $message = $rawError !== ''
                ? $this->sanitizeOutput($rawError)
                : 'Gagal menjalankan composer audit (kode keluar '.($exitCode ?? 'unknown').').';

            return $this->buildAuditErrorResult('composer', $command, $message);
        }

        $counts = [
            'critical' => 0,
            'high' => 0,
            'moderate' => 0,
            'low' => 0,
            'informational' => 0,
            'total' => 0,
        ];
        $packages = [];

        foreach ($decoded['advisories'] as $packageName => $advisories) {
            if (! is_array($advisories)) {
                continue;
            }

            foreach ($advisories as $advisory) {
                if (! is_array($advisory)) {
                    continue;
                }

                $rawSeverity = strtolower((string) ($advisory['severity'] ?? 'informational'));
                $normalized = $this->normalizeAuditSeverity($rawSeverity);

                $counts[$normalized]++;
                $counts['total']++;

                $packages[] = [
                    'ecosystem' => 'Composer',
                    'package' => (string) ($advisory['packageName'] ?? $packageName),
                    'severity' => $normalized,
                    'severity_label' => ucfirst($normalized),
                    'title' => (string) ($advisory['title'] ?? 'Advisory keamanan'),
                    'cve' => (string) ($advisory['cve'] ?: ($advisory['advisoryId'] ?? '-')),
                    'affected_versions' => (string) ($advisory['affectedVersions'] ?? '-'),
                    'link' => isset($advisory['link']) ? (string) $advisory['link'] : null,
                ];
            }
        }

        $abandoned = [];
        if (isset($decoded['abandoned']) && is_array($decoded['abandoned'])) {
            foreach ($decoded['abandoned'] as $pkg => $replacement) {
                $abandoned[] = [
                    'package' => (string) $pkg,
                    'replacement' => is_string($replacement) && $replacement !== '' ? $replacement : null,
                ];
            }
        }

        return [
            'tool' => 'composer',
            'command' => $command,
            'status' => $counts['total'] > 0 ? 'vulnerable' : 'clean',
            'error' => null,
            'counts' => $counts,
            'packages' => $packages,
            'abandoned' => $abandoned,
        ];
    }

    /**
     * Parsing output JSON asli `npm.cmd audit --json`.
     */
    public function parseNpmAuditOutput(string $stdout, string $stderr = '', ?int $exitCode = null): array
    {
        $command = 'npm.cmd audit --json';
        $trimmed = trim($stdout);
        $decoded = $trimmed !== '' ? json_decode($trimmed, true) : null;

        if (! is_array($decoded)) {
            $rawError = trim($stderr !== '' ? $stderr : $stdout);
            $message = $rawError !== ''
                ? $this->sanitizeOutput($rawError)
                : 'Gagal menjalankan npm audit (kode keluar '.($exitCode ?? 'unknown').').';

            return $this->buildAuditErrorResult('npm', $command, $message);
        }

        if (isset($decoded['error']) && is_array($decoded['error'])) {
            $summary = (string) ($decoded['error']['summary'] ?? 'npm audit mengembalikan error.');
            $detail = (string) ($decoded['error']['detail'] ?? '');
            $message = trim($summary.($detail !== '' ? ' '.$detail : ''));

            return $this->buildAuditErrorResult('npm', $command, $this->sanitizeOutput($message));
        }

        if (! array_key_exists('vulnerabilities', $decoded) || ! isset($decoded['metadata']['vulnerabilities'])) {
            $rawError = trim($stderr);
            $message = $rawError !== ''
                ? $this->sanitizeOutput($rawError)
                : 'Format output npm audit tidak dikenali.';

            return $this->buildAuditErrorResult('npm', $command, $message);
        }

        $metaVulns = (array) $decoded['metadata']['vulnerabilities'];
        $counts = [
            'critical' => (int) ($metaVulns['critical'] ?? 0),
            'high' => (int) ($metaVulns['high'] ?? 0),
            'moderate' => (int) ($metaVulns['moderate'] ?? ($metaVulns['medium'] ?? 0)),
            'low' => (int) ($metaVulns['low'] ?? 0),
            'informational' => (int) ($metaVulns['info'] ?? ($metaVulns['informational'] ?? 0)),
            'total' => (int) ($metaVulns['total'] ?? 0),
        ];

        if ($counts['total'] === 0) {
            $counts['total'] = $counts['critical'] + $counts['high'] + $counts['moderate'] + $counts['low'] + $counts['informational'];
        }

        $packages = [];
        foreach ((array) $decoded['vulnerabilities'] as $packageName => $vulnData) {
            if (! is_array($vulnData)) {
                continue;
            }

            $normalized = $this->normalizeAuditSeverity(strtolower((string) ($vulnData['severity'] ?? 'informational')));
            $titles = [];
            $links = [];
            $viaRefs = [];

            foreach ((array) ($vulnData['via'] ?? []) as $viaItem) {
                if (is_array($viaItem)) {
                    if (! empty($viaItem['title'])) {
                        $titles[] = (string) $viaItem['title'];
                    }
                    if (! empty($viaItem['url'])) {
                        $links[] = (string) $viaItem['url'];
                    }
                } elseif (is_string($viaItem)) {
                    $viaRefs[] = $viaItem;
                }
            }

            $title = $titles !== []
                ? implode('; ', array_unique($titles))
                : ($viaRefs !== [] ? 'Bergantung pada paket rentan: '.implode(', ', array_unique($viaRefs)) : 'Kerentanan dependensi NPM');

            $packages[] = [
                'ecosystem' => 'NPM',
                'package' => (string) ($vulnData['name'] ?? $packageName),
                'severity' => $normalized,
                'severity_label' => ucfirst($normalized),
                'title' => $title,
                'cve' => '-',
                'affected_versions' => (string) ($vulnData['range'] ?? '*'),
                'link' => $links[0] ?? null,
            ];
        }

        return [
            'tool' => 'npm',
            'command' => $command,
            'status' => $counts['total'] > 0 ? 'vulnerable' : 'clean',
            'error' => null,
            'counts' => $counts,
            'packages' => $packages,
        ];
    }

    private function buildAuditErrorResult(string $tool, string $command, string $errorMessage): array
    {
        return [
            'tool' => $tool,
            'command' => $command,
            'status' => 'error',
            'error' => $errorMessage,
            'counts' => null,
            'packages' => [],
        ];
    }

    private function normalizeAuditSeverity(string $severity): string
    {
        return match (strtolower(trim($severity))) {
            'critical' => 'critical',
            'high' => 'high',
            'moderate', 'medium' => 'moderate',
            'low' => 'low',
            default => 'informational',
        };
    }

    private function sanitizeOutput(string $text): string
    {
        return $this->sanitizeSensitiveText(
            $text,
            (string) config('database.connections.mysql.password', '')
        );
    }

    /**
     * Memeriksa konfigurasi middleware SecurityHeaders (tanpa mengubah file apa pun)
     * dan membaca header HTTP aktual yang dikirim oleh respons aplikasi.
     */
    public function inspectSecurityHeaders(): array
    {
        $middlewarePath = app_path('Http'.DIRECTORY_SEPARATOR.'Middleware'.DIRECTORY_SEPARATOR.'SecurityHeaders.php');
        $bootstrapPath = base_path('bootstrap'.DIRECTORY_SEPARATOR.'app.php');

        $middlewareFileExists = is_file($middlewarePath);
        $middlewareClassExists = class_exists(SecurityHeaders::class);

        $bootstrapSource = is_file($bootstrapPath) ? (string) @file_get_contents($bootstrapPath) : '';
        $registeredInBootstrapFile = $bootstrapSource !== ''
            && str_contains($bootstrapSource, 'SecurityHeaders::class')
            && str_contains($bootstrapSource, 'append(');

        $kernel = app(Kernel::class);
        $registeredInKernel = method_exists($kernel, 'hasMiddleware')
            ? (bool) $kernel->hasMiddleware(SecurityHeaders::class)
            : $registeredInBootstrapFile;

        $httpStatus = null;
        $httpError = null;
        $responseHeaders = null;

        $previousRequest = app()->bound('request') ? app('request') : null;

        try {
            $subRequest = Request::create('/up', 'GET');
            $subResponse = $kernel->handle($subRequest);
            $httpStatus = $subResponse->getStatusCode();
            $responseHeaders = $subResponse->headers;
        } catch (\Throwable $e) {
            $httpError = $this->sanitizeOutput($e->getMessage());
        } finally {
            if ($previousRequest !== null) {
                app()->instance('request', $previousRequest);
            }
        }

        $targetHeaders = [
            'X-Content-Type-Options' => 'Mencegah browser menebak MIME type di luar Content-Type resmi.',
            'X-Frame-Options' => 'Mencegah serangan Clickjacking lewat pembatasan iframe.',
            'Referrer-Policy' => 'Membatasi kebocoran informasi URL perujuk ke situs eksternal.',
            'Permissions-Policy' => 'Mengontrol izin akses fitur perangkat keras (kamera, mikrofon, geolokasi).',
            'Content-Security-Policy' => 'Membatasi sumber eksekusi skrip, gaya, dan media untuk mencegah XSS.',
            'Strict-Transport-Security' => 'Memaksa browser selalu menggunakan HTTPS (HSTS) di lingkungan TLS.',
        ];

        $items = [];
        $activeCount = 0;

        foreach ($targetHeaders as $headerName => $description) {
            $actualValue = $responseHeaders ? $responseHeaders->get($headerName) : null;
            $isActive = is_string($actualValue) && trim($actualValue) !== '';
            $reportOnlyValue = null;

            if ($headerName === 'Content-Security-Policy' && ! $isActive && $responseHeaders) {
                $ro = $responseHeaders->get('Content-Security-Policy-Report-Only');
                if (is_string($ro) && trim($ro) !== '') {
                    $reportOnlyValue = $ro;
                }
            }

            if ($isActive) {
                $activeCount++;
            }

            $items[] = [
                'name' => $headerName,
                'value' => $isActive ? $actualValue : null,
                'report_only_value' => $reportOnlyValue,
                'is_active' => $isActive,
                'status_label' => $responseHeaders === null
                    ? 'Gagal Diperiksa'
                    : ($isActive ? 'Aktif' : 'Belum Aktif'),
                'description' => $description,
            ];
        }

        return [
            'checked_at_formatted' => now('Asia/Jakarta')->format('d M Y, H:i:s').' WIB',
            'inspected_endpoint' => 'GET /up',
            'http_status' => $httpStatus,
            'http_error' => $httpError,
            'middleware_file_exists' => $middlewareFileExists,
            'middleware_class_exists' => $middlewareClassExists,
            'registered_in_bootstrap' => $registeredInBootstrapFile,
            'registered_in_kernel' => $registeredInKernel,
            'active_count' => $activeCount,
            'total_checked' => count($items),
            'headers' => $items,
        ];
    }
}
