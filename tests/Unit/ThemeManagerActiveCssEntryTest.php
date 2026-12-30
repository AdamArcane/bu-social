<?php

use Liberu\Foundation\Theme\Services\ThemeManager;

it('selects the built theme bundle when available and otherwise uses the application bundle', function () {
    $manager = app(ThemeManager::class);
    $expected = $manager->viteHasAsset('themes/default/resources/css/app.css')
        ? 'themes/default/resources/css/app.css'
        : 'resources/css/app.css';

    expect($manager->activeCssEntry())->toBe($expected);
});
