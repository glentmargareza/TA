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

    public function test_admin_can_access_backup_database_page_without_removed_tabs(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/keamanan');

        $response->assertStatus(200);
        $response->assertSee('Backup Database');
        $response->assertDontSee('Manajemen Keamanan');
        $response->assertDontSee('Audit Dependensi');
        $response->assertDontSee('Security Headers');
        $response->assertDontSee('tab-btn-backup', false);
        $response->assertDontSee('tab-content-audit', false);
        $response->assertDontSee('tab-content-headers', false);
        $response->assertDontSee('aria-label="Kategori keamanan"', false);
        $response->assertSee('storage/app/private/backups/');
        $response->assertSee(route('admin.security'), false);
    }

    public function test_removed_audit_and_headers_routes_return_not_found(): void
    {
        $admin = $this->getAdminUser();

        $this->actingAs($admin)->post('/admin/keamanan/audit')
            ->assertStatus(404);

        $this->actingAs($admin)->post('/admin/keamanan/headers/check')
            ->assertStatus(404);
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
            $res1->assertRedirect(route('admin.security'));
            $res1->assertSessionHas('success');

            $expected1 = "backup_{$safeDb}_2026-12-15_14-30-05.sql";
            $createdFiles[] = $expected1;
            $this->assertSame(1, $fakeRunner->dumpCalls);
            $this->assertFileExists($service->resolveBackupPath($expected1));

            // 2. Buat backup kedua pada detik yang sama -> harus mendapat akhiran _2
            $res2 = $this->actingAs($admin)->post('/admin/keamanan/backup');
            $res2->assertRedirect(route('admin.security'));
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
            $deleteFail->assertRedirect(route('admin.security'));
            $deleteFail->assertSessionHas('error');
            $this->assertFileExists($service->getBackupDirectory().DIRECTORY_SEPARATOR.$expected2);

            $delete = $this->actingAs($admin)->delete('/admin/keamanan/backup/'.$expected2, ['password' => 'AdminSecret!2026']);
            $delete->assertRedirect(route('admin.security'));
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
        $response->assertRedirect(route('admin.security'));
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
            $response->assertRedirect(route('admin.security'));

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
            $invalidConfirm->assertRedirect(route('admin.security'));
            $invalidConfirm->assertSessionHas('error');
            $this->assertSame([], $fakeRunner->callOrder);

            // 2. Tanpa password admin yang valid -> ditolak
            $badPass = $this->actingAs($admin)->post('/admin/keamanan/backup/'.$targetFilename.'/restore', [
                'confirmation' => 'RESTORE',
                'password' => 'wrong-password',
            ]);
            $badPass->assertRedirect(route('admin.security'));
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

            $response->assertRedirect(route('admin.security'));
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
            $response->assertRedirect(route('admin.security'));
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

            $response->assertRedirect(route('admin.security'));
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
        $wrongPassResp->assertRedirect(route('admin.security'));
        $wrongPassResp->assertSessionHas('error');
        $this->assertStringContainsString('Kata sandi', (string) session('error'));

        // 2. Ekstensi salah ditolak
        $badExtResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.php', $validSql),
            'password' => 'AdminSecret!2026',
        ]);
        $badExtResp->assertRedirect(route('admin.security'));
        $badExtResp->assertSessionHas('error');
        $this->assertStringContainsString('.sql', (string) session('error'));

        // 3. File kosong ditolak
        $emptyResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('empty.sql', ''),
            'password' => 'AdminSecret!2026',
        ]);
        $emptyResp->assertRedirect(route('admin.security'));
        $emptyResp->assertSessionHas('error');
        $this->assertStringContainsString('kosong', strtolower((string) session('error')));

        // 4. File tanpa header dump ditolak
        $noHeaderResp = $this->actingAs($admin)->post('/admin/keamanan/backup/upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('noheader.sql', "CREATE TABLE `users` (`id` INT);\nCREATE TABLE `bookings` (`id` INT);\n"),
            'password' => 'AdminSecret!2026',
        ]);
        $noHeaderResp->assertRedirect(route('admin.security'));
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
            $dangerResp->assertRedirect(route('admin.security'));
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
        $createResponse->assertRedirect(route('admin.security'));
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
        $deleteResponse->assertRedirect(route('admin.security'));
        $deleteResponse->assertSessionHas('success');
        $this->assertFileDoesNotExist($storedPath);
    }
}
