<?php

use App\Models\User;
use bu\Social\Livewire\MemberProfile;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

beforeEach(function () {
    $profiles = app(ProfileRepository::class);
    $this->viewer = $profiles->forUser(User::factory()->create(['onboarding_completed_at' => now()])->getKey());
    $this->author = $profiles->forUser(User::factory()->create(['name' => 'Rowan Moon', 'onboarding_completed_at' => now()])->getKey());
    $this->author->update(['bio' => 'I study tarot and write about the seasons.']);
    $this->url = route('bu.profile', ['handle' => $this->author->handle]);
    $this->oldUrl = route('filament.app.pages.member-profile', ['profileId' => $this->author->getKey()]);
});

it('shows a friends-only bio once a friend request is accepted, and honors blocks in either direction', function () {
    $this->actingAs($this->viewer->user);
    $this->author->update(['visibility' => 'friends']);
    $request = Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $this->viewer->getKey(),
        'target_profile_id' => $this->author->getKey(),
        'relationship_type' => 'friend',
        'status' => 'pending',
    ]);
    $this->get($this->url)->assertOk()->assertDontSee($this->author->bio);
    $request->update(['status' => 'accepted']);
    $this->get($this->url)->assertOk()->assertSee($this->author->bio);
    $this->author->blockedProfiles()->attach($this->viewer->getKey());
    $this->get($this->url)->assertNotFound();
    $this->author->blockedProfiles()->detach($this->viewer->getKey());
    Block::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $this->viewer->getKey(),
        'target_profile_id' => $this->author->getKey(),
    ]);
    $this->get($this->url)->assertNotFound();
});

it('sends the old app profile address to the new one', function () {
    $this->actingAs($this->viewer->user);
    $this->get($this->oldUrl)->assertRedirect($this->url);

    $this->author->update(['visibility' => 'private']);
    $this->get($this->oldUrl)->assertNotFound();
});

it('keeps Circle, Unfriend, and the safety choices in one menu on another member\'s profile', function () {
    $this->actingAs($this->viewer->user);
    Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $this->viewer->getKey(),
        'target_profile_id' => $this->author->getKey(),
        'relationship_type' => 'friend',
        'status' => 'accepted',
    ]);

    Livewire::test(MemberProfile::class, ['handle' => $this->author->handle])
        ->assertSeeInOrder(['Add to your Circle', 'Unfriend', 'Report Rowan Moon', 'Mute Rowan Moon', 'Block Rowan Moon'])
        ->assertDontSee('More choices for')
        ->assertDontSee('Pause or close account');

    Livewire::test(MemberProfile::class, ['handle' => $this->viewer->handle])
        ->assertDontSee('Add to your Circle')
        ->assertDontSee('Report ');
});
