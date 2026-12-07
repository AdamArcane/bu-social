<?php

use App\Filament\App\Pages\SetupAccount;
use App\Models\User;
use Illuminate\Support\Carbon;
use Liberu\Foundation\Organizations\Models\Team;
use Livewire\Livewire;

it('selects the newest owned team when the user has no current team', function () {
    $user = User::factory()->create(['current_team_id' => null]);
    Team::factory()->create(['user_id' => $user->id, 'name' => 'Old workspace']);
    $latestTeam = Team::factory()->create(['user_id' => $user->id, 'name' => 'New workspace']);
    $this->actingAs($user);

    Livewire::test(SetupAccount::class)
        ->assertSet('data.team_name', 'New workspace');

    expect($user->fresh()->current_team_id)->toBe($latestTeam->id);
});

it('uses the provider display name for connection labels', function () {
    expect((new SetupAccount())->providerLabel('github'))->toBe('GitHub');
});

it('renders the setup wizard for a newly registered user', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $user->id, 'name' => "Ada's Team"]);
    $user->forceFill(['current_team_id' => $team->id])->save();

    $this->actingAs($user)
        ->get(route('filament.app.pages.setup-account'))
        ->assertOk()
        ->assertSee('Get ready to join BeU Social')
        ->assertSee('Finish setup');
});

it('sends an unfinished account to the welcome flow from the dashboard', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $user->id]);
    $user->forceFill(['current_team_id' => $team->id])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('bu.welcome'));
});

it('saves profile and team details and completes onboarding', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $user->id, 'name' => "Ada's Team"]);
    $user->forceFill(['current_team_id' => $team->id])->save();
    $this->actingAs($user);

    Livewire::test(SetupAccount::class)
        ->set('data', [
            'name' => 'Ada Lovelace',
            'team_name' => 'Analytical Engines',
            'timezone' => 'Europe/London',
        ])
        ->call('completeSetup')
        ->assertRedirect(route('bu.groups'));

    expect($user->fresh()->name)->toBe('Ada Lovelace')
        ->and($user->fresh()->timezone)->toBe('Europe/London')
        ->and($user->fresh()->onboarding_completed_at)->toBeInstanceOf(Carbon::class)
        ->and($team->fresh()->name)->toBe('Analytical Engines');
});

it('picks the newest owned team when a new account has no current team yet', function () {
    $user = User::factory()->create();
    Team::factory()->create(['user_id' => $user->id, 'name' => 'Older team']);
    $newest = Team::factory()->create(['user_id' => $user->id, 'name' => 'Newest team']);
    expect($user->current_team_id)->toBeNull();

    $this->actingAs($user)
        ->get(route('filament.app.pages.setup-account'))
        ->assertOk()
        ->assertSee('Newest team');

    expect($user->fresh()->current_team_id)->toBe($newest->id);
});
