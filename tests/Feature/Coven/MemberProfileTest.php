<?php

use Coven\Social\Livewire\MemberProfile;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

beforeEach(function () {
    $profiles = app(ProfileRepository::class);
    $this->viewer = $profiles->forUser(covenMember('Ash Reed')->getKey());
    $this->member = $profiles->forUser(covenMember('Rowan Moon')->getKey());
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
        ->get(route('coven.profile', ['handle' => 'rowan_moon']))
        ->assertOk()
        ->assertSee('Edit profile')
        ->assertSee(route('filament.app.pages.edit-profile'), false)
        ->assertDontSee('wire:click="follow"', false);
});

it('links People results to the new profile', function () {
    $this->actingAs($this->viewer->user)
        ->get(route('coven.people', ['q' => 'rowan']))
        ->assertSee(route('coven.profile', ['handle' => 'rowan_moon']), false);
});
