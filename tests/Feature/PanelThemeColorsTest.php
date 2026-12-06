<?php

use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AppPanelProvider;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Liberu\Foundation\Settings\Settings\SiteSettings;
use Liberu\Foundation\Theme\Services\ThemeManager;

function setSiteTheme(string $theme): void
{
    $settings = app(SiteSettings::class);
    $settings->active_theme = $theme;
    $settings->save();

    // getSiteTheme() reads SiteSettings via the container; drop the cached
    // ThemeManager instance so it re-resolves the (now-persisted) setting.
    app()->forgetInstance(ThemeManager::class);
}

it('admin panel primary color follows the dark site theme', function () {
    setSiteTheme('dark');

    $colors = (new AdminPanelProvider(app()))->panel(Panel::make())->getColors();

    expect($colors['primary'])->toBe(Color::Indigo);
});

it('admin panel primary color follows the default site theme', function () {
    setSiteTheme('default');

    $colors = (new AdminPanelProvider(app()))->panel(Panel::make())->getColors();

    expect($colors['primary'])->toBe(Color::Amber);
});

it('app panel keeps the Island palette whatever the site theme', function () {
    setSiteTheme('dark');

    $colors = (new AppPanelProvider(app()))->panel(Panel::make())->getColors();

    // Member pages share the Coven shell's palette; only /admin follows the site theme.
    expect($colors['primary'])->toBe(Color::hex('#4a6d6a'))
        ->and($colors['gray'])->toBe(Color::Stone);
});
