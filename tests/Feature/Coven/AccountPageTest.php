<?php

use App\Models\User;

it('shows the account and security page inside the Coven shell', function () {
    $this->get(route('profile.show'))->assertRedirect(route('login'));

    $member = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $this->actingAs($member);

    $this->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Account &amp; security', false)
        ->assertSee('Update Password')
        ->assertSee('Browser Sessions')
        ->assertSee(route('coven.home'));

    $this->get(route('coven.home'))->assertSee('href="'.route('profile.show').'"', false);
});

it('renders the team and API token pages for a member', function () {
    $member = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $this->actingAs($member);

    $this->get(route('teams.show', $member->currentTeam))->assertOk()->assertSee('Team Name');
    $this->get(route('teams.create'))->assertOk();
    $this->get(route('api-tokens.index'))->assertOk()->assertSee('Create API Token');
});
