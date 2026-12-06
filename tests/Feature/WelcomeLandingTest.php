<?php

use App\Models\User;

it('renders the branded landing at /', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('BU Social')
        ->assertSeeText('You don’t have to fit in to belong.')
        ->assertSee('Join BU Social')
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

it('no longer ships the stock Laravel welcome scaffold or the retired island page', function () {
    $this->get('/')
        ->assertDontSee("Let's get started", false)
        ->assertDontSee('coven-island-scene', false)
        ->assertDontSee('coven-public.css', false);
});

it('renders in the app design system, light by default with the shared theme switch', function () {
    $this->get('/')
        ->assertSee('<meta name="color-scheme" content="light dark">', false)
        ->assertSee("localStorage.getItem('filament:theme:mode') || 'light'", false)
        ->assertSee('window.covenSetTheme(', false)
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
        ->assertSee('<title>BU Social · A place to be you</title>', false)
        ->assertSee('data-tagline', false)
        ->assertSeeText('A place to be you');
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
        ->assertDontSee('data-tagline', false)
        ->assertSee('<meta name="description" content="You don’t have to fit in to belong.', false);
});

it('explains the name and links the parent site, both from config', function () {
    $this->get('/')
        ->assertSee('BU means <em class="font-normal text-calm-text">be you.</em>', false)
        ->assertSee('href="https://beautifullyuncensored.com"', false)
        ->assertSeeText('Beautifully Uncensored');

    config(['coven.brand.meaning' => '', 'coven.brand.parent.url' => '']);

    $this->get('/')
        ->assertSeeText('What BU Social is')
        ->assertDontSee('beautifullyuncensored.com', false);
});

it('escapes the configured name story before giving it the accent', function () {
    config(['coven.brand.meaning' => '<b>Be</b> *you*']);

    $this->get('/')
        ->assertSee('&lt;b&gt;Be&lt;/b&gt; <em class="font-normal text-calm-text">you</em>', false);
});

it('links guidelines and support, and the donation page only when donations are set up', function () {
    config(['coven.donations.url' => 'https://donate.stripe.com/test_once']);

    $this->get('/')
        ->assertSee(route('coven.guidelines'), false)
        ->assertSee(route('coven.support'), false)
        ->assertSee(route('coven.support-us'), false)
        ->assertSeeText('It runs on small gifts from members');

    config(['coven.donations.url' => null]);

    $this->get('/')
        ->assertDontSee(route('coven.support-us'), false)
        ->assertDontSeeText('small gifts');
});
