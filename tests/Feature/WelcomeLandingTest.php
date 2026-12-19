<?php

use App\Models\User;

it('renders the branded landing at /', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('BeU Social')
        ->assertSeeText('You don’t have to fit in to belong.')
        ->assertSee('Join BeU Social')
        ->assertSee('The Front Porch');
});

it('shows the BeU Social lighthouse as the mark and favicon', function () {
    $this->get('/')
        ->assertSee('images/brand/bu-social-mark.png', false)
        ->assertSee('rel="apple-touch-icon"', false);
});

it('renders the registration form in the landing hero', function () {
    $this->get('/')
        ->assertSeeInOrder([
            'id="landing-title"',
            'id="landing-registration-title"',
            'method="POST" action="'.route('register').'"',
            'name="_token"',
            'name="name"',
            'name="email"',
            'name="password"',
            'name="password_confirmation"',
            'id="about-title"',
        ], false)
        ->assertDontSee('autofocus', false)
        ->assertSee(route('login'), false);
});

it('shows registration errors and restores entered details on the landing', function () {
    $response = $this->from('/')->post(route('register'), [
        'name' => 'Robin Ash',
        'email' => 'robin@example.com',
        'password' => 'long-password',
        'password_confirmation' => 'different-password',
    ]);

    $response->assertRedirect('/')->assertSessionHasErrors('password');

    $this->withCookie(config('session.cookie'), session()->getId())->get('/')
        ->assertSee('role="alert"', false)
        ->assertSee('value="Robin Ash"', false)
        ->assertSee('value="robin@example.com"', false)
        ->assertDontSee('long-password', false);
});

it('still serves the dedicated signup page', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('method="POST" action="'.route('register').'"', false)
        ->assertSee('autofocus', false);
});

it('no longer ships the stock Laravel welcome scaffold or the retired island page', function () {
    $this->get('/')
        ->assertDontSee("Let's get started", false)
        ->assertDontSee('bu-island-scene', false)
        ->assertDontSee('bu-public.css', false);
});

it('renders in the app design system, light by default with the shared theme switch', function () {
    $this->get('/')
        ->assertSee('<meta name="color-scheme" content="light dark">', false)
        ->assertSee("localStorage.getItem('filament:theme:mode') || 'light'", false)
        ->assertSee('window.buSetTheme(', false)
        ->assertSee('Switch between light and dark')
        ->assertSee('Skip to content');
});

it('sends signed-in members on to their Home instead', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

it('leads the landing with the tagline and uses it in the title', function () {
    $this->get('/')
        ->assertSee('<title>BeU Social · A place to be you</title>', false)
        ->assertSee('data-tagline', false)
        ->assertSeeText('A place to be you');
});

it('gives search and link previews the tagline, description and share card', function () {
    $this->get('/')
        ->assertSee('<meta name="description" content="A place to be you. You don’t have to fit in to belong.', false)
        ->assertSee('<meta property="og:title" content="BeU Social · A place to be you">', false)
        ->assertSee('<meta property="og:site_name" content="BeU Social">', false)
        ->assertSee('images/brand/bu-social-share.jpg', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    expect(public_path('images/brand/bu-social-share.jpg'))->toBeFile();
});

it('reads the tagline from config, so a new one is an environment change', function () {
    config(['bu.brand.tagline' => 'Come as you are.', 'bu.brand.share_image' => null]);

    $this->get('/')
        ->assertSee('<title>BeU Social · Come as you are.</title>', false)
        ->assertSee('content="Come as you are. You don’t have to fit in to belong.', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false)
        ->assertDontSee('og:image', false);
});

it('drops the tagline cleanly when it is blank', function () {
    config(['bu.brand.tagline' => '']);

    $this->get('/')
        ->assertSee('<title>BeU Social</title>', false)
        ->assertDontSee('data-tagline', false)
        ->assertSee('<meta name="description" content="You don’t have to fit in to belong.', false);
});

it('explains the name and links the parent site, both from config', function () {
    $this->get('/')
        ->assertSee('BU means <em class="font-normal text-calm-text">be you.</em>', false)
        ->assertSee('href="https://beautifullyuncensored.com"', false)
        ->assertSeeText('Beautifully Uncensored');

    config(['bu.brand.meaning' => '', 'bu.brand.parent.url' => '']);

    $this->get('/')
        ->assertSeeText('What BeU Social is')
        ->assertDontSee('beautifullyuncensored.com', false);
});

it('escapes the configured name story before giving it the accent', function () {
    config(['bu.brand.meaning' => '<b>Be</b> *you*']);

    $this->get('/')
        ->assertSee('&lt;b&gt;Be&lt;/b&gt; <em class="font-normal text-calm-text">you</em>', false);
});

it('links guidelines and support, and the donation page only when donations are set up', function () {
    config(['bu.donations.url' => 'https://donate.stripe.com/test_once']);

    $this->get('/')
        ->assertSee(route('bu.guidelines'), false)
        ->assertSee(route('bu.support'), false)
        ->assertSee(route('bu.support-us'), false)
        ->assertSeeText('It runs on small gifts from members');

    config(['bu.donations.url' => null]);

    $this->get('/')
        ->assertDontSee(route('bu.support-us'), false)
        ->assertDontSeeText('small gifts');
});
