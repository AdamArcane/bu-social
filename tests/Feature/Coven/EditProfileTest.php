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
        ->assertDontSee('Choose what reaches you')
        ->assertDontSee('Remove your profile, posts and photos for good')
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

    it('moves a saved cover without uploading it again', function () {
        Livewire::test(EditProfile::class)->set('coverPhoto', ($this->wide)())->call('save');
        $path = ProfileCover::path($this->profile->refresh());

        Livewire::test(EditProfile::class)
            ->assertSet('coverX', 50.0)
            ->set('coverX', 10)->set('coverZoom', 2)->call('save')->assertHasNoErrors();

        expect(ProfileCover::path($this->profile->refresh()))->toBe($path)
            ->and($this->profile->attributes)->toMatchArray(['cover_x' => 10.0, 'cover_zoom' => 2.0]);
        expect(Storage::disk('public')->allFiles('covers'))->toHaveCount(1);
    });

    it('starts a newly chosen photo centred and unzoomed', function () {
        Livewire::test(EditProfile::class)
            ->set('coverX', 5)->set('coverY', 95)->set('coverZoom', 2.5)
            ->set('coverPhoto', ($this->wide)())
            ->assertSet('coverX', 50)->assertSet('coverY', 50)->assertSet('coverZoom', 1)
            ->assertSet('removeCover', false);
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

    it('undoes a chosen cover and goes back to the saved one', function () {
        Livewire::test(EditProfile::class)->set('coverPhoto', ($this->wide)())->set('coverX', 25)->call('save');

        Livewire::test(EditProfile::class)
            ->set('coverPhoto', ($this->wide)('other.jpg'))->set('coverX', 90)
            ->call('clearCover')
            ->assertSet('coverPhoto', null)->assertSet('removeCover', false)->assertSet('coverX', 25.0);
    });

    it('leaves a profile with no cover and no other attributes untouched', function () {
        Livewire::test(EditProfile::class)->call('save')->assertHasNoErrors();

        expect(ProfileCover::path($this->profile->refresh()))->toBeNull()
            ->and(Storage::disk('public')->allFiles('covers'))->toBe([]);
    });

    it('checks a cover as soon as it is chosen, and does not keep one that cannot be used', function () {
        Livewire::test(EditProfile::class)
            ->set('coverPhoto', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->assertHasErrors(['coverPhoto' => 'image'])
            ->assertSet('coverPhoto', null)
            ->set('coverPhoto', ($this->wide)('small.jpg', 400, 300))
            ->assertHasErrors(['coverPhoto' => 'dimensions'])
            ->set('coverPhoto', ($this->wide)('tall.jpg', 700, ProfileCover::MAX_EDGE + 1))
            ->assertHasErrors(['coverPhoto' => 'dimensions'])
            ->set('coverPhoto', ($this->wide)('huge.jpg')->size(ProfileCover::MAX_KILOBYTES + 500))
            ->assertHasErrors(['coverPhoto' => 'max']);

        expect(ProfileCover::path($this->profile->refresh()))->toBeNull();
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

    it('shows the band with the photo and a way to move and zoom it', function () {
        Livewire::test(EditProfile::class)
            ->assertSee('Add a cover photo')
            ->assertDontSee('Drag to move it')
            ->set('coverPhoto', ($this->wide)())
            ->assertSee('Change cover')
            ->assertSee('Drag to move it')
            ->assertSeeHtml('type="range"')
            ->assertSeeHtml('aspect-[3/1]')
            ->assertSee('Undo');
    });
});
