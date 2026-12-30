<?php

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
    $this->withSession(['login.id' => buMember()->getKey()])
        ->get('/two-factor-challenge')
        ->assertOk()
        ->assertSee('<details class="cs-disclosure"', false)
        ->assertSee('name="recovery_code"', false)
        ->assertDontSee('x-show', false);
});
