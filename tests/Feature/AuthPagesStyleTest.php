<?php

use Illuminate\Support\Str;

// These pages 500'd before the Clear Signal auth components were published
// (the Jetstream auth components were never installed). Each must now render.

it('renders the login page in the Clear Signal style', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('cs-card', false)          // shared Clear Signal card
        ->assertSee('Back to home', false);    // shared authentication-card chrome
});

it('renders the registration page in the Clear Signal style', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('cs-card', false)
        ->assertSee('Back to home', false);
});

it('renders the forgot-password page', function () {
    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('cs-card', false);
});

it('renders the reset-password page', function () {
    $this->get('/reset-password/'.Str::random(40))
        ->assertOk()
        ->assertSee('cs-card', false);
});

it('starts the sign-in pages light, with a switch to dark', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee("localStorage.getItem('filament:theme:mode') || 'light'", false)
        ->assertSee('class="cs-theme"', false)
        ->assertSee('images/bu-lighthouse.webp', false)
        ->assertSee('cs-btn--primary', false)
        ->assertSee(__('New to :brand?', ['brand' => config('coven.brand.name')]))
        ->assertDontSee('text-gray-600', false);
});

it('offers a show/hide toggle on every password field', function () {
    $this->get('/login')->assertSee('data-reveal aria-controls="password"', false);
    $this->get('/register')
        ->assertSee('data-reveal aria-controls="password"', false)
        ->assertSee('data-reveal aria-controls="password_confirmation"', false);
});

it('only offers social sign-in for providers with credentials', function () {
    config()->set('services.github', ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/oauth/github/callback']);
    config()->set('services.google', ['client_id' => null, 'client_secret' => null]);

    $this->get('/login')
        ->assertSee(route('oauth.redirect', 'github'), false)
        ->assertDontSee(route('oauth.redirect', 'google'), false);
});

it('hides the social section when no provider is set up', function () {
    foreach (['github', 'google', 'facebook', 'twitter-oauth-2'] as $provider) {
        config()->set("services.$provider", ['client_id' => null, 'client_secret' => null]);
    }

    $this->get('/login')->assertDontSee('cs-social', false);
});

it('offers a recovery code without needing script on the two-factor page', function () {
    $this->withSession(['login.id' => covenMember()->getKey()])
        ->get('/two-factor-challenge')
        ->assertOk()
        ->assertSee('<details class="cs-disclosure"', false)
        ->assertSee('name="recovery_code"', false)
        ->assertDontSee('x-show', false);
});

it('shows the tagline under the name on the sign-in pages', function (string $path, string $title) {
    $this->get($path)
        ->assertOk()
        ->assertSee('<p class="cs-tagline">A place to be you</p>', false)
        ->assertSee('<meta property="og:title" content="'.$title.' · BU Social">', false);
})->with([
    'login' => ['/login', 'Log in'],
    'register' => ['/register', 'Create your account'],
]);

it('leaves the tagline out of the sign-in pages when it is blank', function () {
    config(['coven.brand.tagline' => '']);

    $this->get('/login')->assertOk()->assertDontSee('cs-tagline', false);
});
