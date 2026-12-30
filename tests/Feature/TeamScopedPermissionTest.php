<?php

use App\Models\User;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;

it('scopes a role to its team', function () {
    $user = User::factory()->create();
    $teamA = Team::factory()->create(['user_id' => $user->id]);
    $teamB = Team::factory()->create(['user_id' => $user->id]);

    setPermissionsTeamId($teamA->id);
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $user->assignRole($role);

    expect($user->hasRole('editor'))->toBeTrue();

    setPermissionsTeamId($teamB->id);

    expect($user->fresh()->hasRole('editor'))->toBeFalse();
});
