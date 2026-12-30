<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Settings\Settings\SiteSettings;
use Liberu\Foundation\Theme\Services\ThemeManager;

uses(RefreshDatabase::class);

it('returns the persisted site theme', function () {
    $settings = app(SiteSettings::class);
    $settings->active_theme = 'dark';
    $settings->save();

    expect(app(ThemeManager::class)->getSiteTheme())->toBe('dark');
});
