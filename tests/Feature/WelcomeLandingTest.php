<?php

it('renders the Coven Social landing at /', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Coven Social')
        ->assertSeeText('Find your circle.')
        ->assertSee('Create an account')
        ->assertSee('Seasonal practice');
});

it('links the landing CTAs to the real auth routes', function () {
    $this->get('/')
        ->assertSee(route('register'), false)
        ->assertSee(route('login'), false);
});

it('no longer ships the stock Laravel welcome scaffold', function () {
    $this->get('/')->assertDontSee("Let's get started", false);
});
