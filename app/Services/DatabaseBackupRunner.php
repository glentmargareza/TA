<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class DatabaseBackupRunner
{
    private const PROCESS_TIMEOUT_SECONDS = 300;

    /**
     * Menjalankan mysqldump ke file output menggunakan array argumen Symfony Process
     * (tanpa shell redirect), --result-file, serta file kredensial sementara
     * (--defaults-extra-file) bila kata sandi tidak kosong.
     */
    public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
    {
        $this->raiseExecutionTimeLimit();

        $binary = $this->normalizeBinaryPath($binaryPath);
        if ($binary === '' || !is_file($binary)) {
            throw new RuntimeException('mysqldump tidak ditemukan.');
        }

        $host = trim((string) ($dbConfig['host'] ?? '127.0.0.1'));
        $host = $host !== '' ? $host : '127.0.0.1';
        $port = (int) ($dbConfig['port'] ?? 3306);
        $port = $port > 0 ? $port : 3306;
        $socket = trim((string) ($dbConfig['unix_socket'] ?? ''));
        $username = (string) ($dbConfig['username'] ?? '');
        $password = (string) ($dbConfig['password'] ?? '');
        $database = (string) ($dbConfig['database'] ?? '');

        $env = $this->buildProcessEnvironment();

        $defaultsFile = null;
        if ($password !== '') {
            $defaultsFile = $this->createTempDefaultsFile(
                $host,
                $port,
                $socket,
                $username,
                $password,
                dirname($outputSqlPath)
            );
        }

        $command = $this->buildDumpCommand($dbConfig, $binary, $outputSqlPath, $defaultsFile);

        $process = new Process($command, base_path(), $env, null, self::PROCESS_TIMEOUT_SECONDS);

        try {
            $process->run();

            if (!$process->isSuccessful()) {
                $error = $this->sanitizeSensitiveText(
                    trim($process->getErrorOutput() ?: $process->getOutput()),
                    $password,
                    $username,
                    $host
                );
                throw new RuntimeException(
                    'Proses mysqldump gagal dijalankan (exit code ' . $process->getExitCode() . '): ' . ($error !== '' ? $error : 'tanpa pesan error')
                );
            }
        } catch (ProcessTimedOutException $e) {
            throw new RuntimeException(
                'Proses backup melebihi batas waktu (' . self::PROCESS_TIMEOUT_SECONDS . ' detik).',
                0,
                $e
            );
        } finally {
            if ($defaultsFile !== null && is_file($defaultsFile)) {
                @unlink($defaultsFile);
            }
        }
    }

    /**
     * Memulihkan database dari file SQL menggunakan klien mysql melalui stream stdin
     * dan file kredensial sementara (--defaults-extra-file) bila kata sandi tidak kosong.
     */
    public function restore(array $dbConfig, string $binaryPath, string $inputSqlPath): void
    {
        $this->raiseExecutionTimeLimit();

        $binary = $this->normalizeBinaryPath($binaryPath);
        if ($binary === '' || !is_file($binary)) {
            throw new RuntimeException('Binary mysql client tidak ditemukan.');
        }

        $host = trim((string) ($dbConfig['host'] ?? '127.0.0.1'));
        $host = $host !== '' ? $host : '127.0.0.1';
        $port = (int) ($dbConfig['port'] ?? 3306);
        $port = $port > 0 ? $port : 3306;
        $socket = trim((string) ($dbConfig['unix_socket'] ?? ''));
        $username = (string) ($dbConfig['username'] ?? '');
        $password = (string) ($dbConfig['password'] ?? '');
        $database = (string) ($dbConfig['database'] ?? '');

        $env = $this->buildProcessEnvironment();
        $defaultsFile = null;
        $stream = @fopen($inputSqlPath, 'rb');

        if ($stream === false) {
            throw new RuntimeException('Gagal membuka file backup SQL untuk proses restore.');
        }

        $command = [$binary];
        if ($password !== '') {
            try {
                $defaultsFile = $this->createTempDefaultsFile(
                    $host,
                    $port,
                    $socket,
                    $username,
                    $password,
                    dirname($inputSqlPath)
                );
                $command[] = '--defaults-extra-file=' . $this->normalizeOptionPath($defaultsFile);
            } catch (\Throwable $e) {
                @fclose($stream);
                throw $e;
            }
        } else {
            $command[] = '--host=' . $host;
            $command[] = '--port=' . $port;
            if ($socket !== '') {
                $command[] = '--socket=' . $socket;
            }
            if ($username !== '') {
                $command[] = '--user=' . $username;
            }
        }

        $command[] = '--default-character-set=utf8mb4';
        $command[] = $database;

        $process = new Process($command, base_path(), $env, $stream, self::PROCESS_TIMEOUT_SECONDS);

        try {
            $process->run();

            if (!$process->isSuccessful()) {
                $error = $this->sanitizeSensitiveText(
                    trim($process->getErrorOutput() ?: $process->getOutput()),
                    $password,
                    $username,
                    $host
                );
                throw new RuntimeException(
                    'Proses restore mysql gagal dijalankan (exit code ' . $process->getExitCode() . '): ' . ($error !== '' ? $error : 'tanpa pesan error')
                );
            }
        } catch (ProcessTimedOutException $e) {
            throw new RuntimeException(
                'Proses restore melebihi batas waktu (' . self::PROCESS_TIMEOUT_SECONDS . ' detik).',
                0,
                $e
            );
        } finally {
            if (is_resource($stream)) {
                @fclose($stream);
            }
            if ($defaultsFile !== null && is_file($defaultsFile)) {
                @unlink($defaultsFile);
            }
        }
    }

    /**
     * Membangun array argumen perintah mysqldump secara aman (termasuk --ignore-table untuk sesi/cache).
     *
     * @return array<int, string>
     */
    public function buildDumpCommand(array $dbConfig, string $binaryPath, string $outputSqlPath, ?string $defaultsFile = null): array
    {
        $binary = $this->normalizeBinaryPath($binaryPath);
        $host = trim((string) ($dbConfig['host'] ?? '127.0.0.1'));
        $host = $host !== '' ? $host : '127.0.0.1';
        $port = (int) ($dbConfig['port'] ?? 3306);
        $port = $port > 0 ? $port : 3306;
        $socket = trim((string) ($dbConfig['unix_socket'] ?? ''));
        $username = (string) ($dbConfig['username'] ?? '');
        $database = (string) ($dbConfig['database'] ?? '');
        $ignoreTables = is_array($dbConfig['ignore_tables'] ?? null) ? $dbConfig['ignore_tables'] : [];

        $env = $this->buildProcessEnvironment();
        $isMariaDb = ($binary !== '' && is_file($binary)) ? $this->isMariaDbClient($binary, $env) : false;

        $command = [$binary];

        if ($defaultsFile !== null && $defaultsFile !== '') {
            $command[] = '--defaults-extra-file=' . $this->normalizeOptionPath($defaultsFile);
        } else {
            $command[] = '--host=' . $host;
            $command[] = '--port=' . $port;
            if ($socket !== '') {
                $command[] = '--socket=' . $socket;
            }
            if ($username !== '') {
                $command[] = '--user=' . $username;
            }
        }

        // Opsi aman umum yang kompatibel dengan MariaDB maupun MySQL;
        // jangan menyertakan --column-statistics=0 atau --set-gtid-purged saat klien MariaDB terdeteksi.
        if (!$isMariaDb) {
            // Gunakan hanya opsi aman umum tanpa flag khusus versi agar portabel di MySQL/MariaDB.
        }
        $command[] = '--single-transaction';
        $command[] = '--routines';
        $command[] = '--triggers';
        $command[] = '--default-character-set=utf8mb4';

        foreach ($ignoreTables as $table) {
            if (is_string($table) && $table !== '' && $database !== '') {
                $command[] = '--ignore-table=' . $database . '.' . $table;
            }
        }

        $command[] = '--result-file=' . $this->normalizeNativePath($outputSqlPath);
        $command[] = $database;

        return $command;
    }

    /**
     * Mendeteksi apakah binary mysqldump adalah MariaDB melalui keluaran --version.
     *
     * @param array<string, string> $env
     */
    public function isMariaDbClient(string $binaryPath, array $env = []): bool
    {
        try {
            $process = new Process([$binaryPath, '--version'], base_path(), $env ?: $this->buildProcessEnvironment(), null, 10);
            $process->run();
            $output = trim($process->getOutput() . ' ' . $process->getErrorOutput());

            return stripos($output, 'mariadb') !== false;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Memastikan variabel lingkungan sistem Windows (khususnya SystemRoot untuk Winsock)
     * tetap diteruskan ke subprocess saat dijalankan dari web SAPI (cli-server/Apache)
     * yang konfigurasi php.ini variables_order-nya tidak menyertakan E.
     *
     * @return array<string, string>
     */
    private function buildProcessEnvironment(): array
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return [];
        }

        $env = [];
        $candidates = [
            'SystemRoot' => ['SystemRoot', 'SYSTEMROOT'],
            'windir' => ['windir', 'WINDIR'],
            'ComSpec' => ['ComSpec', 'COMSPEC'],
            'PATH' => ['PATH', 'Path'],
            'TEMP' => ['TEMP', 'TMP'],
            'TMP' => ['TMP', 'TEMP'],
            'SystemDrive' => ['SystemDrive', 'SYSTEMDRIVE'],
            'PATHEXT' => ['PATHEXT'],
        ];

        foreach ($candidates as $targetKey => $lookupKeys) {
            foreach ($lookupKeys as $lookupKey) {
                $value = getenv($lookupKey);
                if ($value === false || $value === '') {
                    $value = $_SERVER[$lookupKey] ?? $_ENV[$lookupKey] ?? '';
                }
                if (is_string($value) && $value !== '') {
                    $env[$targetKey] = $value;
                    break;
                }
            }
        }

        if (!isset($env['SystemRoot'])) {
            $env['SystemRoot'] = $env['windir'] ?? 'C:\\Windows';
        }
        if (!isset($env['windir'])) {
            $env['windir'] = $env['SystemRoot'];
        }

        return $env;
    }

    private function raiseExecutionTimeLimit(): void
    {
        if (\function_exists('set_time_limit')) {
            @set_time_limit(self::PROCESS_TIMEOUT_SECONDS + 60);
        }
    }

    private function normalizeBinaryPath(string $binaryPath): string
    {
        $clean = trim($binaryPath, " \t\n\r\0\x0B\"'");

        return $this->normalizeNativePath($clean);
    }

    private function normalizeNativePath(string $path): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return str_replace('/', '\\', $path);
        }

        return str_replace('\\', '/', $path);
    }

    private function normalizeOptionPath(string $path): string
    {
        // Format garis miring maju (/) aman di Windows maupun Unix untuk opsi --defaults-extra-file=
        return str_replace('\\', '/', $path);
    }

    private function createTempDefaultsFile(
        string $host,
        int $port,
        string $socket,
        string $username,
        string $password,
        string $preferredDir
    ): string {
        $dir = is_dir($preferredDir) && is_writable($preferredDir) ? $preferredDir : sys_get_temp_dir();
        $tempFile = rtrim($this->normalizeNativePath($dir), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . '.tmp_mycnf_' . bin2hex(random_bytes(8)) . '.cnf';

        $escape = static fn (string $val): string => str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $val);

        $lines = [
            '[client]',
            'host="' . $escape($host) . '"',
            'port=' . ($port > 0 ? $port : 3306),
        ];
        if ($socket !== '') {
            $lines[] = 'socket="' . $escape($socket) . '"';
        }
        if ($username !== '') {
            $lines[] = 'user="' . $escape($username) . '"';
        }
        if ($password !== '') {
            $lines[] = 'password="' . $escape($password) . '"';
        }

        $content = implode("\n", $lines) . "\n";

        if (@file_put_contents($tempFile, $content) === false) {
            @unlink($tempFile);
            throw new RuntimeException('Gagal menulis file konfigurasi kredensial sementara.');
        }

        @chmod($tempFile, 0600);

        return $tempFile;
    }

    private function sanitizeSensitiveText(
        string $text,
        string $dbPassword,
        string $dbUsername = '',
        string $dbHost = ''
    ): string {
        $secrets = array_filter([
            $dbPassword,
            $dbUsername,
            $dbHost,
            (string) config('app.key'),
        ], static fn (string $value): bool => $value !== '');

        return $secrets !== [] ? str_replace($secrets, '[REDACTED]', $text) : $text;
    }
}
