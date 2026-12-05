<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;

uses(RefreshDatabase::class);

it('defines the super admin via gate so it bypasses policies', function () {
    expect(config('filament-shield.super_admin.define_via_gate'))->toBeTrue();
});

it('lets a super_admin view resources without any assigned permissions', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $user->id]);
    setPermissionsTeamId($team->id);
    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'team_id' => $team->id]);
    $user->assignRole($role);
    $user->unsetRelation('roles');

    expect($user->getAllPermissions())->toBeEmpty()
        ->and($user->can('viewAny', User::class))->toBeTrue();
});
