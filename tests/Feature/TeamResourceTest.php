<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\OrganizationsFilament\Resources\TeamResource;
use Liberu\Foundation\OrganizationsFilament\Resources\TeamResource\Pages\ListTeams;
use Liberu\Foundation\RolesPermissions\Models\Role;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('is not scoped to the team tenant (Team is the tenant itself)', function () {
    expect(TeamResource::isScopedToTenant())->toBeFalse();
});

it('renders the teams list for a super admin', function () {
    $admin = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $admin->id]);
    $admin->forceFill(['current_team_id' => $team->id])->save();
    $otherTeam = Team::factory()->create();
    $member = User::factory()->create();
    $team->users()->attach($member, ['role' => 'editor']);

    setPermissionsTeamId($team->id);
    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'team_id' => null]);
    $admin->assignRole($role);
    $this->actingAs($member);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($team);
    Livewire::test(ListTeams::class)->assertForbidden();

    $this->actingAs($admin);
    Livewire::test(ListTeams::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$team, $otherTeam]);
});
