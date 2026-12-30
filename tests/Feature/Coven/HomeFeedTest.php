<?php

use App\Models\User;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

function buProfile(User $user): Profile
{
    test()->actingAs($user);

    return app(GetProfile::class)->forUser($user->id);
}

function buFollow(Profile $follower, Profile $author, string $status = 'accepted'): void
{
    DB::table('social_graph_relationships')->insert([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $follower->id,
        'target_profile_id' => $author->id,
        'relationship_type' => 'follow',
        'status' => $status,
        'visibility' => 'followers',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function buShare(User $author, string $body, string $audience = 'public'): Publication
{
    Livewire::actingAs($author)->test(Composer::class)
        ->set('body', $body)
        ->set('audience', $audience)
        ->call('publish')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertDispatched('bu-post-published');

    return Publication::query()->latest('created_at')->firstOrFail();
}

it('keeps guests out of the home feed', function () {
    $this->get(route('bu.home'))->assertRedirect();
});

it('publishes a post and shows it to its author straight away', function () {
    $author = buMember();
    $publication = buShare($author, 'Went for a long walk by the sea today.');

    expect($publication->state)->toBe('published');

    Livewire::actingAs($author)->test(Home::class)
        ->assertSee('Went for a long walk by the sea today.');
});

it('fans a post out to accepted followers only', function () {
    $author = buMember('Author');
    $follower = buMember('Follower');
    $pending = buMember('Pending');
    $stranger = buMember('Stranger');

    $authorProfile = buProfile($author);
    buFollow(buProfile($follower), $authorProfile);
    buFollow(buProfile($pending), $authorProfile, 'pending');
    buProfile($stranger);

    $publication = buShare($author, 'Small wins count.');

    $viewers = FeedEntry::query()->where('item_id', $publication->id)->pluck('viewer_profile_id');

    expect($viewers->all())->toEqualCanonicalizing([
        $authorProfile->id,
        Profile::query()->where('user_id', $follower->id)->value('id'),
    ]);

    Livewire::actingAs($stranger)->test(Home::class)->assertDontSee('Small wins count.');
    Livewire::actingAs($follower)->test(Home::class)->assertSee('Small wins count.');
});

it('keeps a private post to its author', function () {
    $author = buMember('Author');
    $follower = buMember('Follower');
    buFollow(buProfile($follower), buProfile($author));

    $publication = buShare($author, 'Just a note to myself.', 'private');

    expect(FeedEntry::query()->where('item_id', $publication->id)->count())->toBe(1);
});

it('does not fan out to a follower the author has blocked', function () {
    $author = buMember('Author');
    $follower = buMember('Follower');
    $authorProfile = buProfile($author);
    $followerProfile = buProfile($follower);
    buFollow($followerProfile, $authorProfile);

    DB::table('social_profile_blocks')->insert([
        'blocker_profile_id' => $authorProfile->id,
        'blocked_profile_id' => $followerProfile->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $publication = buShare($author, 'Not for everyone.');

    expect(FeedEntry::query()->where('item_id', $publication->id)->where('viewer_profile_id', $followerProfile->id)->exists())->toBeFalse();
});
