<?php

use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use Liberu\Foundation\Theme\Services\ThemeManager;

beforeEach(function () {
    $this->themeManager = new ThemeManager();
});

test('theme manager loads themes from themes directory', function () {
    $themes = $this->themeManager->getThemes();

    expect($themes)->toBeArray()
        ->and($themes)->not->toBeEmpty();
});

test('can get active theme', function () {
    $activeTheme = $this->themeManager->getActiveTheme();

    expect($activeTheme)->toBeString()
        ->and($activeTheme)->toBe('default');
});

test('can set theme', function () {
    $this->themeManager->setTheme('dark');

    expect($this->themeManager->getActiveTheme())->toBe('dark');
});

test('cannot set non-existent theme', function () {
    $initialTheme = $this->themeManager->getActiveTheme();
    $this->themeManager->setTheme('nonexistent');

    expect($this->themeManager->getActiveTheme())->toBe($initialTheme);
});

test('repeated setTheme calls do not grow the view finder paths', function () {
    $finder = View::getFinder();

    if (! $finder instanceof FileViewFinder) {
        $this->markTestSkipped('View finder is not a FileViewFinder.');
    }

    $themeViewsPath = $this->themeManager->getThemeViewsPath('default');

    for ($i = 0; $i < 5; $i++) {
        $this->themeManager->setTheme('default');
    }

    $paths = $finder->getPaths();

    expect(array_count_values($paths)[$themeViewsPath] ?? 0)->toBe(1);

    $countAfterFirstCall = count($paths);
    $this->themeManager->setTheme('default');

    expect($finder->getPaths())->toHaveCount($countAfterFirstCall);
});
