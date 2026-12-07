<?php

use bu\Social\Livewire\EditProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = buMember('Amber Lee');
    $this->profile = app(ProfileRepository::class)->forUser($this->user->getKey());
    $this->profile->update(['handle' => 'amber_lee', 'bio' => 'Real stories.']);
    $this->actingAs($this->user);
});

it('opens Edit profile inside the shell with the member details filled in', function () {
    $this->get(route('bu.settings.profile'))
        ->assertOk()
        ->assertSee('Edit profile')
        ->assertSee('Who can see your profile')
        ->assertSee(route('bu.privacy'), false)
        ->assertSee(route('profile.show'), false);

    Livewire::test(EditProfile::class)
        ->assertSet('name', 'Amber Lee')
        ->assertSet('handle', 'amber_lee')
        ->assertSet('bio', 'Real stories.');
});

it('saves name, handle, bio and photo, and says so', function () {
    Storage::fake('public');

    Livewire::test(EditProfile::class)
        ->set('name', '  Amber  ')
        ->set('handle', '@Amber_Light')
        ->set('bio', '  A lighthouse, not a coach.  ')
        ->set('photo', UploadedFile::fake()->image('me.jpg', 200, 200))
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', true)
        ->assertSet('photo', null)
        ->assertSee('Saved');

    $profile = $this->profile->refresh();

    expect($this->user->fresh()->name)->toBe('Amber')
        ->and($profile->handle)->toBe('amber_light')
        ->and($profile->bio)->toBe('A lighthouse, not a coach.')
        ->and($profile->avatar_path)->toStartWith('avatars/');

    Storage::disk('public')->assertExists($profile->avatar_path);
});

it('removes a photo and deletes the old upload', function () {
    Storage::fake('public');
    $old = UploadedFile::fake()->image('old.jpg', 200, 200)->store('avatars', 'public');
    $this->profile->update(['avatar_path' => $old]);

    Livewire::test(EditProfile::class)
        ->call('clearPhoto')
        ->assertSet('removePhoto', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->profile->refresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing($old);
});

it('undoes a chosen photo before saving', function () {
    Storage::fake('public');

    Livewire::test(EditProfile::class)
        ->set('photo', UploadedFile::fake()->image('me.jpg', 200, 200))
        ->call('clearPhoto')
        ->assertSet('photo', null)
        ->assertSet('removePhoto', false);
});

it('explains a handle that is taken, malformed or empty', function () {
    $other = app(ProfileRepository::class)->forUser(buMember('Rowan Moon')->getKey());
    $other->update(['handle' => 'rowan_moon']);

    Livewire::test(EditProfile::class)
        ->set('handle', 'rowan_moon')->call('save')->assertHasErrors(['handle' => 'unique'])
        ->set('handle', 'no spaces!')->call('save')->assertHasErrors(['handle' => 'regex'])
        ->set('handle', '')->call('save')->assertHasErrors(['handle' => 'required'])
        ->set('name', '')->call('save')->assertHasErrors(['name' => 'required']);

    expect($this->profile->refresh()->handle)->toBe('amber_lee');
});

it('checks a photo as soon as it is chosen', function () {
    Storage::fake('public');

    Livewire::test(EditProfile::class)
        ->set('photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
        ->assertHasErrors(['photo' => 'image']);
});

it('sends the old /app Edit profile page and the account menu to the shell page', function () {
    $this->get(route('filament.app.pages.edit-profile'))->assertRedirect(route('bu.settings.profile'));

    $this->get(route('bu.home'))->assertSee(route('bu.settings.profile'), false);
});

it('keeps Edit profile to profile fields, with no list of other settings', function () {
    $this->get(route('bu.settings.profile'))->assertOk()
        ->assertDontSee('More settings')
        ->assertDontSee('Notifications')
        ->assertDontSee('Delete your account')
        ->assertDontSee('buLiveSwitch', false);
});

it('keeps guests out', function () {
    auth()->logout();

    $this->get(route('bu.settings.profile'))->assertRedirect(route('login'));
});

it('offers the appearance switch, starting light', function () {
    $this->get(route('bu.settings.profile'))
        ->assertSee('role="radiogroup"', false)
        ->assertSee("localStorage.getItem('filament:theme:mode') || 'light'", false);
});
