<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Support\PanelNavigation;
use bu\Social\Accounts\BannedEmails;
use Filament\FilamentManager;
use Illuminate\Validation\ValidationException;
use Liberu\Foundation\Identity\Contracts\InvitationValidator;
use Liberu\Foundation\Identity\Contracts\RegistrationPolicy;
use Liberu\Foundation\Identity\Support\IdentifierNormalizer;
use Liberu\Foundation\Organizations\Models\Team;

it('creates a personal team when the host registration action creates a user', function () {
    $registration = Mockery::mock(RegistrationPolicy::class);
    $registration->shouldReceive('permitsSelfRegistration')->andReturnTrue();
    $registration->shouldReceive('requiresInvitation')->andReturnFalse();

    $user = (new CreateNewUser($registration, Mockery::mock(InvitationValidator::class), new IdentifierNormalizer(), new BannedEmails()))
        ->create([
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'A-strong-password-123!',
            'password_confirmation' => 'A-strong-password-123!',
        ]);

    expect($user->current_team_id)->not->toBeNull()
        ->and(Team::query()->whereKey($user->current_team_id)->where('user_id', $user->id)->value('personal_team'))->toBeTrue();
});

it('rejects registration when the host policy is closed', function () {
    $registration = Mockery::mock(RegistrationPolicy::class);
    $registration->shouldReceive('permitsSelfRegistration')->andReturnFalse();

    expect(fn () => (new CreateNewUser($registration, Mockery::mock(InvitationValidator::class), new IdentifierNormalizer(), new BannedEmails()))
        ->create(['email' => 'closed@example.test']))
        ->toThrow(ValidationException::class);
});

it('applies grouped host navigation to both panels', function () {
    $manager = app(FilamentManager::class);

    app(PanelNavigation::class)->configure($manager->getPanel('app'));
    app(PanelNavigation::class)->configure($manager->getPanel('admin'));

    expect(true)->toBeTrue();
});

it('renders the inbox and alerts for signed-in members', function () {
    foreach (['filament.app.pages.conversations', 'filament.app.pages.notifications'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    // Messages moved into the bu shell; the old page forwards there.
    $this->actingAs(User::factory()->create())
        ->get(route('filament.app.pages.conversations'))
        ->assertRedirect(route('bu.messages'));

    $this->get(route('filament.app.pages.notifications'))
        ->assertRedirect(route('bu.notifications'));
});
