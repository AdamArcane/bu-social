<?php

$publicRoutes = ['bu.about', 'bu.how-it-works', 'bu.guidelines', 'bu.updates', 'bu.contact', 'bu.accessibility', 'bu.support', 'bu.terms', 'bu.privacy-policy', 'bu.child-safety'];

it('gives visitors the site navigation in the header and no footer links', function (string $path) use ($publicRoutes) {
    $response = $this->get($path)->assertOk()
        ->assertSee('id="site-menu"', false)
        ->assertSee('popovertarget="site-menu"', false)
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false);

    foreach ($publicRoutes as $route) {
        $response->assertSee('href="'.route($route).'"', false);
    }

    expect($response->getContent())->not->toMatch('#<footer[^>]*>(?:(?!</footer>).)*<a #s');
})->with(['/', '/about', '/how-it-works', '/guidelines', '/contact', '/accessibility', '/updates', '/support', '/terms', '/privacy-policy', '/child-safety']);

it('marks the page a visitor is on', function () {
    $html = $this->get(route('bu.about'))->getContent();

    preg_match_all('#href="([^"]+)"\s+aria-current="page"#', $html, $current);

    expect(array_unique($current[1]))->toBe([route('bu.about')]);
});

it('gives members only the way back to the main site in the footer', function (string $route) {
    $this->actingAs(buMember());

    $html = $this->get(route($route))->assertOk()->assertDontSee('id="site-menu"', false)->getContent();

    preg_match_all('#<footer class="[^"]*">\s*<a href="([^"]+)"#', $html, $footers);

    expect($footers[1])->toBe(['https://beautifullyuncensored.com']);
})->with(['bu.home', 'bu.safety.settings', 'bu.about', 'bu.terms', 'bu.contact', 'bu.guidelines']);

it('keeps the legal pages within a member’s reach', function () {
    $this->actingAs(buMember());
    $response = $this->get(route('bu.home'));

    foreach (['bu.terms', 'bu.privacy-policy', 'bu.child-safety', 'bu.contact', 'bu.guidelines', 'bu.support'] as $route) {
        $response->assertSee('href="'.route($route).'"', false);
    }
});

it('takes the main site address from config', function () {
    config(['bu.brand.parent.url' => 'https://main.example']);
    $this->actingAs(buMember());

    $this->get(route('bu.home'))->assertSee('href="https://main.example"', false);
});

it('opens every link to the main site outside the app', function (string $path, int $links) {
    config(['bu.brand.parent.url' => 'https://main.example']);

    if ($path === '/home') {
        $this->actingAs(buMember());
    }

    preg_match_all('#<a\s[^>]*href="https://main\.example"[^>]*>#', $this->get($path)->assertOk()->getContent(), $anchors);

    expect($anchors[0])->toHaveCount($links)
        ->each->toContain('target="_blank"', 'rel="noopener noreferrer"');
})->with([
    'footer, More and About pop-up' => ['/home', 3],
    'landing page' => ['/', 1],
    'about page' => ['/about', 1],
]);

it('leaves the main site out of More when there is no address', function () {
    config(['bu.brand.parent.url' => '']);
    $this->actingAs(buMember());

    $this->get(route('bu.home'))->assertDontSee('Back to Beautifully Uncensored');
});
