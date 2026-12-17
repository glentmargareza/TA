<?php

namespace Tests;

use App\Services\BasecampService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected ?string $tempBasecampSettingsPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempBasecampSettingsPath = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'wkr_test_basecamp_settings_' . bin2hex(random_bytes(8)) . '.json';

        $originalPath = storage_path('app/basecamp_settings.json');
        if (is_file($originalPath)) {
            @copy($originalPath, $this->tempBasecampSettingsPath);
        }

        BasecampService::useSettingsFilePath($this->tempBasecampSettingsPath);
    }

    protected function tearDown(): void
    {
        if ($this->tempBasecampSettingsPath !== null && is_file($this->tempBasecampSettingsPath)) {
            @unlink($this->tempBasecampSettingsPath);
        }
        $this->tempBasecampSettingsPath = null;
        BasecampService::useSettingsFilePath(null);

        parent::tearDown();
    }
}
