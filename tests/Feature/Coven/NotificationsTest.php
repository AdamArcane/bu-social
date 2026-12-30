<?php

use App\Models\User;
use bu\Social\Groups\GroupModeration;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Notifications;
use bu\Social\Livewire\Post;
use bu\Social\Notifications\Notifier;
use bu\Social\Privacy\Friendships;
use bu\Social\Safety\Mutes;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

/** @return array{User, Profile} */
function ntMember(string $name): array
{
    $user = buMember($name);

    test()->actingAs($user);

    return [$user, app(GetProfile::class)->forUser($user->getKey())];
}

function ntPost(User $author, string $body = 'A quiet morning.'): Publication
{
    Livewire::actingAs($author)->test(Composer::class)->set('body', $body)->set('audience', 'public')->call('publish')->assertHasNoErrors();

    return Publication::query()->where('body', $body)->firstOrFail();
}

/** @return Collection<int, SocialNotification> */
function ntFor(Profile $profile, ?string $kind = null)
{
    return SocialNotification::query()->where('profile_id', $profile->getKey())->when($kind, fn ($q) => $q->where('kind', $kind))->get();
}

function ntGroup(User $owner): Community
{
    $group = new Community();
    $group->forceFill(['id' => (string) Str::uuid(), 'owner_profile_id' => app(GetProfile::class)->forUser($owner->getKey())->getKey(), 'name' => 'Quiet Room', 'slug' => 'quiet-room', 'description' => 'A small room.', 'visibility' => 'private', 'managed' => true])->save();
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $group->owner_profile_id, 'role' => 'owner', 'status' => 'active']);

    return $group;
}

beforeEach(function () {
    [$this->ownerUser, $this->owner] = ntMember('Rowan Ash');
    [$this->anaUser, $this->ana] = ntMember('Ana Bell');
    [$this->benUser, $this->ben] = ntMember('Ben Cole');
});

describe('friend requests', function () {

    it('does not tell someone who muted the asker, and nobody is told', function () {
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        expect(app(Friendships::class)->request($this->ana, $this->owner))->toBe(Friendships::REQUESTED)
            ->and(ntFor($this->owner))->toHaveCount(0);
    });

    it('leaves out a request from someone since blocked', function () {
        app(Friendships::class)->request($this->ana, $this->owner);
        $this->owner->blockedProfiles()->attach($this->ana->getKey());

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)->assertDontSee('Ana Bell')->assertSee('All quiet');
    });
});

describe('reactions', function () {
    it('gathers likes on a post into one line and never counts the same person twice', function () {
        $post = ntPost($this->ownerUser);

        Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $post->getKey(), 'seen');
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $post->getKey(), null);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $post->getKey(), 'seen');
        Livewire::actingAs($this->benUser)->test(Post::class, ['post' => $post->getKey()])->call('react', $post->getKey(), 'seen');

        expect(ntFor($this->owner, Notifier::POST_REACTED))->toHaveCount(1);

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)
            ->assertSee('Ana Bell and Ben Cole reacted to your post.')->assertSee(route('bu.post', ['post' => $post->getKey()]), false);
    });

    it('is quiet for your own post and for someone the author muted', function () {
        $post = ntPost($this->ownerUser);
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        Livewire::actingAs($this->ownerUser)->test(Home::class)->call('react', $post->getKey(), 'seen');
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $post->getKey(), 'seen');

        expect(ntFor($this->owner))->toHaveCount(0);
    });

    it('drops a muted liker from a line already gathered', function () {
        $post = ntPost($this->ownerUser);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $post->getKey(), 'seen');
        Livewire::actingAs($this->benUser)->test(Home::class)->call('react', $post->getKey(), 'seen');
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)->assertSee('Ben Cole reacted to your post.')->assertDontSee('Ana Bell');
    });
});

describe('comments', function () {

    it('is quiet for your own comments and for someone the author muted', function () {
        $post = ntPost($this->ownerUser);
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        Livewire::actingAs($this->ownerUser)->test(Post::class, ['post' => $post->getKey()])->set('reply', 'Hello me.')->call('postReply');
        Livewire::actingAs($this->anaUser)->test(Post::class, ['post' => $post->getKey()])->set('reply', 'Hi.')->call('postReply');

        expect(ntFor($this->owner))->toHaveCount(0);
    });
});

describe('group join requests', function () {
    beforeEach(function () {
        $this->group = ntGroup($this->ownerUser);
        $this->moderation = app(GroupModeration::class);
        foreach ([$this->ana, $this->ben] as $applicant) {
            Membership::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $applicant->getKey(), 'role' => 'member', 'status' => 'pending']);
        }
    });

    it('says nothing for a group the member muted, or one that has since gone', function () {
        app(Mutes::class)->muteGroup($this->ana, (string) $this->group->getKey());
        $this->moderation->approve($this->ownerUser, $this->group, (string) $this->ana->getKey());
        expect(ntFor($this->ana))->toHaveCount(0);

        $this->moderation->approve($this->ownerUser, $this->group, (string) $this->ben->getKey());
        $this->group->delete();
        Livewire::actingAs($this->benUser)->test(Notifications::class)->assertDontSee('Quiet Room')->assertSee('All quiet');
    });
});

describe('the page', function () {

    it('never reads someone else’s notification', function () {
        app(Friendships::class)->request($this->ana, $this->owner);

        Livewire::actingAs($this->anaUser)->test(Notifications::class)->call('markRead', ntFor($this->owner)->first()->getKey())->assertNotFound();

        expect(ntFor($this->owner)->first()->state)->toBe('unread');
    });
});
