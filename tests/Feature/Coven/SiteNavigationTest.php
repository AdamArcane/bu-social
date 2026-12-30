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
})->with(['/', '/terms']);

it('gives members only the way back to the main site in the footer', function (string $route) {
    $this->actingAs(buMember());

    $html = $this->get(route($route))->assertOk()->assertDontSee('id="site-menu"', false)->getContent();

    preg_match_all('#<footer class="[^"]*">\s*<a href="([^"]+)"#', $html, $footers);

    expect($footers[1])->toBe(['https://beautifullyuncensored.com']);
})->with(['bu.home', 'bu.terms']);

it('keeps the legal pages within a member’s reach', function () {
    $this->actingAs(buMember());
    $response = $this->get(route('bu.home'));

    foreach (['bu.terms', 'bu.privacy-policy', 'bu.child-safety', 'bu.contact', 'bu.guidelines', 'bu.support'] as $route) {
        $response->assertSee('href="'.route($route).'"', false);
    }
});
