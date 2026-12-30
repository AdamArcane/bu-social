<?php

use Illuminate\Support\Facades\File;

beforeEach(fn () => config(['app.url' => 'https://social.example']));

dataset('public pages', [
    'landing' => ['/', 'BeU Social · A place to be you', 'A place to be you. You don’t have to fit in to belong.'],
    'sign in' => ['/login', 'Log in · BeU Social', 'Sign in to BeU Social'],
    'privacy' => ['/privacy-policy', 'Privacy Policy · BeU Social', 'We collect what we need to run BeU Social'],
]);

it('gives each public page its own title, description, canonical and share tags', function (string $path, string $title, string $description) {
    $url = 'https://social.example'.$path;

    $this->get($path)
        ->assertOk()
        ->assertSee("<title>{$title}</title>", false)
        ->assertSee('<meta name="description" content="'.$description, false)
        ->assertSee('<meta property="og:description" content="'.$description, false)
        ->assertSee("<meta property=\"og:title\" content=\"{$title}\">", false)
        ->assertSee("<link rel=\"canonical\" href=\"{$url}\">", false)
        ->assertSee("<meta property=\"og:url\" content=\"{$url}\">", false)
        ->assertSee('images/brand/bu-social-share.jpg', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertDontSee('noindex', false)
        ->assertHeaderMissing('X-Robots-Tag');
})->with('public pages');

it('lists exactly the public pages in the sitemap', function () {
    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');

    $locations = array_map('strval', simplexml_load_string($response->getContent())->xpath('//*[local-name()="loc"]'));

    expect($locations)->toBe([
        'https://social.example/',
        'https://social.example/login',
        'https://social.example/about',
        'https://social.example/how-it-works',
        'https://social.example/guidelines',
        'https://social.example/contact',
        'https://social.example/accessibility',
        'https://social.example/updates',
        'https://social.example/terms',
        'https://social.example/privacy-policy',
        'https://social.example/child-safety',
    ]);
});

it('keeps crawlers out of member and admin areas but not the public pages', function () {
    $response = $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: https://social.example/sitemap.xml');

    preg_match_all('/^Disallow: (.+)$/m', $response->getContent(), $matches);

    // The matching crawlers use: a prefix of the path, with "$" anchoring the end.
    $blocked = fn (string $path): bool => collect($matches[1])->contains(
        fn (string $rule): bool => str_ends_with($rule, '$') ? $path === substr($rule, 0, -1) : str_starts_with($path, $rule),
    );

    foreach (['/home', '/groups', '/groups/small-wins', '/people', '/@sam', '/admin', '/admin/users', '/app', '/app/login', '/privacy', '/messages'] as $path) {
        expect($blocked($path))->toBeTrue("{$path} should be disallowed");
    }

    foreach (['/', '/login', '/about', '/how-it-works', '/guidelines', '/contact', '/accessibility', '/updates', '/terms', '/privacy-policy', '/child-safety', '/sitemap.xml'] as $path) {
        expect($blocked($path))->toBeFalse("{$path} should be crawlable");
    }
});

it('serves robots.txt from the app, with no static file shadowing it', function () {
    expect(File::exists(public_path('robots.txt')))->toBeFalse();
});
