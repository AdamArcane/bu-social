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

it('sends signed-in members on to their Home instead', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('dashboard'));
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
