<?php

use App\Models\User;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Livewire\People;
use bu\Social\Livewire\Post;
use bu\Social\Livewire\Privacy;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Friendships;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacyRefused;
use bu\Social\Privacy\PrivacySettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

/** @return array{0: User, 1: Profile} */
function privacyMember(string $name, ?string $handle = null): array
{
    $user = buMember($name);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle ?? Str::slug($name, '_')]);

    return [$user, $profile->refresh()];
}

function privacyFriends(Profile $a, Profile $b): void
{
    Relationship::query()->create([
        'id' => (string) Str::uuid(), 'source_profile_id' => $a->getKey(), 'target_profile_id' => $b->getKey(),
        'relationship_type' => 'friend', 'status' => 'accepted',
    ]);
    app(Closeness::class)->flush();
}

function privacyFollow(Profile $follower, Profile $author): void
{
    Relationship::query()->firstOrCreate(
        ['source_profile_id' => $follower->getKey(), 'target_profile_id' => $author->getKey(), 'relationship_type' => 'follow'],
        ['id' => (string) Str::uuid(), 'status' => 'accepted'],
    );
}

function privacyPost(User $author, string $body, Level $level): Publication
{
    Livewire::actingAs($author)->test(Composer::class)
        ->set('body', $body)->set('audience', $level->value)->call('publish')->assertHasNoErrors();

    return Publication::query()->where('body', $body)->sole();
}

