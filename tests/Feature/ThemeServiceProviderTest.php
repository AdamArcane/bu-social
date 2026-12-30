<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Liberu\Foundation\Theme\Services\ThemeManager;

it('resolves a shared view name through the active theme inheritance chain', function () {
    app(ThemeManager::class)->setTheme('dark');
    expect(View::getFinder()->find('layouts.app'))
        ->toContain('themes/base/resources/views/layouts/app.blade.php');

    View::getFinder()->flush();

    app(ThemeManager::class)->setTheme('default');
    expect(View::getFinder()->find('layouts.app'))
        ->toContain('themes/base/resources/views/layouts/app.blade.php');
});

it('does not throw rendering themeCss/themeJs when the theme asset is not in the Vite manifest', function () {
    app(ThemeManager::class)->setTheme('dark');

    expect(Blade::render('@themeCss @themeJs'))->toBeString();
});

it('persists set_theme to session and the authenticated user', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    set_theme('dark');

    expect(session('theme_preference'))->toBe('dark')
        ->and($user->fresh()->theme_preference)->toBe('dark');
});

it('uses a remote profile photo URL without rewriting it', function () {
    $user = User::factory()->create([
        'profile_photo_path' => 'https://cdn.example.test/profile.jpg',
    ]);

    expect($user->profile_photo_url)->toBe('https://cdn.example.test/profile.jpg');
});

it('set_theme without auth writes session only and does not throw', function () {
    set_theme('dark');

    expect(session('theme_preference'))->toBe('dark');
});
