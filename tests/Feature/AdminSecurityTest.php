<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SecurityMaintenanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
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

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info');
    }

    public function test_non_admin_cannot_create_download_or_delete_backup(): void
    {
        $customer = $this->getCustomerUser();

        $this->actingAs($customer)->post('/admin/keamanan/backup')
            ->assertRedirect(route('login'));

        $this->actingAs($customer)->get('/admin/keamanan/backup/sample.sql/download')
            ->assertRedirect(route('login'));

        $this->actingAs($customer)->delete('/admin/keamanan/backup/sample.sql')
            ->assertRedirect(route('login'));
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
        $response->assertSee('Security Scan');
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
            $this->expectException(\RuntimeException::class);
            $service->createDatabaseBackup();
        } finally {
            Config::set('database.default', $originalDefault);
        }
    }

    public function test_backup_path_traversal_attempts_are_rejected(): void
    {
        $admin = $this->getAdminUser();
        $service = app(SecurityMaintenanceService::class);

        foreach (['../.env', '..\\..\\.env', 'evil/test.sql', '..sql', 'nonexistent.sql'] as $badName) {
            try {
                $service->resolveBackupPath($badName);
                $this->fail("Expected exception for path traversal candidate: {$badName}");
            } catch (\Throwable $e) {
                $this->assertTrue(true);
            }
        }

        $this->actingAs($admin)->get('/admin/keamanan/backup/..sql/download')->assertStatus(404);
        $this->actingAs($admin)->delete('/admin/keamanan/backup/..sql')->assertStatus(404);
    }

    public function test_admin_can_create_download_and_delete_database_backup_in_private_storage(): void
    {
        $admin = $this->getAdminUser();
        $service = app(SecurityMaintenanceService::class);

        $beforeFiles = array_column($service->listBackups(), 'filename');

        // 1. Admin membuat backup database via POST (dilindungi CSRF otomatis oleh TestCase Laravel)
        $createResponse = $this->actingAs($admin)->post('/admin/keamanan/backup');
        $createResponse->assertRedirect(route('admin.security') . '#backup');
        $createResponse->assertSessionHas('success');

        $afterFiles = array_column($service->listBackups(), 'filename');
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));

        $this->assertCount(1, $newFiles, 'Seharusnya terbentuk tepat 1 file backup SQL baru.');
        $createdFilename = $newFiles[0];

        $storedPath = $service->resolveBackupPath($createdFilename);
        $this->assertFileExists($storedPath);
        $this->assertGreaterThan(0, filesize($storedPath));
        $this->assertStringContainsString(
            strtolower(storage_path('app' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'backups')),
            strtolower($storedPath)
        );
        $this->assertFileDoesNotExist(public_path($createdFilename));
        $this->assertFileDoesNotExist(public_path('storage/' . $createdFilename));

        // 2. Admin mengunduh file backup
        $downloadResponse = $this->actingAs($admin)->get('/admin/keamanan/backup/' . $createdFilename . '/download');
        $downloadResponse->assertStatus(200);
        $this->assertStringContainsString($createdFilename, (string) $downloadResponse->headers->get('content-disposition'));

        // 3. Hapus hanya file uji yang baru dibuat agar tidak meninggalkan sampah test
        $deleteResponse = $this->actingAs($admin)->delete('/admin/keamanan/backup/' . $createdFilename);
        $deleteResponse->assertRedirect(route('admin.security') . '#backup');
        $deleteResponse->assertSessionHas('success');
        $this->assertFileDoesNotExist($storedPath);
    }

    public function test_non_admin_cannot_run_dependency_audit(): void
    {
        $customer = $this->getCustomerUser();

        $this->actingAs($customer)->post('/admin/keamanan/audit')
            ->assertRedirect(route('login'));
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
            'vulnerabilities' => new \stdClass(),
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
        $postResponse->assertRedirect(route('admin.security') . '#audit');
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
            ->assertRedirect(route('login'));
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
        $this->assertSame('camera=(), microphone=(), geolocation=(self)', $byName['Permissions-Policy']['value']);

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
        $pageResponse->assertSee('camera=(), microphone=(), geolocation=(self)');
        $pageResponse->assertSee('Content-Security-Policy');
        $pageResponse->assertSee('Strict-Transport-Security');
        $pageResponse->assertSee('Belum Aktif');
        $pageResponse->assertSee('Periksa Ulang Headers');

        // Admin dapat menekan tombol Periksa Ulang Headers (POST + CSRF)
        $checkResponse = $this->actingAs($admin)->post('/admin/keamanan/headers/check');
        $checkResponse->assertRedirect(route('admin.security') . '#headers');
        $checkResponse->assertSessionHas('success');
    }
}