function privacyBlock(Profile $blocker, Profile $blocked): void
{
    DB::table('social_profile_blocks')->insert([
        'blocker_profile_id' => $blocker->getKey(), 'blocked_profile_id' => $blocked->getKey(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    app(Closeness::class)->flush();
}

beforeEach(function () {
    [$this->ownerUser, $this->owner] = privacyMember('Willow Owner');
    [$this->circleUser, $this->circleMember] = privacyMember('Cedar Circle');
    [$this->friendUser, $this->friend] = privacyMember('Fern Friend');
    [$this->fofUser, $this->fof] = privacyMember('Moss Further');
    [$this->strangerUser, $this->stranger] = privacyMember('Slate Stranger');

    // Owner and Fern are friends, and Fern and Moss are friends. Cedar is in Owner's Circle only.
    privacyFriends($this->owner, $this->friend);
    privacyFriends($this->fof, $this->friend);
    DB::table('BU_circle_members')->insert(['owner_profile_id' => $this->owner->getKey(), 'member_profile_id' => $this->circleMember->getKey(), 'created_at' => now(), 'updated_at' => now()]);

    foreach ([$this->circleMember, $this->friend, $this->fof, $this->stranger] as $viewer) {
        privacyFollow($viewer, $this->owner);
    }
});

it('ranks each viewer by closeness, and a block beats everything', function () {
    $closeness = app(Closeness::class);
    $owner = (string) $this->owner->getKey();

    expect($closeness->levelOf((string) $this->circleMember->getKey(), $owner))->toBe(Level::Circle)
        ->and($closeness->levelOf((string) $this->friend->getKey(), $owner))->toBe(Level::Friends)
        ->and($closeness->levelOf((string) $this->fof->getKey(), $owner))->toBe(Level::FriendsOfFriends)
        ->and($closeness->levelOf((string) $this->stranger->getKey(), $owner))->toBe(Level::Everyone)
        ->and($closeness->rank($owner, $owner))->toBe(0);

    privacyBlock($this->owner, $this->friend);

    expect($closeness->rank((string) $this->friend->getKey(), $owner))->toBeNull()
        ->and($closeness->allows((string) $this->friend->getKey(), $owner, Level::Everyone))->toBeFalse();
});

it('shows each post only to the levels it was shared with, closest included', function (Level $level, array $sees) {
    privacyPost($this->ownerUser, 'A post for some', $level);

    $viewers = ['circle' => $this->circleUser, 'friend' => $this->friendUser, 'fof' => $this->fofUser, 'stranger' => $this->strangerUser];

    foreach ($viewers as $who => $user) {
        $home = Livewire::actingAs($user)->test(Home::class);
        in_array($who, $sees, true) ? $home->assertSee('A post for some') : $home->assertDontSee('A post for some');
    }

    Livewire::actingAs($this->ownerUser)->test(Home::class)->assertSee('A post for some');
})->with([
    'only me' => [Level::OnlyMe, []],
    'circle' => [Level::Circle, ['circle']],
    'friends' => [Level::Friends, ['circle', 'friend']],
    'friends of friends' => [Level::FriendsOfFriends, ['circle', 'friend', 'fof']],
    'everyone' => [Level::Everyone, ['circle', 'friend', 'fof', 'stranger']],
]);

it('lets a friend of a friend open and answer a post from someone they do not follow', function () {
    Relationship::query()->where('source_profile_id', $this->fof->getKey())->where('relationship_type', 'follow')->delete();
    $post = privacyPost($this->ownerUser, 'Anyone close enough may reply', Level::FriendsOfFriends);

    Livewire::actingAs($this->fofUser)->test(Home::class)->assertDontSee('Anyone close enough may reply');

    Livewire::actingAs($this->fofUser)->test(Post::class, ['post' => $post->getKey()])
        ->assertSee('Anyone close enough may reply')
        ->set('reply', 'Thinking of you.')
        ->call('postReply')
        ->assertHasNoErrors()
        ->call('react', $post->getKey(), 'seen');

    expect(Engagement::query()->where('target_id', $post->getKey())->count())->toBe(2);

    $this->actingAs($this->strangerUser)->get(route('bu.post', ['post' => $post->getKey()]))->assertNotFound();
    $open = privacyPost($this->ownerUser, 'Open to all', Level::Everyone);
    $this->actingAs($this->strangerUser)->get(route('bu.post', ['post' => $open->getKey()]))->assertOk();
});

it('reads posts the feed module still writes as followers as Friends', function () {
    $post = privacyPost($this->ownerUser, 'Written the old way', Level::Everyone);
    $post->update(['audience' => 'followers']);

    Livewire::actingAs($this->friendUser)->test(Home::class)->assertSee('Written the old way');
    Livewire::actingAs($this->strangerUser)->test(Home::class)->assertDontSee('Written the old way');

    expect(Level::read('followers'))->toBe(Level::Friends)
        ->and(Level::read('something-new'))->toBe(Level::OnlyMe)
        ->and(Level::read(null))->toBe(Level::OnlyMe);
});

it('fans a post out only to followers inside its level', function () {
    $post = privacyPost($this->ownerUser, 'Pushed to friends', Level::Friends);

    expect(FeedEntry::query()->where('item_id', $post->getKey())->pluck('viewer_profile_id')->all())
        ->toEqualCanonicalizing([$this->owner->getKey(), $this->circleMember->getKey(), $this->friend->getKey()]);
});

it('starts new posts at the member default, which the Privacy page changes', function () {
    Livewire::actingAs($this->ownerUser)->test(Composer::class)->assertSet('audience', Level::Friends->value);

    Livewire::actingAs($this->ownerUser)->test(Privacy::class)
        ->set('postDefault', Level::Circle->value)
        ->assertSet('saved', 'posts');

    Livewire::actingAs($this->ownerUser)->test(Composer::class)->assertSet('audience', Level::Circle->value);

    Livewire::actingAs($this->ownerUser)->test(Privacy::class)->set('postDefault', 'everyone-ish')->assertStatus(422);
});

it('keeps profile details to the chosen level, while anyone can still find the name', function () {
    $this->owner->update(['bio' => 'Learning to rest.']);

    Livewire::actingAs($this->ownerUser)->test(Privacy::class)
        ->set('profileLevel', Level::Friends->value)
        ->assertSet('saved', 'profile');

    expect($this->owner->refresh()->visibility)->toBe('friends');

    $this->actingAs($this->strangerUser)->get('/@willow_owner')
        ->assertOk()->assertSee('Willow Owner')->assertDontSee('Learning to rest.')
        ->assertSee('shares their profile with friends');

    $this->actingAs($this->friendUser)->get('/@willow_owner')->assertOk()->assertSee('Learning to rest.');

    Livewire::actingAs($this->strangerUser)->test(People::class)->set('query', 'willow')
        ->assertSee('Willow Owner')->assertDontSee('Learning to rest.');

    privacyBlock($this->stranger, $this->owner);
    $this->actingAs($this->ownerUser)->get('/@slate_stranger')->assertNotFound();
});

it('lists a member own posts on their profile, each at its level', function () {
    privacyPost($this->ownerUser, 'For everyone to read', Level::Everyone);
    privacyPost($this->ownerUser, 'For my friends', Level::Friends);

    Livewire::actingAs($this->strangerUser)->test(MemberProfile::class, ['handle' => 'willow_owner'])
        ->assertSee('For everyone to read')->assertDontSee('For my friends');

    Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => 'willow_owner'])
        ->assertSee('For everyone to read')->assertSee('For my friends');
});

it('runs a friend request from ask to accept, and accepting follows both ways', function () {
    [$askerUser, $asker] = privacyMember('Ivy Asker');

    Livewire::actingAs($askerUser)->test(MemberProfile::class, ['handle' => 'slate_stranger'])
        ->call('addFriend')
        ->assertSee('Requested');

    Livewire::actingAs($this->strangerUser)->test(People::class)
        ->assertSee('Someone would like to be friends')
        ->assertSee('Ivy Asker')
        ->call('acceptFriend', (string) $asker->getKey())
        ->assertDontSee('Someone would like to be friends');

    $friendships = app(Friendships::class);
    expect($friendships->status($asker, $this->stranger))->toBe(Friendships::FRIENDS)
        ->and(Relationship::query()->where(['relationship_type' => 'follow', 'source_profile_id' => $asker->getKey(), 'target_profile_id' => $this->stranger->getKey()])->exists())->toBeTrue()
        ->and(Relationship::query()->where(['relationship_type' => 'follow', 'source_profile_id' => $this->stranger->getKey(), 'target_profile_id' => $asker->getKey()])->exists())->toBeTrue();

    Livewire::actingAs($askerUser)->test(MemberProfile::class, ['handle' => 'slate_stranger'])
        ->assertSee('Friends')
        ->call('unfriend');

    expect($friendships->status($asker, $this->stranger))->toBe(Friendships::NONE)
        ->and(Relationship::query()->where(['relationship_type' => 'follow', 'source_profile_id' => $asker->getKey()])->exists())->toBeTrue();
});

it('shows a friend\'s posts on Home even without a follow, but not a stranger\'s', function () {
    Relationship::query()->where('relationship_type', 'follow')->delete();
    $post = privacyPost($this->ownerUser, 'Posted for friends', Level::Friends);
    privacyPost($this->strangerUser, 'Posted for everyone', Level::Everyone);

    Livewire::actingAs($this->friendUser)->test(Home::class)
        ->assertSee($post->body)
        ->assertDontSee('Posted for everyone');
    Livewire::actingAs($this->fofUser)->test(Home::class)->assertDontSee($post->body);
});

it('gives every accepted friendship the follows it lacks, and leaves existing follows alone', function () {
    Relationship::query()->where('relationship_type', 'follow')->delete();
    privacyFollow($this->friend, $this->owner);

    (require base_path('packages/bu-social/database/migrations/2026_12_09_150000_follow_existing_friends.php'))->up();

    $follows = fn (Profile $from, Profile $to): int => Relationship::query()
        ->where(['relationship_type' => 'follow', 'status' => 'accepted', 'source_profile_id' => $from->getKey(), 'target_profile_id' => $to->getKey()])->count();

    expect($follows($this->owner, $this->friend))->toBe(1)
        ->and($follows($this->friend, $this->owner))->toBe(1)
        ->and($follows($this->fof, $this->friend))->toBe(1)
        ->and($follows($this->friend, $this->fof))->toBe(1)
        ->and($follows($this->stranger, $this->owner))->toBe(0);
});

it('declines quietly, lets the asker withdraw, and turns a crossed request into a friendship', function () {
    [, $asker] = privacyMember('Ivy Asker');
    $friendships = app(Friendships::class);

    $friendships->request($asker, $this->stranger);
    $friendships->decline($this->stranger, $asker);

    expect($friendships->status($asker, $this->stranger))->toBe(Friendships::REQUESTED)
        ->and($friendships->status($this->stranger, $asker))->toBe(Friendships::NONE)
        ->and($friendships->incoming($this->stranger))->toBeEmpty()
        ->and($friendships->request($asker, $this->stranger))->toBe(Friendships::REQUESTED);

    $friendships->cancel($asker, $this->stranger);
    expect($friendships->status($asker, $this->stranger))->toBe(Friendships::NONE);

    $friendships->request($asker, $this->stranger);
    expect($friendships->request($this->stranger, $asker))->toBe(Friendships::FRIENDS);

    expect(fn () => $friendships->accept($this->stranger, $asker))->toThrow(PrivacyRefused::class)
        ->and(fn () => $friendships->request($asker, $asker))->toThrow(PrivacyRefused::class);

    privacyBlock($this->owner, $this->stranger);
    expect(fn () => $friendships->request($this->stranger, $this->owner))->toThrow(PrivacyRefused::class);
});

it('accepts and declines from the profile page too', function () {
    [$askerUser, $asker] = privacyMember('Ivy Asker');
    app(Friendships::class)->request($asker, $this->stranger);

    Livewire::actingAs($this->strangerUser)->test(MemberProfile::class, ['handle' => 'ivy_asker'])
        ->assertSee('Accept friend')
        ->call('declineFriend')
        ->assertSee('Add friend');

    Livewire::actingAs($askerUser)->test(MemberProfile::class, ['handle' => 'slate_stranger'])
        ->assertSee('Requested')
        ->call('cancelRequest')
        ->assertSee('Add friend');

    app(Friendships::class)->request($asker, $this->stranger);
    Livewire::actingAs($this->strangerUser)->test(MemberProfile::class, ['handle' => 'ivy_asker'])
        ->call('acceptFriend')
        ->assertSee('Friends');
});

it('keeps the Circle private, small, and out of reach of blocks', function () {
    config(['bu.privacy.circle_limit' => 2]);
    [, $extra] = privacyMember('Ash Extra');
    $circle = app(Circle::class);

    Livewire::actingAs($this->ownerUser)->test(MemberProfile::class, ['handle' => 'fern_friend'])
        ->call('addToCircle')
        ->assertSee('In your Circle');

    expect($circle->count($this->owner))->toBe(2);

    Livewire::actingAs($this->ownerUser)->test(MemberProfile::class, ['handle' => 'ash_extra'])
        ->call('addToCircle')
        ->assertSee('Your Circle is full at 2 people');

    // Cedar is never told, and sees no Circle badge about themselves.
    $this->actingAs($this->circleUser)->get('/@willow_owner')->assertDontSee('In your Circle');

    Livewire::actingAs($this->ownerUser)->test(Privacy::class)
        ->assertSee('Cedar Circle')
        ->call('removeFromCircle', (string) $this->circleMember->getKey())
        ->assertDontSee('Cedar Circle')
        ->set('find', 'ash')
        ->assertSee('Ash Extra')
        ->call('addToCircle', (string) $extra->getKey())
        ->assertSee('Ash Extra');

    expect($circle->includes($this->owner, $extra))->toBeTrue()
        ->and(fn () => $circle->add($this->owner, $this->owner))->toThrow(PrivacyRefused::class);

    privacyBlock($this->stranger, $this->owner);
    $circle->remove($this->owner, $extra);
    expect(fn () => $circle->add($this->owner, $this->stranger))->toThrow(PrivacyRefused::class);
});

it('suggests friends for the Circle before anything is typed', function () {
    Livewire::actingAs($this->ownerUser)->test(Privacy::class)
        ->assertSee('Your friends')
        ->assertSee('Fern Friend')
        ->assertSee('Who can see your profile')
        ->assertSee('New posts start as');
});

it('validates profile levels and keeps a profile from being only me', function () {
    $settings = app(PrivacySettings::class);

    expect(fn () => $settings->setProfileLevel($this->owner, Level::OnlyMe))->toThrow(InvalidArgumentException::class);

    $this->owner->update(['visibility' => 'private']);
    expect($settings->profileLevel($this->owner->refresh()))->toBe(Level::Circle);

    Livewire::actingAs($this->ownerUser)->test(Privacy::class)->set('profileLevel', Level::OnlyMe->value)->assertStatus(422);
});

it('moves the old values to the nearest level that is no wider', function () {
    $post = privacyPost($this->ownerUser, 'Old followers post', Level::Everyone);
    $post->update(['audience' => 'followers']);
    $this->friend->update(['visibility' => 'followers']);
    $this->stranger->update(['visibility' => 'private']);

    $migration = require base_path('packages/bu-social/database/migrations/2026_12_06_200100_move_to_coven_privacy_levels.php');
    $migration->up();

    expect($post->refresh()->audience)->toBe('friends')
        ->and($this->friend->refresh()->visibility)->toBe('friends')
        ->and($this->stranger->refresh()->visibility)->toBe('circle')
        ->and($this->owner->refresh()->visibility)->toBe('public');

    $migration->down();

    expect($post->refresh()->audience)->toBe('followers')
        ->and($this->stranger->refresh()->visibility)->toBe('private');
});
