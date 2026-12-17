<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BasecampService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BasecampSettingsIsolationTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Penjaga isolasi: penulisan pengaturan di dalam tes harus menuju file sementara
     * dan hash isi berkas asli storage/app/basecamp_settings.json tidak boleh berubah.
     */
    public function test_original_basecamp_settings_file_hash_is_unchanged_when_tests_write_settings(): void
    {
        $originalPath = storage_path('app/basecamp_settings.json');
        $originalExisted = is_file($originalPath);
        $hashBefore = $originalExisted ? hash_file('sha256', $originalPath) : null;

        $activePath = BasecampService::settingsFilePath();
        $this->assertNotSame(realpath($originalPath) ?: $originalPath, realpath($activePath) ?: $activePath);
        $this->assertStringStartsWith(
            strtolower(rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)),
            strtolower($activePath)
        );

        // 1. Uji penulisan langsung via BasecampService
        $saved = BasecampService::saveSettings([
            'gallery_image_1' => 'https://example.com/guard_test_only.jpg',
            'gallery_title' => 'Guard Isolation Test',
        ]);
        $this->assertTrue($saved);

        // 2. Uji penulisan melalui controller admin
        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.settings.basecamp'), [
            'gallery_title' => 'Controller Guard Test',
            'gallery_image_1' => 'https://example.com/guard_controller_only.jpg',
        ])->assertRedirect();

        $this->assertSame($originalExisted, is_file($originalPath));
        $hashAfter = $originalExisted ? hash_file('sha256', $originalPath) : null;
        $this->assertSame($hashBefore, $hashAfter, 'Berkas asli storage/app/basecamp_settings.json tidak boleh berubah selama tes!');
    }
}
