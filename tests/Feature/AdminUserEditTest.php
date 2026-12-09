<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\IdentityFilament\Resources\UserResource\Pages\EditUser;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('saves email and verification date when a super admin edits a user', function () {
    $admin = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $admin->id]);
    $admin->forceFill(['current_team_id' => $team->id])->save();
    setPermissionsTeamId($team->id);
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'team_id' => null]);
    $admin->assignRole('super_admin');

    $member = User::factory()->unverified()->create(['email' => 'old@example.test']);

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($team);

    Livewire::test(EditUser::class, ['record' => $member->getKey()])
        ->fillForm([
            'email' => 'new@example.test',
            'email_verified_at' => '2026-12-01 09:30:00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $member->refresh();

    expect($member->email)->toBe('new@example.test')
        ->and($member->email_verified_at?->format('Y-m-d H:i:s'))->toBe('2026-12-01 09:30:00');
});
