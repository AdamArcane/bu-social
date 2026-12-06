<?php

it('renders the branded landing at /', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('BU Social')
        ->assertSeeText('You don’t have to fit in to belong.')
        ->assertSee('Create an account')
        ->assertSee('The Front Porch');
});

it('shows the BU Social lighthouse as the mark and favicon', function () {
    $this->get('/')
        ->assertSee('images/brand/bu-social-mark.png', false)
        ->assertSee('rel="apple-touch-icon"', false);
});

it('links the landing CTAs to the real auth routes', function () {
    $this->get('/')
        ->assertSee(route('register'), false)
        ->assertSee(route('login'), false);
});

it('no longer ships the stock Laravel welcome scaffold', function () {
    $this->get('/')->assertDontSee("Let's get started", false);
});

it('leads the landing with the tagline and uses it in the title', function () {
    $this->get('/')
        ->assertSee('<title>BU Social · A place to be you</title>', false)
        ->assertSee('<p class="coven-landing-tagline">A place to be you</p>', false);
});

it('gives search and link previews the tagline, description and share card', function () {
    $this->get('/')
        ->assertSee('<meta name="description" content="A place to be you. You don’t have to fit in to belong.', false)
        ->assertSee('<meta property="og:title" content="BU Social · A place to be you">', false)
        ->assertSee('<meta property="og:site_name" content="BU Social">', false)
        ->assertSee('images/brand/bu-social-share.jpg', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    expect(public_path('images/brand/bu-social-share.jpg'))->toBeFile();
});

it('reads the tagline from config, so a new one is an environment change', function () {
    config(['coven.brand.tagline' => 'Come as you are.', 'coven.brand.share_image' => null]);

    $this->get('/')
        ->assertSee('<title>BU Social · Come as you are.</title>', false)
        ->assertSee('content="Come as you are. You don’t have to fit in to belong.', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false)
        ->assertDontSee('og:image', false);
});

it('drops the tagline cleanly when it is blank', function () {
    config(['coven.brand.tagline' => '']);

    $this->get('/')
        ->assertSee('<title>BU Social</title>', false)
        ->assertDontSee('coven-landing-tagline', false)
        ->assertSee('<meta name="description" content="You don’t have to fit in to belong.', false);
});
