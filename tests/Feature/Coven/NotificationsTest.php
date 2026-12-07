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
use bu\Social\Support\Navigation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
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
    it('tells the person asked, once, and links to the profile', function () {
        $friendships = app(Friendships::class);

        $friendships->request($this->ana, $this->owner);
        $friendships->cancel($this->ana, $this->owner);
        $friendships->request($this->ana, $this->owner);

        expect(ntFor($this->owner, Notifier::FRIEND_REQUEST))->toHaveCount(1)
            ->and(ntFor($this->ana))->toHaveCount(0);

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)
            ->assertSee('Ana Bell sent you a friend request.')
            ->assertSee(route('bu.profile', ['handle' => $this->ana->handle]), false);
    });

    it('does not tell someone who muted the asker, and nobody is told', function () {
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        expect(app(Friendships::class)->request($this->ana, $this->owner))->toBe(Friendships::REQUESTED)
            ->and(ntFor($this->owner))->toHaveCount(0);
    });

    it('tells the asker when the request is accepted, however it is accepted', function () {
        $friendships = app(Friendships::class);
        $friendships->request($this->ana, $this->owner);
        $friendships->accept($this->owner, $this->ana);

        $friendships->request($this->owner, $this->ben);
        $friendships->request($this->ben, $this->owner);

        Livewire::actingAs($this->anaUser)->test(Notifications::class)
            ->assertSee('Rowan Ash accepted your friend request.')->assertSee('You are friends now.');
        expect(ntFor($this->ben, Notifier::FRIEND_ACCEPTED))->toHaveCount(0)
            ->and(ntFor($this->owner, Notifier::FRIEND_ACCEPTED))->toHaveCount(1);
    });

    it('leaves out a request from someone since blocked', function () {
        app(Friendships::class)->request($this->ana, $this->owner);
        $this->owner->blockedProfiles()->attach($this->ana->getKey());

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)->assertDontSee('Ana Bell')->assertSee('All quiet');
    });
});

describe('likes', function () {
    it('gathers likes on a post into one line and never counts the same person twice', function () {
        $post = ntPost($this->ownerUser);

        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), false);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        Livewire::actingAs($this->benUser)->test(Post::class, ['post' => $post->getKey()])->call('toggleLike', $post->getKey(), true);

        expect(ntFor($this->owner, Notifier::POST_LIKED))->toHaveCount(1);

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)
            ->assertSee('Ana Bell and Ben Cole liked your post.')->assertSee(route('bu.post', ['post' => $post->getKey()]), false);
    });

    it('starts a new line once the old one is read, but not for someone already on it', function () {
        $post = ntPost($this->ownerUser);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        Livewire::actingAs($this->ownerUser)->test(Notifications::class)->call('markAllRead');

        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), false)->call('toggleLike', $post->getKey(), true);
        expect(ntFor($this->owner, Notifier::POST_LIKED))->toHaveCount(1);

        Livewire::actingAs($this->benUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        expect(ntFor($this->owner, Notifier::POST_LIKED))->toHaveCount(2)
            ->and(ntFor($this->owner, Notifier::POST_LIKED)->where('state', 'unread')->first()->payload['senders'])->toBe([(string) $this->ben->getKey()]);
    });

    it('is quiet for your own post and for someone the author muted', function () {
        $post = ntPost($this->ownerUser);
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        Livewire::actingAs($this->ownerUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);

        expect(ntFor($this->owner))->toHaveCount(0);
    });

    it('drops a muted liker from a line already gathered', function () {
        $post = ntPost($this->ownerUser);
        Livewire::actingAs($this->anaUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        Livewire::actingAs($this->benUser)->test(Home::class)->call('toggleLike', $post->getKey(), true);
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)->assertSee('Ben Cole liked your post.')->assertDontSee('Ana Bell');
    });
});

describe('comments', function () {
    it('names who commented and who replied', function () {
        $post = ntPost($this->ownerUser);

        Livewire::actingAs($this->anaUser)->test(Post::class, ['post' => $post->getKey()])->set('reply', 'Lovely.')->call('postReply');
        $comment = Engagement::query()->where('kind', 'comment')->firstOrFail();
        Livewire::actingAs($this->benUser)->test(Post::class, ['post' => $post->getKey()])->set('reply', 'Agreed!')->set('replyTo', $comment->getKey())->call('postReply');
        Livewire::actingAs($this->anaUser)->test(Post::class, ['post' => $post->getKey()])->set('reply', 'Self note.')->call('postReply');

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)
            ->assertSee('Ana Bell commented on your post.')->assertSee('Ben Cole commented on your post.');
        Livewire::actingAs($this->anaUser)->test(Notifications::class)->assertSee('Ben Cole replied to your comment.');
        expect(ntFor($this->ben))->toHaveCount(0);
    });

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

    it('tells an approved member and links to the group', function () {
        $this->moderation->approve($this->ownerUser, $this->group, (string) $this->ana->getKey());

        Livewire::actingAs($this->anaUser)->test(Notifications::class)
            ->assertSee('You are in Quiet Room.')->assertSee('Your request to join was approved.')
            ->assertSee(route('bu.groups.show', ['group' => 'quiet-room']), false);
    });

    it('tells a declined member plainly and points to other groups', function () {
        $this->moderation->decline($this->ownerUser, $this->group, (string) $this->ben->getKey());

        Livewire::actingAs($this->benUser)->test(Notifications::class)
            ->assertSee('Your request to join Quiet Room was not approved.')->assertSee(route('bu.groups'), false);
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
    it('reads a notification when it is opened and the rest with Mark all read', function () {
        $friendships = app(Friendships::class);
        $friendships->request($this->ana, $this->owner);
        $friendships->request($this->ben, $this->owner);
        $notifications = ntFor($this->owner, Notifier::FRIEND_REQUEST);

        $page = Livewire::actingAs($this->ownerUser)->test(Notifications::class)->assertSee('Mark all read')->assertSee('New');
        expect(Navigation::liveCounts()['notifications'])->toBe(2);

        $page->call('markRead', $notifications->first()->getKey());
        expect(ntFor($this->owner)->where('state', 'unread'))->toHaveCount(1);

        $page->call('markAllRead')->assertDontSee('Mark all read');
        expect(ntFor($this->owner)->where('state', 'unread'))->toHaveCount(0);
    });

    it('lets a notification with nowhere to go be put away too', function () {
        $notification = app(CreateNotification::class)->handle((string) $this->owner->getKey(), 'engagement.like');

        Livewire::actingAs($this->ownerUser)->test(Notifications::class)
            ->assertSee('Engagement.like')->assertSeeHtml('wire:click="markRead(\''.$notification->getKey().'\')"')
            ->call('markRead', $notification->getKey())->assertDontSeeHtml('wire:click="markRead');
    });

    it('never reads someone else’s notification', function () {
        app(Friendships::class)->request($this->ana, $this->owner);

        Livewire::actingAs($this->anaUser)->test(Notifications::class)->call('markRead', ntFor($this->owner)->first()->getKey())->assertNotFound();

        expect(ntFor($this->owner)->first()->state)->toBe('unread');
    });

    it('is calm when there is nothing to show', function () {
        $this->actingAs($this->ownerUser)->get(route('bu.notifications'))->assertOk()->assertSee('All quiet')->assertDontSee('Mark all read');
    });
});
