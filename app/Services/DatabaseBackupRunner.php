<?php

namespace App\Services;

use PDO;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class DatabaseBackupRunner
{
    private const PROCESS_TIMEOUT_SECONDS = 300;

    /**
     * Memeriksa apakah PHP di server mengizinkan proc_open (sering dinonaktifkan di shared hosting).
     */
    public static function canSpawnProcess(): bool
    {
        if (! \function_exists('proc_open') || ! \function_exists('proc_get_status') || ! \function_exists('proc_close')) {
            return false;
        }

        $disabled = array_map(
            static fn (string $fn): string => strtolower(trim($fn)),
            explode(',', (string) ini_get('disable_functions'))
        );

        return ! in_array('proc_open', $disabled, true);
    }

    /**
     * Menjalankan mysqldump ke file output menggunakan array argumen Symfony Process
     * (tanpa shell redirect), --result-file, serta file kredensial sementara
     * (--defaults-extra-file) bila kata sandi tidak kosong.
     * Otomatis fallback ke PDO streaming dump bila proc_open/mysqldump tidak tersedia.
     */
    public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
    {
        $this->raiseExecutionTimeLimit();

        $binary = $this->normalizeBinaryPath($binaryPath);
        if (! self::canSpawnProcess() || $binary === '' || $binary === 'pdo' || ! @is_file($binary)) {
            if (extension_loaded('pdo_mysql')) {
                $this->dumpViaPdo($dbConfig, $outputSqlPath);

                return;
            }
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

            if (! $process->isSuccessful()) {
                $error = $this->sanitizeSensitiveText(
                    trim($process->getErrorOutput() ?: $process->getOutput()),
                    $password,
                    $username,
                    $host
                );
                throw new RuntimeException(
                    'Proses mysqldump gagal dijalankan (exit code '.$process->getExitCode().'): '.($error !== '' ? $error : 'tanpa pesan error')
                );
            }
        } catch (ProcessTimedOutException $e) {
            throw new RuntimeException(
                'Proses backup melebihi batas waktu ('.self::PROCESS_TIMEOUT_SECONDS.' detik).',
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
     * Otomatis mensterilkan DEFINER/kolasi tidak portabel dan fallback ke PDO bila proc_open/mysql CLI tidak tersedia.
     */
    public function restore(array $dbConfig, string $binaryPath, string $inputSqlPath): void
    {
        $this->raiseExecutionTimeLimit();

        $sanitizedTempPath = $this->prepareSanitizedSqlCopy($inputSqlPath);
        $sourcePath = $sanitizedTempPath ?? $inputSqlPath;

        try {
            $binary = $this->normalizeBinaryPath($binaryPath);
            if (! self::canSpawnProcess() || $binary === '' || $binary === 'pdo' || ! @is_file($binary)) {
                if (extension_loaded('pdo_mysql')) {
                    $this->restoreViaPdo($dbConfig, $sourcePath);

                    return;
                }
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
            $stream = @fopen($sourcePath, 'rb');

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
                    $command[] = '--defaults-extra-file='.$this->normalizeOptionPath($defaultsFile);
                } catch (\Throwable $e) {
                    @fclose($stream);
                    throw $e;
                }
            } else {
                $command[] = '--host='.$host;
                $command[] = '--port='.$port;
                if ($socket !== '') {
                    $command[] = '--socket='.$socket;
                }
                if ($username !== '') {
                    $command[] = '--user='.$username;
                }
            }

            $command[] = '--default-character-set=utf8mb4';
            $command[] = $database;

            $process = new Process($command, base_path(), $env, $stream, self::PROCESS_TIMEOUT_SECONDS);

            try {
                $process->run();

                if (! $process->isSuccessful()) {
                    $error = $this->sanitizeSensitiveText(
                        trim($process->getErrorOutput() ?: $process->getOutput()),
                        $password,
                        $username,
                        $host
                    );
                    throw new RuntimeException(
                        'Proses restore mysql gagal dijalankan (exit code '.$process->getExitCode().'): '.($error !== '' ? $error : 'tanpa pesan error')
                    );
                }
            } catch (ProcessTimedOutException $e) {
                throw new RuntimeException(
                    'Proses restore melebihi batas waktu ('.self::PROCESS_TIMEOUT_SECONDS.' detik).',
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
        } finally {
            if ($sanitizedTempPath !== null && is_file($sanitizedTempPath)) {
                @unlink($sanitizedTempPath);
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
        $versionOutput = ($binary !== '' && @is_file($binary)) ? $this->readClientVersion($binary, $env) : '';
        $isMariaDb = $versionOutput !== '' && stripos($versionOutput, 'mariadb') !== false;
        $isMysql8Plus = ! $isMariaDb && preg_match('/\b(?:Ver\s+|Distrib\s+)(?:8|9)\.\d+/i', $versionOutput) === 1;

        $command = [$binary];

        if ($defaultsFile !== null && $defaultsFile !== '') {
            $command[] = '--defaults-extra-file='.$this->normalizeOptionPath($defaultsFile);
        } else {
            $command[] = '--host='.$host;
            $command[] = '--port='.$port;
            if ($socket !== '') {
                $command[] = '--socket='.$socket;
            }
            if ($username !== '') {
                $command[] = '--user='.$username;
            }
        }

        // Aktifkan --column-statistics=0 hanya pada mysqldump MySQL 8+ agar kompatibel dengan server MariaDB/5.7.
        if ($isMysql8Plus) {
            $command[] = '--column-statistics=0';
        }
        $command[] = '--single-transaction';
        $command[] = '--routines';
        $command[] = '--triggers';
        $command[] = '--default-character-set=utf8mb4';

        foreach ($ignoreTables as $table) {
            if (is_string($table) && $table !== '' && $database !== '') {
                $command[] = '--ignore-table='.$database.'.'.$table;
            }
        }

        $command[] = '--result-file='.$this->normalizeNativePath($outputSqlPath);
        $command[] = $database;

        return $command;
    }

    /**
     * Mendeteksi apakah binary mysqldump adalah MariaDB melalui keluaran --version.
     *
     * @param  array<string, string>  $env
     */
    public function isMariaDbClient(string $binaryPath, array $env = []): bool
    {
        if (! self::canSpawnProcess()) {
            return false;
        }

        return stripos($this->readClientVersion($binaryPath, $env), 'mariadb') !== false;
    }

    /**
     * @param  array<string, string>  $env
     */
    private function readClientVersion(string $binaryPath, array $env = []): string
    {
        if (! self::canSpawnProcess()) {
            return '';
        }

        try {
            $process = new Process([$binaryPath, '--version'], base_path(), $env ?: $this->buildProcessEnvironment(), null, 10);
            $process->run();

            return trim($process->getOutput().' '.$process->getErrorOutput());
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Membuat salinan SQL sementara dengan menghilangkan DEFINER, GTID_PURGED, dan kolasi MySQL 8
     * yang sering ditolak oleh shared hosting cPanel tanpa hak SUPER/SET_USER_ID.
     */
    private function prepareSanitizedSqlCopy(string $inputSqlPath): ?string
    {
        $in = @fopen($inputSqlPath, 'rb');
        if ($in === false) {
            return null;
        }

        $dir = dirname($inputSqlPath);
        $tempPath = (is_dir($dir) && is_writable($dir) ? $dir : sys_get_temp_dir())
            .DIRECTORY_SEPARATOR.'.tmp_restore_'.bin2hex(random_bytes(8)).'.sql';
        $out = @fopen($tempPath, 'wb');
        if ($out === false) {
            @fclose($in);

            return null;
        }

        try {
            while (($line = fgets($in)) !== false) {
                $trimmed = ltrim($line);
                if (
                    preg_match('/^SET\s+@@GLOBAL\.GTID_PURGED\b/i', $trimmed) ||
                    preg_match('/^\/\*\!\d*\s*SET\s+@@(?:GLOBAL\.)?GTID_PURGED\b/i', $trimmed)
                ) {
                    continue;
                }

                // Jangan sentuh baris INSERT/REPLACE agar string data user tidak pernah diubah.
                if (! preg_match('/^(?:INSERT|REPLACE)\s+(?:IGNORE\s+)?INTO\b/i', $trimmed)) {
                    $line = preg_replace('/\bDEFINER\s*=\s*(?:`[^`]+`|\'[^\']+\'|[A-Za-z0-9_.$%-]+)@(?:`[^`]+`|\'[^\']+\'|[A-Za-z0-9_.$%-]+)\s*/i', '', $line) ?? $line;
                    $line = preg_replace('/\/\*\!\d*\s*\*\/;?\s*/', '', $line) ?? $line;
                    $line = str_replace('utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci', $line);
                    if (trim($line) === '') {
                        continue;
                    }
                }

                if (@fwrite($out, $line) === false) {
                    throw new RuntimeException('Gagal menulis file sementara proses restore.');
                }
            }
        } catch (\Throwable $e) {
            @fclose($in);
            @fclose($out);
            @unlink($tempPath);

            throw $e;
        }

        @fclose($in);
        @fclose($out);

        return $tempPath;
    }

    /**
     * Fallback backup streaming via PDO MySQL/MariaDB saat proc_open atau mysqldump tidak tersedia.
     */
    private function dumpViaPdo(array $dbConfig, string $outputSqlPath): void
    {
        $pdo = $this->createPdoConnection($dbConfig);
        $handle = @fopen($outputSqlPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Folder backup tidak dapat ditulis.');
        }

        $database = (string) ($dbConfig['database'] ?? '');
        $ignoreTables = array_flip(is_array($dbConfig['ignore_tables'] ?? null) ? $dbConfig['ignore_tables'] : []);

        try {
            $serverVer = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            $headerKind = stripos($serverVer, 'mariadb') !== false ? 'MariaDB dump' : 'MySQL dump';
            fwrite($handle, "-- {$headerKind} (PDO Fallback)\n");
            fwrite($handle, "-- Database: `{$database}` | Server: {$serverVer}\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tablesStmt = $pdo->query('SHOW FULL TABLES');
            $tables = $tablesStmt ? $tablesStmt->fetchAll(PDO::FETCH_NUM) : [];

            $views = [];
            foreach ($tables as [$tableName, $tableType]) {
                if (isset($ignoreTables[$tableName])) {
                    continue;
                }
                if (strtoupper((string) $tableType) === 'VIEW') {
                    $views[] = $tableName;

                    continue;
                }

                $quotedTable = $this->quoteIdentifier($tableName);
                $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")?->fetch(PDO::FETCH_NUM);
                if (! $createRow || empty($createRow[1])) {
                    continue;
                }

                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                $createSql = str_replace('utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci', (string) $createRow[1]);
                fwrite($handle, $createSql.";\n\n");

                $rowsStmt = $pdo->query("SELECT * FROM {$quotedTable}");
                if (! $rowsStmt) {
                    continue;
                }

                $colCount = $rowsStmt->columnCount();
                $columns = [];
                for ($i = 0; $i < $colCount; $i++) {
                    $meta = $rowsStmt->getColumnMeta($i);
                    $columns[] = $this->quoteIdentifier((string) ($meta['name'] ?? "col_{$i}"));
                }
                $colList = implode(', ', $columns);

                $batch = [];
                while ($row = $rowsStmt->fetch(PDO::FETCH_NUM)) {
                    $vals = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    $batch[] = '('.implode(',', $vals).')';

                    if (count($batch) >= 100) {
                        fwrite($handle, "INSERT INTO {$quotedTable} ({$colList}) VALUES ".implode(',', $batch).";\n");
                        $batch = [];
                    }
                }
                if ($batch !== []) {
                    fwrite($handle, "INSERT INTO {$quotedTable} ({$colList}) VALUES ".implode(',', $batch).";\n");
                }
                fwrite($handle, "\n");
            }

            foreach ($views as $viewName) {
                $quotedView = $this->quoteIdentifier($viewName);
                $createRow = $pdo->query("SHOW CREATE VIEW {$quotedView}")?->fetch(PDO::FETCH_NUM);
                if ($createRow && ! empty($createRow[1])) {
                    $viewSql = preg_replace('/\bDEFINER\s*=\s*(?:`[^`]+`|\'[^\']+\'|[A-Za-z0-9_.$%-]+)@(?:`[^`]+`|\'[^\']+\'|[A-Za-z0-9_.$%-]+)\s*/i', '', (string) $createRow[1]) ?? (string) $createRow[1];
                    fwrite($handle, "DROP VIEW IF EXISTS {$quotedView};\n{$viewSql};\n\n");
                }
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            @fclose($handle);
        }
    }

    /**
     * Fallback restore streaming via PDO MySQL/MariaDB saat proc_open atau mysql client tidak tersedia.
     */
    private function restoreViaPdo(array $dbConfig, string $inputSqlPath): void
    {
        $pdo = $this->createPdoConnection($dbConfig);
        $handle = @fopen($inputSqlPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file backup SQL untuk proses restore.');
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

        $buffer = '';
        $delimiter = ';';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inBlockComment = false;
        $isFirstLine = true;

        try {
            while (($line = fgets($handle)) !== false) {
                if ($isFirstLine) {
                    $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
                    $isFirstLine = false;
                }

                // Cek directive DELIMITER (khusus client mysql) saat berada di luar string/komentar/buffer
                if (! $inSingle && ! $inDouble && ! $inBacktick && ! $inBlockComment && trim($buffer) === '') {
                    $trimmedLine = ltrim($line);
                    if (preg_match('/^DELIMITER\s+(\S+)/i', $trimmedLine, $dm)) {
                        $delimiter = $dm[1];
                        continue;
                    }
                }

                $len = strlen($line);
                for ($i = 0; $i < $len; $i++) {
                    $ch = $line[$i];
                    $next = $i + 1 < $len ? $line[$i + 1] : '';

                    if ($inBlockComment) {
                        if ($ch === '*' && $next === '/') {
                            $buffer .= ' ';
                            $i++;
                            $inBlockComment = false;
                        }
                        continue;
                    }

                    if ($inSingle) {
                        $buffer .= $ch;
                        if ($ch === '\\') {
                            if ($i + 1 < $len) {
                                $buffer .= $line[++$i];
                            }
                            continue;
                        }
                        if ($ch === "'") {
                            if ($next === "'") {
                                $buffer .= "'";
                                $i++;
                            } else {
                                $inSingle = false;
                            }
                        }
                        continue;
                    }

                    if ($inDouble) {
                        $buffer .= $ch;
                        if ($ch === '\\') {
                            if ($i + 1 < $len) {
                                $buffer .= $line[++$i];
                            }
                            continue;
                        }
                        if ($ch === '"') {
                            if ($next === '"') {
                                $buffer .= '"';
                                $i++;
                            } else {
                                $inDouble = false;
                            }
                        }
                        continue;
                    }

                    if ($inBacktick) {
                        $buffer .= $ch;
                        if ($ch === '`') {
                            if ($next === '`') {
                                $buffer .= '`';
                                $i++;
                            } else {
                                $inBacktick = false;
                            }
                        }
                        continue;
                    }

                    // Abaikan komentar baris (-- ... atau # ...) di luar string
                    if ($ch === '#' || ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($line[$i + 2])))) {
                        break;
                    }

                    if ($ch === '/' && $next === '*') {
                        if ($i + 2 < $len && $line[$i + 2] === '!') {
                            $buffer .= '/*';
                            $i++;
                        } else {
                            $i++;
                            $inBlockComment = true;
                        }
                        continue;
                    }

                    if ($ch === "'") {
                        $inSingle = true;
                        $buffer .= $ch;
                        continue;
                    }
                    if ($ch === '"') {
                        $inDouble = true;
                        $buffer .= $ch;
                        continue;
                    }
                    if ($ch === '`') {
                        $inBacktick = true;
                        $buffer .= $ch;
                        continue;
                    }

                    $delimLen = strlen($delimiter);
                    if ($delimLen > 0 && substr($line, $i, $delimLen) === $delimiter) {
                        $stmt = trim($buffer);
                        $buffer = '';
                        $i += $delimLen - 1;
                        if ($stmt !== '') {
                            $pdo->exec($stmt);
                        }
                        continue;
                    }

                    $buffer .= $ch;
                }
            }

            $tail = trim($buffer);
            if ($tail !== '') {
                $pdo->exec($tail);
            }
        } finally {
            @fclose($handle);
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            } catch (\Throwable) {
            }
        }
    }

    private function createPdoConnection(array $dbConfig): PDO
    {
        $host = trim((string) ($dbConfig['host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $port = (int) ($dbConfig['port'] ?? 3306);
        $port = $port > 0 ? $port : 3306;
        $socket = trim((string) ($dbConfig['unix_socket'] ?? ''));
        $database = (string) ($dbConfig['database'] ?? '');
        $username = (string) ($dbConfig['username'] ?? '');
        $password = (string) ($dbConfig['password'] ?? '');

        $dsn = $socket !== ''
            ? "mysql:unix_socket={$socket};dbname={$database};charset=utf8mb4"
            : "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        try {
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Throwable $e) {
            $safeErr = $this->sanitizeSensitiveText($e->getMessage(), $password, $username, $host);
            throw new RuntimeException('Tidak dapat terhubung ke database: '.$safeErr, 0, $e);
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    /**
     * Memastikan variabel lingkungan sistem Windows (khususnya SystemRoot untuk Winsock)
     * tetap diteruskan ke subprocess saat dijalankan dari web SAPI (cli-server/Apache)
     * yang konfigurasi php.ini variables_order-nya tidak menyertakan E.
     *
     * @return array<string, string>
     */
    public function buildProcessEnvironment(): array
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

        if (! isset($env['SystemRoot'])) {
            $env['SystemRoot'] = $env['windir'] ?? 'C:\\Windows';
        }
        if (! isset($env['windir'])) {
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
            .DIRECTORY_SEPARATOR
            .'.tmp_mycnf_'.bin2hex(random_bytes(8)).'.cnf';

        $escape = static fn (string $val): string => str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $val);

        $lines = [
            '[client]',
            'host="'.$escape($host).'"',
            'port='.($port > 0 ? $port : 3306),
        ];
        if ($socket !== '') {
            $lines[] = 'socket="'.$escape($socket).'"';
        }
        if ($username !== '') {
            $lines[] = 'user="'.$escape($username).'"';
        }
        if ($password !== '') {
            $lines[] = 'password="'.$escape($password).'"';
        }

        $content = implode("\n", $lines)."\n";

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
