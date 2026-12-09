<?php

use bu\Social\Livewire\MemberProfile;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

beforeEach(function () {
    $profiles = app(ProfileRepository::class);
    $this->viewer = $profiles->forUser(buMember('Ash Reed')->getKey());
    $this->member = $profiles->forUser(buMember('Rowan Moon')->getKey());
    $this->member->update(['handle' => 'rowan_moon', 'bio' => 'Gardener and slow walker.']);
});

it('shows a member at their handle, ignoring case', function () {
    $this->actingAs($this->viewer->user)
        ->get('/@ROWAN_MOON')
        ->assertOk()
        ->assertSee('Rowan Moon')
        ->assertSee('@rowan_moon')
        ->assertSee('Gardener and slow walker.')
        ->assertSee('Follow')
        ->assertDontSee($this->member->user->email);
});

it('returns not found for unknown handles', function () {
    $this->actingAs($this->viewer->user)->get('/@nobody_here')->assertNotFound();
});

it('lets a member follow and unfollow', function () {
    $this->actingAs($this->viewer->user);

    Livewire::test(MemberProfile::class, ['handle' => 'rowan_moon'])
        ->call('follow')
        ->assertSee('Following');

    expect(Relationship::query()->where('source_profile_id', $this->viewer->getKey())->where('status', 'accepted')->count())->toBe(1);

    Livewire::test(MemberProfile::class, ['handle' => 'rowan_moon'])
        ->call('unfollow')
        ->assertDontSee('Following');

    expect(Relationship::query()->where('source_profile_id', $this->viewer->getKey())->count())->toBe(0);
});

it('says when someone follows you back', function () {
    Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $this->member->getKey(),
        'target_profile_id' => $this->viewer->getKey(),
        'relationship_type' => 'follow',
        'status' => 'accepted',
    ]);

    $this->actingAs($this->viewer->user)->get('/@rowan_moon')->assertSee('Follows you');
});

it('offers your own profile for editing instead of following', function () {
    $this->actingAs($this->member->user)
        ->get(route('bu.profile', ['handle' => 'rowan_moon']))
        ->assertOk()
        ->assertSee('Edit profile')
        ->assertSee(route('bu.settings.profile'), false)
        ->assertDontSee('wire:click="follow"', false);
});

it('links People results to the new profile', function () {
    $this->actingAs($this->viewer->user)
        ->get(route('bu.people', ['q' => 'rowan']))
        ->assertSee(route('bu.profile', ['handle' => 'rowan_moon']), false);
});

describe('cover photo', function () {
    beforeEach(function () {
        Storage::fake('public');
        Storage::disk('public')->put('covers/rowan.webp', 'x');
    });

    it('shows a cover in a taller band, placed and zoomed as saved', function () {
        $this->member->update(['attributes' => ['pronouns' => 'he/him', 'cover_path' => 'covers/rowan.webp', 'cover_x' => 20.5, 'cover_y' => 80, 'cover_zoom' => 1.75]]);

        $this->actingAs($this->viewer->user)->get('/@rowan_moon')
            ->assertOk()
            ->assertSeeHtml('--cover-x: 20.5%; --cover-y: 80%; --cover-zoom: 1.75')
            ->assertSeeHtml('/storage/covers/rowan.webp')
            ->assertSeeHtml('aspect-[3/1]')
            ->assertSeeHtml('sm:aspect-[7/2]')
            ->assertDontSeeHtml('h-24 bg-gradient-to-br');
    });

    it('keeps the soft band when there is no cover', function () {
        $this->actingAs($this->viewer->user)->get('/@rowan_moon')
            ->assertOk()
            ->assertSeeHtml('h-24 bg-gradient-to-br')
            ->assertDontSeeHtml('--cover-x');
    });

    it('centres a cover saved without a position', function () {
        $this->member->update(['attributes' => ['cover_path' => 'covers/rowan.webp']]);

        $this->actingAs($this->viewer->user)->get('/@rowan_moon')->assertSeeHtml('--cover-x: 50%; --cover-y: 50%; --cover-zoom: 1');
    });

    it('shows the cover only to people who can see the rest of the profile', function () {
        $this->member->update(['attributes' => ['cover_path' => 'covers/rowan.webp']]);
        app(PrivacySettings::class)->setProfileLevel($this->member, Level::Friends);

        $this->actingAs($this->viewer->user)->get('/@rowan_moon')
            ->assertOk()
            ->assertDontSeeHtml('covers/rowan.webp')
            ->assertSeeHtml('h-24 bg-gradient-to-br');

        $this->actingAs($this->member->user)->get('/@rowan_moon')->assertSeeHtml('covers/rowan.webp');
    });
});
