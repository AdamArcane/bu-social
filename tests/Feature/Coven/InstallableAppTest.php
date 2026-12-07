<?php

use App\Models\User;

it('serves a manifest a phone can install from', function () {
    $manifest = $this->get('/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->json();

    expect($manifest)->toMatchArray([
        'name' => 'BeU Social',
        'display' => 'standalone',
        'start_url' => '/home',
        'scope' => '/',
        'background_color' => '#f8f1e9',
    ])->and(collect($manifest['icons'])->pluck('purpose')->all())->toBe(['any', 'any', 'maskable']);

    foreach ($manifest['icons'] as $icon) {
        expect(public_path($icon['src']))->toBeFile();
    }
});

it('follows the configured brand name', function () {
    config(['bu.brand.name' => 'Somewhere']);

    $this->get('/manifest.webmanifest')->assertJsonPath('name', 'Somewhere')->assertJsonPath('short_name', 'Somewhere');
});

it('links the manifest from the app, the sign-in page and the landing page', function () {
    $this->get('/login')->assertSee('rel="manifest"', false);
    $this->get('/')->assertSee('rel="manifest"', false);

    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]))
        ->get('/home')
        ->assertOk()
        ->assertSee('rel="manifest"', false)
        ->assertSee('apple-mobile-web-app-capable', false);
});

it('shows a plain offline page to anyone without signing in', function () {
    $this->get('/offline')->assertOk()->assertSee('You’re offline')->assertSee('Try again');
});

it('keeps nothing personal in the service worker cache', function () {
    $worker = file_get_contents(public_path('sw.js'));

    expect($worker)->toContain("const OFFLINE = ['/offline', '/images/brand/icon-192.png'];")
        ->and($worker)->toContain("event.request.mode === 'navigate'")
        ->and($worker)->toContain('OFFLINE.includes(new URL(event.request.url).pathname)');
});
