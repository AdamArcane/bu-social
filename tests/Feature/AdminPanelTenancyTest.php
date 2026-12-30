<?php

use App\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Facades\Filament;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;
use Livewire\Livewire;

it('scopes the admin panel to the Team tenant', function () {
    expect(Filament::getPanel('admin')->getTenantModel())->toBe(Team::class);
});

it('renders the Shield roles list with an active admin tenant', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $owner->forceFill(['current_team_id' => $team->id])->save();

    setPermissionsTeamId($team->id);
    $teamRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'team_id' => $team->id]);
    $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $team->id]);
    $owner->assignRole($teamRole);

    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($team);

    expect(Filament::getPanel('admin')->getResources())->toContain(RoleResource::class);

    Livewire::test(RoleResource::getPages()['index']->getPage())
        ->assertOk()
        ->assertCanSeeTableRecords([$editor]);
});
