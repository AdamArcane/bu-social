<?php

use App\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Schema;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;
use Livewire\Livewire;

it('scopes the admin panel to the Team tenant', function () {
    expect(Filament::getPanel('admin')->getTenantModel())->toBe(Team::class);
});

it('enables shield tenancy with the team_id column present', function () {
    expect(Utils::isTenancyEnabled())->toBeTrue()
        ->and(Schema::hasColumn('roles', 'team_id'))->toBeTrue();
});

it('exposes owned and member teams as Filament tenants', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $team->users()->attach($member, ['role' => 'editor']);
    $member->forceFill(['current_team_id' => $team->id])->save();

    // A non-owner member must still see the team as a tenant, or they get locked out.
    expect($member->fresh()->getTenants(Filament::getPanel('admin'))->pluck('id'))
        ->toContain($team->id)
        ->and($member->fresh()->getDefaultTenant(Filament::getPanel('admin'))->getKey())
        ->toBe($team->id);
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
