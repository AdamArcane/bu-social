<?php

use App\Models\User;

it('sends nothing to analytics unless it is configured', function () {
    foreach (['/', route('login'), route('bu.privacy-policy')] as $url) {
        $this->get($url)->assertOk()->assertDontSee('data-website-id', false);
    }
});

it('loads the page-view tracker on public, sign-in and signed-in pages once configured', function () {
    config(['bu.analytics.url' => 'https://stats.example.test/', 'bu.analytics.website_id' => 'site-123']);
    $tag = '<script defer src="https://stats.example.test/script.js" data-website-id="site-123" data-do-not-track="true"></script>';

    $this->get('/')->assertSee($tag, false);
    $this->get(route('login'))->assertSee($tag, false);
    $this->get(route('bu.privacy-policy'))->assertSee($tag, false);

    $this->actingAs(User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]));
    $this->get(route('bu.settings.profile'))->assertSee($tag, false);
});

it('keeps the recorder off unless it is switched on', function () {
    config(['bu.analytics.url' => 'https://stats.example.test', 'bu.analytics.website_id' => 'site-123']);

    $this->get('/')->assertDontSee('recorder.js', false);
});

it('loads the recorder on the landing page only, and never for Do Not Track', function () {
    config(['bu.analytics.url' => 'https://stats.example.test', 'bu.analytics.website_id' => 'site-123', 'bu.analytics.recorder' => true]);
    $tag = '<script defer src="https://stats.example.test/recorder.js" data-website-id="site-123"></script>';

    $this->get('/')->assertSee($tag, false);
    $this->withHeader('DNT', '1')->get('/')->assertDontSee('recorder.js', false);
    $this->withHeader('Sec-GPC', '1')->get('/')->assertDontSee('recorder.js', false);

    $this->get(route('login'))->assertDontSee('recorder.js', false);
    $this->get(route('bu.privacy-policy'))->assertDontSee('recorder.js', false);

    $this->actingAs(User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]));
    $this->get(route('bu.settings.profile'))->assertDontSee('recorder.js', false);
});

it('tells members about the page-view analytics in the Privacy Policy', function () {
    $this->get(route('bu.privacy-policy'))->assertSee('Page-view statistics')->assertSee('sets no cookies');
});
