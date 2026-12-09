<?php

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Models\User;
use bu\Social\Livewire\MemberProfile;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Feed\Filament\Pages\Entries;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Filament\Pages\EditProfile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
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

it('links authors from the feed, discussion list, and replies to their member profile', function () {
    $this->seed(StarterGroupsSeeder::class);
    $group = Community::query()->where('slug', 'work-in-progress')->firstOrFail();
    foreach ([$this->viewer, $this->author] as $profile) {
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
    }
    $post = GroupDiscussion::query()->create([
        'community_id' => $group->getKey(),
        'profile_id' => $this->author->getKey(),
        'title' => 'Seasonal reading',
        'body' => 'My latest notes.',
    ]);
    StarterGroupReply::query()->create([
        'community_id' => $group->getKey(),
        'profile_id' => $this->author->getKey(),
        'group_discussion_id' => $post->getKey(),
        'body' => 'A follow-up.',
    ]);

    $this->get($this->url)->assertRedirect(route('login'));
    $this->actingAs($this->viewer->user);
    $feed = route('bu.home');
    $groupUrl = route('bu.groups.show', ['group' => $group->slug]);
    $threadUrl = route('bu.groups.discussion', ['group' => $group->slug, 'discussion' => $post->getKey()]);
    $this->get($feed)->assertOk()->assertSee($this->url);
    $this->get($groupUrl)->assertOk()->assertSee($this->url);
    $thread = $this->get($threadUrl)->assertOk()->assertSee('A follow-up.');
    expect(substr_count($thread->getContent(), $this->url))->toBe(2);
    $this->get($this->url)->assertOk()->assertSee('Rowan Moon')->assertSee('@'.$this->author->handle)
        ->assertSee($this->author->bio)->assertDontSee($this->author->user->email);

    // A Circle-only profile can still be found and opened, but keeps its bio to the Circle.
    $this->author->update(['visibility' => 'circle']);
    $this->get($feed)->assertSee('Rowan Moon')->assertSee($this->url);
    $this->get($this->url)->assertOk()->assertSee('Rowan Moon')->assertDontSee($this->author->bio);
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

it('lets members view their private profile and update the bio with their existing handle', function () {
    $this->actingAs($this->author->user);
    $this->author->update(['visibility' => 'circle']);
    $this->get($this->url)->assertOk()->assertSee(route('bu.settings.profile'));

    Livewire::test(EditProfile::class)->set('data.bio', 'A new introduction.')->call('save')->assertHasNoErrors();
    $this->get($this->url)->assertSee('A new introduction.');
});

it('follows and unfollows a member from their profile', function () {
    $this->actingAs($this->viewer->user);
    $feedUrl = route('bu.home');

    $this->actingAs($this->author->user);
    Livewire::test(Entries::class)
        ->set('body', 'A post for my followers')
        ->call('publish')->assertHasNoErrors();

    // The module's composer shares with "followers", which bu reads as Friends. This test is
    // about following, so the post is opened up to everyone.
    Publication::query()->where('body', 'A post for my followers')->update(['audience' => 'public']);

    $this->actingAs($this->viewer->user);
    $this->get($feedUrl)->assertDontSee('A post for my followers');

    $page = Livewire::test(MemberProfile::class, ['handle' => $this->author->handle]);
    $page->call('follow')->call('follow')->assertSee('Following');
    $this->get($feedUrl)->assertSee('A post for my followers')->assertSee($this->url);

    $page->call('unfollow')->assertDontSee('Following');
    $this->get($feedUrl)->assertDontSee('A post for my followers');

    $this->author->blockedProfiles()->attach($this->viewer->getKey());
    $page->call('follow')->assertStatus(404);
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
