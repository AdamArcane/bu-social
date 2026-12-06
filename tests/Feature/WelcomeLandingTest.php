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
