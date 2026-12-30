<?php

use bu\Social\Livewire\EditProfile;
use bu\Social\Support\ProfileCover;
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
        ->assertSee('Edit profile');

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

it('keeps guests out', function () {
    auth()->logout();

    $this->get(route('bu.settings.profile'))->assertRedirect(route('login'));
});

describe('cover photo', function () {
    beforeEach(function () {
        Storage::fake('public');
        $this->wide = fn (string $name = 'cover.jpg', int $width = 1600, int $height = 700) => UploadedFile::fake()->image($name, $width, $height);
    });

    it('saves a cover with its position and zoom, keeping the whole photo and other attributes', function () {
        $this->profile->update(['attributes' => ['pronouns' => 'she/her']]);

        Livewire::test(EditProfile::class)
            ->set('coverPhoto', ($this->wide)())
            ->set('coverX', 30)->set('coverY', 72.5)->set('coverZoom', 1.5)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('coverPhoto', null)
            ->assertSet('coverX', 30.0)->assertSet('coverY', 72.5)->assertSet('coverZoom', 1.5);

        $attributes = $this->profile->refresh()->attributes;

        expect($attributes['cover_path'])->toStartWith('covers/')->toEndWith('.webp')
            ->and($attributes)->toMatchArray(['pronouns' => 'she/her', 'cover_x' => 30.0, 'cover_y' => 72.5, 'cover_zoom' => 1.5]);
        Storage::disk('public')->assertExists($attributes['cover_path']);
        // No crop: a 1600 by 700 photo stays 1600 by 700.
        expect(array_slice(getimagesizefromstring(Storage::disk('public')->get($attributes['cover_path'])), 0, 2))->toBe([1600, 700]);
    });

    it('deletes the old file when the cover is replaced', function () {
        Livewire::test(EditProfile::class)->set('coverPhoto', ($this->wide)())->call('save');
        $old = ProfileCover::path($this->profile->refresh());

        Livewire::test(EditProfile::class)->set('coverPhoto', ($this->wide)('new.jpg'))->call('save')->assertHasNoErrors();

        $new = ProfileCover::path($this->profile->refresh());
        expect($new)->not->toBe($old);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    });

    it('removes the cover and its file, and the position with it, leaving other attributes', function () {
        $this->profile->update(['attributes' => ['pronouns' => 'she/her']]);
        Livewire::test(EditProfile::class)->set('coverPhoto', ($this->wide)())->set('coverX', 20)->call('save');
        $old = ProfileCover::path($this->profile->refresh());

        Livewire::test(EditProfile::class)
            ->call('clearCover')->assertSet('removeCover', true)
            ->call('save')->assertHasNoErrors()->assertSet('removeCover', false)->assertSet('coverX', 50);

        expect($this->profile->refresh()->attributes)
            ->toMatchArray(['pronouns' => 'she/her'])
            ->not->toHaveKeys(['cover_path', 'cover_x', 'cover_y', 'cover_zoom']);
        Storage::disk('public')->assertMissing($old);
    });

    it('accepts a cover only as JPEG, PNG or WebP', function () {
        Livewire::test(EditProfile::class)
            ->set('coverPhoto', UploadedFile::fake()->create('cover.gif', 100, 'image/gif'))
            ->assertHasErrors(['coverPhoto' => 'mimetypes']);
    });

    it('rejects a position or zoom outside the photo', function () {
        Livewire::test(EditProfile::class)
            ->set('coverX', 101)->call('save')->assertHasErrors(['coverX' => 'between'])
            ->set('coverX', 50)->set('coverY', -1)->call('save')->assertHasErrors(['coverY' => 'between'])
            ->set('coverY', 50)->set('coverZoom', 0.9)->call('save')->assertHasErrors(['coverZoom' => 'between'])
            ->set('coverZoom', 3.1)->call('save')->assertHasErrors(['coverZoom' => 'between'])
            ->set('coverZoom', 3)->call('save')->assertHasNoErrors();
    });
});
