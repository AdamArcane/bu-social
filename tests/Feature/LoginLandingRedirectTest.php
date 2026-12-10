<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;

uses(RefreshDatabase::class);

function seedTeamUser(bool $superAdmin): User
{
    $user = User::factory()->create(['onboarding_completed_at' => now()]);
    $team = Team::factory()->create(['user_id' => $user->id]);
    $user->forceFill(['current_team_id' => $team->id])->save();

    if ($superAdmin) {
        setPermissionsTeamId($team->id);
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'team_id' => $team->id]);
        $user->assignRole('super_admin');
    }

    return $user;
}

function mobileStartPath(): string
{
    return json_decode(file_get_contents(base_path('mobile/capacitor.config.json')), true)['server']['appStartPath'];
}

it('sends a guest who opens the mobile app to sign in', function () {
    $this->get(mobileStartPath())->assertRedirect(route('login'));
});

it('signs a member in to their Home, admins included', function (bool $superAdmin) {
    $user = seedTeamUser($superAdmin);

    $this->get(mobileStartPath());

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(url('/dashboard'));

    $this->get('/dashboard')->assertRedirect(route('bu.home'));
})->with(['member' => false, 'super admin' => true]);

it('forgets an earlier admin panel visit when the app opens', function () {
    $admin = seedTeamUser(superAdmin: true);

    $this->withSession(['url.intended' => url('/admin')])->get(mobileStartPath());

    $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(url('/dashboard'));
});

it('sends a member who has not been welcomed to the welcome flow', function () {
    $user = seedTeamUser(superAdmin: false);
    $user->forceFill(['onboarding_completed_at' => null])->save();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('bu.welcome'));
});
