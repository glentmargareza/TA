<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\DatabaseBackupRunner;
use App\Services\SecurityMaintenanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use PDO;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        return User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
    }

    private function getCustomerUser(): User
    {
        return User::where('role', '!=', 'admin')->first() ?? User::factory()->create(['role' => 'customer']);
    }

    public function test_guest_cannot_access_security_management_page(): void
    {
        $response = $this->get('/admin/keamanan');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info');
    }

    public function test_non_admin_cannot_access_security_management_page(): void
    {
        $customer = $this->getCustomerUser();

        $response = $this->actingAs($customer)->get('/admin/keamanan');

        $response->assertStatus(403);
    }

    public function test_non_admin_cannot_create_download_restore_or_delete_backup(): void
    {
        $customer = $this->getCustomerUser();

        $this->actingAs($customer)->post('/admin/keamanan/backup')
            ->assertStatus(403);

        $this->actingAs($customer)->get('/admin/keamanan/backup/sample.sql/download')
            ->assertStatus(403);

        $this->actingAs($customer)->post('/admin/keamanan/backup/sample.sql/restore', [
            'confirmation' => 'RESTORE',
        ])->assertStatus(403);

        $this->actingAs($customer)->delete('/admin/keamanan/backup/sample.sql')
            ->assertStatus(403);
    }

    public function test_admin_can_access_security_management_page_with_all_tabs(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/keamanan');

        $response->assertStatus(200);
        $response->assertSee('Manajemen Keamanan');
        $response->assertSee('Backup Database');
        $response->assertSee('Audit Dependensi');
        $response->assertSee('Security Headers');
        $response->assertDontSee('Security Scan');
        $response->assertSee('storage/app/private/backups/');
        $response->assertSee(route('admin.security'), false);
    }

    public function test_security_page_does_not_expose_app_key_or_db_password(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/keamanan');

        $response->assertStatus(200);
        $appKey = (string) config('app.key');
        if ($appKey !== '') {
            $response->assertDontSee($appKey, false);
        }
        $dbPass = (string) config('database.connections.mysql.password');
        if ($dbPass !== '') {
            $response->assertDontSee($dbPass, false);
        }
    }

    public function test_backup_rejects_non_mysql_or_mariadb_connection(): void
    {
        $service = app(SecurityMaintenanceService::class);
        $originalDefault = config('database.default');

        Config::set('database.default', 'sqlite');

        try {
            $this->expectException(RuntimeException::class);
            $service->createDatabaseBackup();
        } finally {
            Config::set('database.default', $originalDefault);
        }
    }

    public function test_backup_path_traversal_attempts_are_rejected(): void
    {
        $admin = $this->getAdminUser();
        $service = app(SecurityMaintenanceService::class);

        foreach (['../.env', '..\\..\\.env', 'evil/test.sql', '..sql', 'a.php', 'a.b.sql', 'nonexistent.sql'] as $badName) {
            try {
                $service->resolveBackupPath($badName);
                $this->fail("Expected exception for path traversal or invalid extension: {$badName}");
            } catch (\Throwable $e) {
                $this->assertTrue(true);
            }
        }

        foreach (['..%2F.env', 'a.php', '..sql'] as $badUrlSegment) {
            $this->actingAs($admin)->get('/admin/keamanan/backup/'.$badUrlSegment.'/download')->assertStatus(404);
            $this->actingAs($admin)->delete('/admin/keamanan/backup/'.$badUrlSegment)->assertStatus(404);
            $this->actingAs($admin)->post('/admin/keamanan/backup/'.$badUrlSegment.'/restore', [
                'confirmation' => 'RESTORE',
            ])->assertStatus(404);
        }
    }

    public function test_fake_runner_backup_lifecycle_filename_format_listing_download_and_delete(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('AdminSecret!2026'),
        ]);
        $createdFiles = [];

        Carbon::setTestNow(Carbon::create(2026, 12, 15, 14, 30, 5, 'Asia/Jakarta'));

        $fakeRunner = new class extends DatabaseBackupRunner
        {
            public int $dumpCalls = 0;

            public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
            {
                $this->dumpCalls++;
                file_put_contents($outputSqlPath, "-- Fake SQL Dump #{$this->dumpCalls}\nSELECT 1;\n");
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $fakeRunner);
        $service = $this->app->make(SecurityMaintenanceService::class);
        $this->app->instance(SecurityMaintenanceService::class, $service);

        try {
            $dbName = (string) config('database.connections.'.config('database.default').'.database', 'database');
            $safeDb = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '_', $dbName), '_-') ?: 'database';

            // 1. Buat backup pertama (tidak memanggil mysqldump sungguhan)
            $res1 = $this->actingAs($admin)->post('/admin/keamanan/backup');
            $res1->assertRedirect(route('admin.security').'#backup');
            $res1->assertSessionHas('success');

            $expected1 = "backup_{$safeDb}_2026-12-15_14-30-05.sql";
            $createdFiles[] = $expected1;
            $this->assertSame(1, $fakeRunner->dumpCalls);
            $this->assertFileExists($service->resolveBackupPath($expected1));

            // 2. Buat backup kedua pada detik yang sama -> harus mendapat akhiran _2
            $res2 = $this->actingAs($admin)->post('/admin/keamanan/backup');
            $res2->assertRedirect(route('admin.security').'#backup');
            $expected2 = "backup_{$safeDb}_2026-12-15_14-30-05_2.sql";
            $createdFiles[] = $expected2;
            $this->assertSame(2, $fakeRunner->dumpCalls);
            $this->assertFileExists($service->resolveBackupPath($expected2));

            // 3. Daftar muncul di tabel tanpa kolom Lokasi Penyimpanan
            $page = $this->actingAs($admin)->get('/admin/keamanan');
            $page->assertStatus(200);
            $page->assertSee($expected1);
            $page->assertSee($expected2);
            $page->assertSee('Status mysql (restore)');
            $page->assertDontSee('<th class="py-3 px-4">Lokasi Penyimpanan</th>', false);

            // 4. Unduh sebagai attachment dengan header no-store private
            $download = $this->actingAs($admin)->get('/admin/keamanan/backup/'.$expected1.'/download');
            $download->assertStatus(200);
            $disposition = (string) $download->headers->get('content-disposition');
            $this->assertStringContainsString('attachment', $disposition);
            $this->assertStringContainsString($expected1, $disposition);
            $cacheControl = strtolower((string) $download->headers->get('cache-control'));
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('private', $cacheControl);

            // 5. Hapus file backup (wajib password admin)
            $deleteFail = $this->actingAs($admin)->delete('/admin/keamanan/backup/'.$expected2, ['password' => 'wrong']);
            $deleteFail->assertRedirect(route('admin.security').'#backup');
            $deleteFail->assertSessionHas('error');
            $this->assertFileExists($service->getBackupDirectory().DIRECTORY_SEPARATOR.$expected2);

            $delete = $this->actingAs($admin)->delete('/admin/keamanan/backup/'.$expected2, ['password' => 'AdminSecret!2026']);
            $delete->assertRedirect(route('admin.security').'#backup');
            $delete->assertSessionHas('success');
            $this->assertFileDoesNotExist($service->getBackupDirectory().DIRECTORY_SEPARATOR.$expected2);

            // 6. Pastikan log aktivitas tercatat tanpa emoji
            $recentLogs = ActivityLog::latest('id')->take(4)->get();
            $this->assertTrue($recentLogs->contains('title', 'Backup Database Berhasil'));
            $this->assertTrue($recentLogs->contains('title', 'Unduh File Backup Database'));
            $this->assertTrue($recentLogs->contains('title', 'Hapus File Backup Database'));
            foreach ($recentLogs as $log) {
                $this->assertSame(0, preg_match('/\p{Extended_Pictographic}/u', $log->title.' '.$log->message));
            }
        } finally {
            Carbon::setTestNow();
            foreach ($createdFiles as $f) {
                $p = storage_path('app/private/backups/'.$f);
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }

    public function test_backup_create_failure_shows_friendly_error_without_leaking_credentials(): void
    {
        $admin = $this->getAdminUser();

        $failingRunner = new class extends DatabaseBackupRunner
        {
            public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
            {
                throw new RuntimeException('mysqldump failed with secret_password_123 and command details');
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $failingRunner);
        $this->app->instance(SecurityMaintenanceService::class, $this->app->make(SecurityMaintenanceService::class));

        $response = $this->actingAs($admin)->post('/admin/keamanan/backup');
        $response->assertRedirect(route('admin.security').'#backup');
        $response->assertSessionHas('error', 'Backup belum berhasil dibuat. Silakan coba lagi.');
    }

    public function test_backup_create_failure_distinguishes_common_causes_without_leaking_credentials(): void
    {
        $admin = $this->getAdminUser();

        $failingRunner = new class extends DatabaseBackupRunner
        {
            public string $message = '';

            public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
            {
                throw new RuntimeException($this->message);
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $failingRunner);
        $this->app->instance(SecurityMaintenanceService::class, new SecurityMaintenanceService($failingRunner));

        $cases = [
            ['mysqldump tidak ditemukan di server', 'mysqldump tidak ditemukan'],
            ['Folder backup tidak dapat ditulis: permission denied', 'Folder backup tidak dapat ditulis'],
            ['Proses backup melebihi batas waktu (300 detik).', 'Proses backup melebihi batas waktu'],
            ['Got error: 2004: "Can\'t create TCP/IP socket (10106)" when trying to connect with secret_pass_xyz', 'Tidak dapat terhubung ke database'],
        ];

        foreach ($cases as [$rawError, $expectedFriendly]) {
            $failingRunner->message = $rawError;

            $response = $this->actingAs($admin)->post('/admin/keamanan/backup');
            $response->assertRedirect(route('admin.security').'#backup');

            $flashError = (string) session('error');
            $this->assertStringContainsString($expectedFriendly, $flashError);
            $this->assertStringNotContainsString('secret_pass_xyz', $flashError);
        }
    }

    #[Group('integration')]
    public function test_real_mysqldump_runner_backs_up_separate_test_database_with_create_table(): void
    {
        $realRunner = new DatabaseBackupRunner;
        $this->app->instance(DatabaseBackupRunner::class, $realRunner);
        $service = new SecurityMaintenanceService($realRunner);

        $binary = $service->detectMysqldumpPath();
        if ($binary === null) {
            $this->markTestSkipped('Binary mysqldump tidak tersedia di lingkungan ini.');
        }

        $originalDefault = (string) config('database.default');
        $mysqlConfig = (array) config('database.connections.mysql', []);
        $originalDb = (string) ($mysqlConfig['database'] ?? '');
        $host = trim((string) ($mysqlConfig['host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $port = (int) ($mysqlConfig['port'] ?? 3306) ?: 3306;
        $username = (string) ($mysqlConfig['username'] ?? '');
        $password = (string) ($mysqlConfig['password'] ?? '');

        if ($username === '') {
            $this->markTestSkipped('Konfigurasi username MySQL kosong.');
        }

        $testDb = 'wkr_backup_test_'.bin2hex(random_bytes(4));
        $createdSqlPath = null;
        $pdo = null;
        $hadSystemRoot = array_key_exists('SystemRoot', $_SERVER);
        $originalSystemRoot = $_SERVER['SystemRoot'] ?? null;
        $hadUpperSystemRoot = array_key_exists('SYSTEMROOT', $_SERVER);
        $originalUpperSystemRoot = $_SERVER['SYSTEMROOT'] ?? null;

        try {
            try {
                $pdo = new PDO(
                    "mysql:host={$host};port={$port};charset=utf8mb4",
                    $username,
                    $password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $pdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("CREATE TABLE `{$testDb}`.`backup_integration_probe` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `label` VARCHAR(64) NOT NULL)");
            } catch (\Throwable $e) {
                $this->markTestSkipped('Database tes terpisah tidak dapat dibuat di lingkungan ini: '.$e->getMessage());
            }

            Config::set('database.default', 'mysql');
            Config::set('database.connections.mysql.database', $testDb);

            // Simulasikan kondisi web SAPI Windows (variables_order=GPCS tanpa SystemRoot di $_SERVER)
            unset($_SERVER['SystemRoot'], $_SERVER['SYSTEMROOT']);

            $result = $service->createDatabaseBackup();
            $createdSqlPath = $result['path'];

            $this->assertNotSame($originalDb, $testDb);
            $this->assertStringContainsString("backup_{$testDb}_", $result['filename']);
            $this->assertFileExists($createdSqlPath);
            $this->assertGreaterThan(0, filesize($createdSqlPath));

            $sqlContent = (string) file_get_contents($createdSqlPath);
            $this->assertStringContainsString('CREATE TABLE', $sqlContent);
            $this->assertStringContainsString('backup_integration_probe', $sqlContent);
        } finally {
            if ($hadSystemRoot) {
                $_SERVER['SystemRoot'] = $originalSystemRoot;
            } else {
                unset($_SERVER['SystemRoot']);
            }
            if ($hadUpperSystemRoot) {
                $_SERVER['SYSTEMROOT'] = $originalUpperSystemRoot;
            } else {
                unset($_SERVER['SYSTEMROOT']);
            }

            Config::set('database.default', $originalDefault);
            Config::set('database.connections.mysql.database', $originalDb);

            if ($createdSqlPath !== null && is_file($createdSqlPath)) {
                @unlink($createdSqlPath);
            }
            if ($pdo !== null) {
                try {
                    $pdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
                } catch (\Throwable) {
                }
            }
        }
    }

    public function test_restore_creates_pre_restore_safety_backup_before_running_mysql_client(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('AdminSecret!2026'),
        ]);
        $cleanupPaths = [];

        Carbon::setTestNow(Carbon::create(2026, 12, 15, 15, 0, 0, 'Asia/Jakarta'));

        $fakeRunner = new class extends DatabaseBackupRunner
        {
            public array $callOrder = [];

            public ?string $safetyPath = null;

            public ?string $restoredFromPath = null;

            public bool $safetyExistedBeforeRestore = false;

            public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
            {
                $this->callOrder[] = 'dump';
                $this->safetyPath = $outputSqlPath;
                file_put_contents($outputSqlPath, "-- Pre-restore safety backup\nSELECT 1;\n");
            }

            public function restore(array $dbConfig, string $binaryPath, string $inputSqlPath): void
            {
                $this->callOrder[] = 'restore';
                $this->restoredFromPath = $inputSqlPath;
                $dir = dirname($inputSqlPath);
                $preRestores = glob($dir.DIRECTORY_SEPARATOR.'pre-restore_*.sql') ?: [];
                $this->safetyExistedBeforeRestore = count($preRestores) > 0 && filesize($preRestores[0]) > 0;
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $fakeRunner);
        $service = $this->app->make(SecurityMaintenanceService::class);
        $this->app->instance(SecurityMaintenanceService::class, $service);

        try {
            $backupDir = $service->getBackupDirectory();
            if (! is_dir($backupDir)) {
                mkdir($backupDir, 0750, true);
            }

            $targetFilename = 'backup_test_restore_2026-12-15_14-00-00.sql';
            $targetPath = $backupDir.DIRECTORY_SEPARATOR.$targetFilename;
            file_put_contents($targetPath, "-- Source backup for restore test\nSELECT 1;\n");
            $cleanupPaths[] = $targetPath;

            // 1. Tanpa kata RESTORE yang tepat -> ditolak, layanan tidak dijalankan
            $invalidConfirm = $this->actingAs($admin)->post('/admin/keamanan/backup/'.$targetFilename.'/restore', [
                'confirmation' => 'restore',
            ]);
            $invalidConfirm->assertRedirect(route('admin.security').'#backup');
            $invalidConfirm->assertSessionHas('error');
            $this->assertSame([], $fakeRunner->callOrder);

            // 2. Tanpa password admin yang valid -> ditolak
            $badPass = $this->actingAs($admin)->post('/admin/keamanan/backup/'.$targetFilename.'/restore', [
                'confirmation' => 'RESTORE',
                'password' => 'wrong-password',
            ]);
            $badPass->assertRedirect(route('admin.security').'#backup');
            $badPass->assertSessionHas('error');
            $this->assertSame([], $fakeRunner->callOrder);

            // 3. Dengan kata RESTORE + password valid -> pre-restore backup dibuat dulu, lalu restore dipanggil,
            // lalu user di-logout dan diarahkan ke halaman login dengan pesan sukses
            $restoreResponse = $this->actingAs($admin)->post('/admin/keamanan/backup/'.$targetFilename.'/restore', [
                'confirmation' => 'RESTORE',
                'password' => 'AdminSecret!2026',
            ]);
            $restoreResponse->assertRedirect(route('login'));
            $restoreResponse->assertSessionHas('success', 'Restore berhasil. Silakan masuk kembali.');
            $this->assertGuest();

            $loginPage = $this->get(route('login'));
            $loginPage->assertStatus(200);
            $loginPage->assertSee('Restore berhasil. Silakan masuk kembali.');

            $this->assertSame(['dump', 'restore'], $fakeRunner->callOrder);
            $this->assertTrue($fakeRunner->safetyExistedBeforeRestore);
            $this->assertSame(realpath($targetPath), realpath((string) $fakeRunner->restoredFromPath));

            $preFiles = glob($backupDir.DIRECTORY_SEPARATOR.'pre-restore_*.sql') ?: [];
            $this->assertNotEmpty($preFiles);
            foreach ($preFiles as $pf) {
                $cleanupPaths[] = $pf;
            }

            $this->assertFalse(app()->isDownForMaintenance());
            $this->assertTrue(ActivityLog::latest('id')->where('title', 'Restore Database Berhasil')->exists());
        } finally {
            Carbon::setTestNow();
            foreach ($cleanupPaths as $p) {
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }

    public function test_failed_restore_does_not_logout_admin_and_shows_error_on_security_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('AdminSecret!2026'),
        ]);
        $cleanupPaths = [];

        $failingRestoreRunner = new class extends DatabaseBackupRunner
        {
            public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
            {
                file_put_contents($outputSqlPath, "-- Pre-restore safety backup\nSELECT 1;\n");
            }

            public function restore(array $dbConfig, string $binaryPath, string $inputSqlPath): void
            {
                throw new RuntimeException('Simulated mysql restore failure');
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $failingRestoreRunner);
        $service = new SecurityMaintenanceService($failingRestoreRunner);
        $this->app->instance(SecurityMaintenanceService::class, $service);

        try {
            $backupDir = $service->getBackupDirectory();
            if (! is_dir($backupDir)) {
                mkdir($backupDir, 0750, true);
            }

            $targetFilename = 'backup_test_restore_fail_2026-12-17_11-00-00.sql';
            $targetPath = $backupDir.DIRECTORY_SEPARATOR.$targetFilename;
            file_put_contents($targetPath, "-- MariaDB dump\nCREATE TABLE `users` (id INT);\nCREATE TABLE `bookings` (id INT);\n");
            $cleanupPaths[] = $targetPath;

            $response = $this->actingAs($admin)->post('/admin/keamanan/backup/'.$targetFilename.'/restore', [
                'confirmation' => 'RESTORE',
                'password' => 'AdminSecret!2026',
            ]);

            $response->assertRedirect(route('admin.security').'#backup');
            $response->assertSessionHas('error');
            $this->assertAuthenticatedAs($admin);

            foreach (glob($backupDir.DIRECTORY_SEPARATOR.'pre-restore_*.sql') ?: [] as $pf) {
                $cleanupPaths[] = $pf;
            }
        } finally {
            foreach ($cleanupPaths as $p) {
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }

    public function test_new_backup_passes_ignore_table_for_existing_session_and_cache_tables(): void
    {
        $admin = $this->getAdminUser();
        $cleanupPaths = [];

        $capturingRunner = new class extends DatabaseBackupRunner
        {
            public array $capturedConfig = [];

            public function dump(array $dbConfig, string $binaryPath, string $outputSqlPath): void
            {
                $this->capturedConfig = $dbConfig;
                file_put_contents($outputSqlPath, "-- MariaDB dump\nSELECT 1;\n");
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $capturingRunner);
        $service = new SecurityMaintenanceService($capturingRunner);
        $this->app->instance(SecurityMaintenanceService::class, $service);

        try {
            $beforeFiles = array_column($service->listBackups(), 'filename');

            $response = $this->actingAs($admin)->post('/admin/keamanan/backup');
            $response->assertRedirect(route('admin.security').'#backup');
            $response->assertSessionHas('success');

            $afterFiles = array_column($service->listBackups(), 'filename');
            $created = array_values(array_diff($afterFiles, $beforeFiles));
            foreach ($created as $f) {
                $cleanupPaths[] = $service->getBackupDirectory().DIRECTORY_SEPARATOR.$f;
            }

            $sessionTable = (string) config('session.table', 'sessions');
            $dbName = (string) ($capturingRunner->capturedConfig['database'] ?? '');
            $ignoreTables = $capturingRunner->capturedConfig['ignore_tables'] ?? [];

            $this->assertContains($sessionTable, $ignoreTables);

            $cmd = $capturingRunner->buildDumpCommand(
                $capturingRunner->capturedConfig,
                'mysqldump',
                sys_get_temp_dir().DIRECTORY_SEPARATOR.'dummy.sql'
            );
            $this->assertContains('--ignore-table='.$dbName.'.'.$sessionTable, $cmd);
        } finally {
            foreach ($cleanupPaths as $p) {
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }

    public function test_non_admin_cannot_upload_backup(): void
    {
        $customer = $this->getCustomerUser();
        $file = UploadedFile::fake()->createWithContent('backup.sql', "-- MariaDB dump\nCREATE TABLE `users` (id INT);\nCREATE TABLE `bookings` (id INT);\n");

        $this->actingAs($customer)->post('/admin/keamanan/backup/upload', [
            'backup_file' => $file,
            'password' => 'anything',
        ])->assertStatus(403);
    }

    public function test_admin_can_upload_valid_sql_backup_with_system_filename_and_without_running_restore(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('AdminSecret!2026'),
        ]);
        $cleanupPaths = [];

        Carbon::setTestNow(Carbon::create(2026, 12, 17, 11, 45, 30, 'Asia/Jakarta'));

        $spyRunner = new class extends DatabaseBackupRunner
        {
            public int $restoreCalls = 0;

            public function restore(array $dbConfig, string $binaryPath, string $inputSqlPath): void
            {
                $this->restoreCalls++;
            }
        };

        $this->app->instance(DatabaseBackupRunner::class, $spyRunner);
        $service = new SecurityMaintenanceService($spyRunner);
        $this->app->instance(SecurityMaintenanceService::class, $service);

        try {
            $validSql = "-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB\n"
                ."-- Host: 127.0.0.1    Database: db_jeep_wukirsari\n"
                ."CREATE TABLE `users` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`));\n"
                ."CREATE TABLE `bookings` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`));\n";

            $uploaded = UploadedFile::fake()->createWithContent('user_supplied_dangerous_name.sql', $validSql);

            $response = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
                'backup_file' => $uploaded,
                'password' => 'AdminSecret!2026',
            ]);

            $response->assertRedirect(route('admin.security').'#backup');
            $response->assertSessionHas('success');

            $expectedFilename = 'upload_2026-12-17_11-45-30.sql';
            $storedPath = $service->resolveBackupPath($expectedFilename);
            $cleanupPaths[] = $storedPath;

            $this->assertFileExists($storedPath);
            $this->assertFileDoesNotExist($service->getBackupDirectory().DIRECTORY_SEPARATOR.'user_supplied_dangerous_name.sql');
            $this->assertSame(0, $spyRunner->restoreCalls);

            $page = $this->actingAs($admin)->get('/admin/keamanan');
            $page->assertStatus(200);
            $page->assertSee($expectedFilename);
            $page->assertSee('Diunggah');

            $log = ActivityLog::latest('id')->where('title', 'Unggah File Backup Database')->first();
            $this->assertNotNull($log);
            $this->assertStringContainsString($expectedFilename, $log->message);
            $this->assertStringNotContainsString('user_supplied_dangerous_name', $log->message);
            $this->assertSame(0, preg_match('/\p{Extended_Pictographic}/u', $log->title.' '.$log->message));
        } finally {
            Carbon::setTestNow();
            foreach ($cleanupPaths as $p) {
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }

    public function test_upload_backup_validation_rejects_invalid_cases_without_leaking_file_contents(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('AdminSecret!2026'),
        ]);

        $validSql = "-- MariaDB dump 10.19\nCREATE TABLE `users` (`id` INT);\nCREATE TABLE `bookings` (`id` INT);\n";

        // 1. Kata sandi salah ditolak
        $wrongPassResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.sql', $validSql),
            'password' => 'wrong-password',
        ]);
        $wrongPassResp->assertRedirect(route('admin.security').'#backup');
        $wrongPassResp->assertSessionHas('error');
        $this->assertStringContainsString('Kata sandi', (string) session('error'));

        // 2. Ekstensi salah ditolak
        $badExtResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.php', $validSql),
            'password' => 'AdminSecret!2026',
        ]);
        $badExtResp->assertRedirect(route('admin.security').'#backup');
        $badExtResp->assertSessionHas('error');
        $this->assertStringContainsString('.sql', (string) session('error'));

        // 3. File kosong ditolak
        $emptyResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('empty.sql', ''),
            'password' => 'AdminSecret!2026',
        ]);
        $emptyResp->assertRedirect(route('admin.security').'#backup');
        $emptyResp->assertSessionHas('error');
        $this->assertStringContainsString('kosong', strtolower((string) session('error')));

        // 4. File tanpa header dump ditolak
        $noHeaderResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('noheader.sql', "CREATE TABLE `users` (`id` INT);\nCREATE TABLE `bookings` (`id` INT);\n"),
            'password' => 'AdminSecret!2026',
        ]);
        $noHeaderResp->assertRedirect(route('admin.security').'#backup');
        $noHeaderResp->assertSessionHas('error');
        $this->assertStringContainsString('header', strtolower((string) session('error')));

        // 5. File berisi DROP DATABASE atau GRANT ALL ditolak tanpa membocorkan isi SQL
        foreach ([
            'DROP DATABASE secret_other_db;',
            "GRANT ALL PRIVILEGES ON *.* TO 'attacker'@'%' IDENTIFIED BY 'pw';",
        ] as $dangerousLine) {
            $sqlWithDanger = $validSql.$dangerousLine."\n";
            $dangerResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
                'backup_file' => UploadedFile::fake()->createWithContent('danger.sql', $sqlWithDanger),
                'password' => 'AdminSecret!2026',
            ]);
            $dangerResp->assertRedirect(route('admin.security').'#backup');
            $dangerResp->assertSessionHas('error');

            $errMsg = (string) session('error');
            $this->assertStringContainsString('perintah SQL berisiko', $errMsg);
            $this->assertStringNotContainsString('secret_other_db', $errMsg);
            $this->assertStringNotContainsString('attacker', $errMsg);
        }
    }

    public function test_admin_can_create_download_and_delete_database_backup_in_private_storage(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('AdminSecret!2026'),
        ]);
        $service = app(SecurityMaintenanceService::class);

        $beforeFiles = array_column($service->listBackups(), 'filename');

        // 1. Admin membuat backup database via POST (dilindungi CSRF otomatis oleh TestCase Laravel)
        $createResponse = $this->actingAs($admin)->post('/admin/keamanan/backup');
        $createResponse->assertRedirect(route('admin.security').'#backup');
        $createResponse->assertSessionHas('success');

        $afterFiles = array_column($service->listBackups(), 'filename');
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));

        $this->assertCount(1, $newFiles, 'Seharusnya terbentuk tepat 1 file backup SQL baru.');
        $createdFilename = $newFiles[0];

        $storedPath = $service->resolveBackupPath($createdFilename);
        $this->assertFileExists($storedPath);
        $this->assertGreaterThan(0, filesize($storedPath));
        $this->assertStringContainsString(
            strtolower(storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'backups')),
            strtolower($storedPath)
        );
        $this->assertFileDoesNotExist(public_path($createdFilename));
        $this->assertFileDoesNotExist(public_path('storage/'.$createdFilename));

        // 2. Admin mengunduh file backup
        $downloadResponse = $this->actingAs($admin)->get('/admin/keamanan/backup/'.$createdFilename.'/download');
        $downloadResponse->assertStatus(200);
        $this->assertStringContainsString($createdFilename, (string) $downloadResponse->headers->get('content-disposition'));

        // 3. Hapus hanya file uji yang baru dibuat agar tidak meninggalkan sampah test
        $deleteResponse = $this->actingAs($admin)->delete('/admin/keamanan/backup/'.$createdFilename, ['password' => 'AdminSecret!2026']);
        $deleteResponse->assertRedirect(route('admin.security').'#backup');
        $deleteResponse->assertSessionHas('success');
        $this->assertFileDoesNotExist($storedPath);
    }

    public function test_non_admin_cannot_run_dependency_audit(): void
    {
        $customer = $this->getCustomerUser();

        $this->actingAs($customer)->post('/admin/keamanan/audit')
            ->assertStatus(403);
    }

    public function test_composer_audit_json_parser_handles_clean_vulnerable_and_error_outputs(): void
    {
        $service = app(SecurityMaintenanceService::class);

        // 1. Clean output (0 vulnerabilities)
        $clean = $service->parseComposerAuditOutput('{"advisories":[],"abandoned":[]}');
        $this->assertSame('clean', $clean['status']);
        $this->assertSame(0, $clean['counts']['total']);
        $this->assertCount(0, $clean['packages']);

        // 2. Vulnerable output
        $vulnJson = json_encode([
            'advisories' => [
                'vendor/pkg-a' => [
                    [
                        'advisoryId' => 'PKSA-001',
                        'packageName' => 'vendor/pkg-a',
                        'affectedVersions' => '<1.2.0',
                        'title' => 'Remote Code Execution Sample',
                        'cve' => 'CVE-2026-0001',
                        'link' => 'https://example.test/adv/1',
                        'severity' => 'critical',
                    ],
                    [
                        'advisoryId' => 'PKSA-002',
                        'packageName' => 'vendor/pkg-a',
                        'affectedVersions' => '<1.5.0',
                        'title' => 'Medium Risk Sample',
                        'cve' => 'CVE-2026-0002',
                        'severity' => 'medium',
                    ],
                ],
            ],
            'abandoned' => [],
        ]);
        $vuln = $service->parseComposerAuditOutput($vulnJson, '', 1);
        $this->assertSame('vulnerable', $vuln['status']);
        $this->assertSame(1, $vuln['counts']['critical']);
        $this->assertSame(1, $vuln['counts']['moderate']);
        $this->assertSame(2, $vuln['counts']['total']);
        $this->assertCount(2, $vuln['packages']);

        // 3. Tool error output -> must return error status and null counts (never fabricate 0)
        $err = $service->parseComposerAuditOutput('', 'Network unreachable', 2);
        $this->assertSame('error', $err['status']);
        $this->assertNull($err['counts']);
        $this->assertStringContainsString('Network unreachable', (string) $err['error']);
    }

    public function test_npm_audit_json_parser_handles_clean_vulnerable_and_error_outputs(): void
    {
        $service = app(SecurityMaintenanceService::class);

        // 1. Clean output
        $cleanJson = json_encode([
            'auditReportVersion' => 2,
            'vulnerabilities' => new \stdClass,
            'metadata' => [
                'vulnerabilities' => [
                    'info' => 0,
                    'low' => 0,
                    'moderate' => 0,
                    'high' => 0,
                    'critical' => 0,
                    'total' => 0,
                ],
            ],
        ]);
        $clean = $service->parseNpmAuditOutput($cleanJson);
        $this->assertSame('clean', $clean['status']);
        $this->assertSame(0, $clean['counts']['total']);

        // 2. Vulnerable output
        $vulnJson = json_encode([
            'auditReportVersion' => 2,
            'vulnerabilities' => [
                'sample-js-pkg' => [
                    'name' => 'sample-js-pkg',
                    'severity' => 'high',
                    'range' => '<2.0.0',
                    'via' => [
                        [
                            'title' => 'Prototype Pollution Test',
                            'url' => 'https://github.com/advisories/GHSA-test',
                        ],
                    ],
                ],
            ],
            'metadata' => [
                'vulnerabilities' => [
                    'info' => 1,
                    'low' => 0,
                    'moderate' => 0,
                    'high' => 1,
                    'critical' => 0,
                    'total' => 2,
                ],
            ],
        ]);
        $vuln = $service->parseNpmAuditOutput($vulnJson, '', 1);
        $this->assertSame('vulnerable', $vuln['status']);
        $this->assertSame(1, $vuln['counts']['high']);
        $this->assertSame(1, $vuln['counts']['informational']);
        $this->assertSame(2, $vuln['counts']['total']);
        $this->assertCount(1, $vuln['packages']);
        $this->assertSame('sample-js-pkg', $vuln['packages'][0]['package']);

        // 3. Error payload
        $errJson = json_encode([
            'error' => [
                'code' => 'ENOAUDIT',
                'summary' => 'Audit endpoint failed',
                'detail' => 'Offline mode',
            ],
        ]);
        $err = $service->parseNpmAuditOutput($errJson, '', 1);
        $this->assertSame('error', $err['status']);
        $this->assertNull($err['counts']);
        $this->assertStringContainsString('Audit endpoint failed', (string) $err['error']);
    }

    public function test_admin_can_trigger_dependency_audit_with_mocked_service_and_view_results(): void
    {
        $admin = $this->getAdminUser();

        $mockReport = [
            'checked_at' => '2026-12-06T20:30:00+07:00',
            'checked_at_formatted' => '06 Dec 2026, 20:30:00 WIB',
            'storage_location' => 'storage/app/private/security/audit_report.json',
            'has_error' => false,
            'any_success' => true,
            'summary' => [
                'counts' => [
                    'critical' => 0,
                    'high' => 1,
                    'moderate' => 0,
                    'low' => 0,
                    'informational' => 0,
                    'total' => 1,
                ],
                'status' => 'vulnerable',
            ],
            'composer' => [
                'tool' => 'composer',
                'command' => 'composer audit --format=json --no-interaction',
                'status' => 'clean',
                'error' => null,
                'counts' => ['critical' => 0, 'high' => 0, 'moderate' => 0, 'low' => 0, 'informational' => 0, 'total' => 0],
                'packages' => [],
            ],
            'npm' => [
                'tool' => 'npm',
                'command' => 'npm.cmd audit --json',
                'status' => 'vulnerable',
                'error' => null,
                'counts' => ['critical' => 0, 'high' => 1, 'moderate' => 0, 'low' => 0, 'informational' => 0, 'total' => 1],
                'packages' => [
                    [
                        'ecosystem' => 'NPM',
                        'package' => 'mocked-pkg',
                        'severity' => 'high',
                        'severity_label' => 'High',
                        'title' => 'Mocked Vulnerability Advisory',
                        'cve' => '-',
                        'affected_versions' => '<1.0.1',
                        'link' => null,
                    ],
                ],
            ],
            'packages' => [
                [
                    'ecosystem' => 'NPM',
                    'package' => 'mocked-pkg',
                    'severity' => 'high',
                    'severity_label' => 'High',
                    'title' => 'Mocked Vulnerability Advisory',
                    'cve' => '-',
                    'affected_versions' => '<1.0.1',
                    'link' => null,
                ],
            ],
        ];

        $this->mock(SecurityMaintenanceService::class, function ($mock) use ($mockReport) {
            $mock->shouldReceive('getDatabaseSummary')->andReturn([
                'connection' => 'mysql',
                'driver' => 'mysql',
                'database' => 'jeep_wukirsari',
                'host' => '127.0.0.1',
                'port' => '3306',
                'is_supported' => true,
                'mysqldump_path' => 'C:\\xampp\\mysql\\bin\\mysqldump.exe',
                'storage_path_display' => 'storage/app/private/backups/',
            ]);
            $mock->shouldReceive('listBackups')->andReturn([]);
            $mock->shouldReceive('getLatestAuditReport')->andReturn($mockReport);
            $mock->shouldReceive('runDependencyAudit')->once()->andReturn($mockReport);
            $mock->shouldReceive('inspectSecurityHeaders')->andReturn([
                'checked_at_formatted' => '06 Dec 2026, 20:40:00 WIB',
                'inspected_endpoint' => 'GET /up',
                'http_status' => 200,
                'http_error' => null,
                'middleware_file_exists' => true,
                'middleware_class_exists' => true,
                'registered_in_bootstrap' => true,
                'registered_in_kernel' => true,
                'active_count' => 4,
                'total_checked' => 6,
                'headers' => [],
            ]);
        });

        $postResponse = $this->actingAs($admin)->post('/admin/keamanan/audit');
        $postResponse->assertRedirect(route('admin.security').'#audit');
        $postResponse->assertSessionHas('success');

        $pageResponse = $this->actingAs($admin)->get('/admin/keamanan');
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('mocked-pkg');
        $pageResponse->assertSee('Mocked Vulnerability Advisory');
        $pageResponse->assertSee('Jalankan Audit Ulang');
    }

    public function test_non_admin_cannot_recheck_security_headers(): void
    {
        $customer = $this->getCustomerUser();

        $this->actingAs($customer)->post('/admin/keamanan/headers/check')
            ->assertStatus(403);
    }

    public function test_security_headers_inspection_is_read_only_and_reports_accurate_status(): void
    {
        $admin = $this->getAdminUser();
        $service = app(SecurityMaintenanceService::class);

        $report = $service->inspectSecurityHeaders();

        $this->assertTrue($report['middleware_file_exists']);
        $this->assertTrue($report['middleware_class_exists']);
        $this->assertTrue($report['registered_in_bootstrap']);
        $this->assertTrue($report['registered_in_kernel']);
        $this->assertSame(200, $report['http_status']);
        $this->assertNull($report['http_error']);
        $this->assertSame(4, $report['active_count']);
        $this->assertSame(6, $report['total_checked']);

        $byName = collect($report['headers'])->keyBy('name');

        $this->assertTrue($byName['X-Content-Type-Options']['is_active']);
        $this->assertSame('nosniff', $byName['X-Content-Type-Options']['value']);

        $this->assertTrue($byName['X-Frame-Options']['is_active']);
        $this->assertSame('SAMEORIGIN', $byName['X-Frame-Options']['value']);

        $this->assertTrue($byName['Referrer-Policy']['is_active']);
        $this->assertSame('strict-origin-when-cross-origin', $byName['Referrer-Policy']['value']);

        $this->assertTrue($byName['Permissions-Policy']['is_active']);
        $this->assertSame('camera=(self), microphone=(), geolocation=(self)', $byName['Permissions-Policy']['value']);

        $this->assertFalse($byName['Content-Security-Policy']['is_active']);
        $this->assertNull($byName['Content-Security-Policy']['value']);
        $this->assertSame('Belum Aktif', $byName['Content-Security-Policy']['status_label']);

        $this->assertFalse($byName['Strict-Transport-Security']['is_active']);
        $this->assertNull($byName['Strict-Transport-Security']['value']);
        $this->assertSame('Belum Aktif', $byName['Strict-Transport-Security']['status_label']);

        // Pastikan halaman admin menampilkan nilai aktual & tombol Periksa Ulang Headers
        $pageResponse = $this->actingAs($admin)->get('/admin/keamanan');
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('nosniff');
        $pageResponse->assertSee('SAMEORIGIN');
        $pageResponse->assertSee('strict-origin-when-cross-origin');
        $pageResponse->assertSee('camera=(self), microphone=(), geolocation=(self)');
        $pageResponse->assertSee('Content-Security-Policy');
        $pageResponse->assertSee('Strict-Transport-Security');
        $pageResponse->assertSee('Belum Aktif');
        $pageResponse->assertSee('Periksa Ulang Headers');

        // Admin dapat menekan tombol Periksa Ulang Headers (POST + CSRF)
        $checkResponse = $this->actingAs($admin)->post('/admin/keamanan/headers/check');
        $checkResponse->assertRedirect(route('admin.security').'#headers');
        $checkResponse->assertSessionHas('success');
    }
}
