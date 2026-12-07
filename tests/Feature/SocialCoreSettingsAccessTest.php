<?php

use App\Models\User;
use bu\Social\Support\Navigation;
use Liberu\Foundation\RolesPermissions\Models\Role;

/** A member whose current team is their personal team, as after signing up. */
function teamMember(): User
{
    $user = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $user->forceFill(['current_team_id' => $user->ownedTeams()->value('id')])->save();

    return $user;
}

it('keeps Social Core settings from regular members', function () {
    $member = teamMember();
    $this->actingAs($member);

    $this->get(route('filament.app.pages.social-core-settings'))->assertForbidden();

    $urls = collect(Navigation::directory())->flatMap(fn (array $group) => array_column($group['items'], 'url'));
    expect($urls)->not->toContain(route('filament.app.pages.social-core-settings'));
});

it('lets admins open Social Core settings, which More does not offer', function () {
    $admin = teamMember();
    setPermissionsTeamId($admin->current_team_id);
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web', 'team_id' => $admin->current_team_id]);
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $this->get(route('filament.app.pages.social-core-settings'))->assertOk();

    $urls = collect(Navigation::directory())->flatMap(fn (array $group) => array_column($group['items'], 'url'));
    expect($urls)->not->toContain(route('filament.app.pages.social-core-settings'));
});
