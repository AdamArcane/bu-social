<?php

use App\Models\User;
use bu\Social\Encouragement\GentleNotifications;
use bu\Social\Feed\PostRemoval;
use bu\Social\Feed\PostRemovals;
use bu\Social\Filament\Posts\Pages\ListPosts;
use bu\Social\Filament\Posts\PostResource;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Livewire\Notifications;
use bu\Social\Livewire\Post;
use bu\Social\Livewire\ReportsQueue;
use bu\Social\Livewire\SafetySheet;
use bu\Social\Privacy\Friendships;
use bu\Social\Safety\Reports;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function removalMember(string $name, string $handle, ?string $email = null): Profile
{
    $user = User::factory()->create(array_filter(['name' => $name, 'email' => $email, 'onboarding_completed_at' => now()]));
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->fresh(['user']);
}

function removalPost(Profile $author, string $body): Publication
{
    Livewire::actingAs($author->user)->test(Composer::class)->set('body', $body)->call('publish')->assertHasNoErrors();

    return Publication::query()->where('author_profile_id', $author->getKey())->where('body', $body)->firstOrFail();
}

/** Livewire turns an abort() in a call into an error response; accept either, but insist on the status. */
function removalRefused(Closure $call, int $status): void
{
    try {
        $response = $call();
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe($status);

        return;
    }

    $response->assertStatus($status);
}

beforeEach(function () {
    config(['app.admin_emails' => ['keeper@example.test']]);
    $this->keeper = removalMember('Keeper', 'keeper', 'keeper@example.test');
    $this->ash = removalMember('Ash Reed', 'ash');
    $this->rowan = removalMember('Rowan Moon', 'rowan');

    test()->actingAs($this->ash->user);
    app(CreateRelationship::class)->follow($this->ash, $this->rowan);
    app(Friendships::class)->request($this->ash, $this->rowan);
    test()->actingAs($this->rowan->user);
    app(Friendships::class)->accept($this->rowan, $this->ash);
    app(CreateRelationship::class)->follow($this->rowan, $this->ash);
    // The friend request above notifies Rowan; these tests are about what removal adds to the list.
    SocialNotification::query()->delete();
});

describe('an author deleting their own post', function () {
    it('asks once, then hides the post everywhere', function () {
        $post = removalPost($this->rowan, 'A thought I have changed my mind about');
        $url = route('bu.post', ['post' => $post->id]);
        $photo = route('bu.post.photo', ['post' => $post->id]);
        $post->forceFill(['photo_path' => 'post-photos/gone.webp'])->save();

        Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('A thought I have changed my mind about');
        $this->actingAs($this->ash->user)->get($url)->assertOk();

        Livewire::actingAs($this->rowan->user)->test(SafetySheet::class)
            ->dispatch('bu-safety', action: 'delete-post', type: 'post', id: $post->id, handle: 'rowan', name: 'Rowan Moon')
            ->assertSet('open', true)
            ->assertSee('Delete this post?')
            ->call('confirmDelete')
            ->assertSet('open', false)
            ->assertSee('Your post was deleted.')
            ->assertDispatched('bu-safety-changed');

        Livewire::actingAs($this->ash->user)->test(Home::class)->assertDontSee('A thought I have changed my mind about');
        Livewire::actingAs($this->rowan->user)->test(Home::class)->assertDontSee('A thought I have changed my mind about');
        Livewire::actingAs($this->ash->user)->test(MemberProfile::class, ['handle' => 'rowan'])->assertDontSee('A thought I have changed my mind about');
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();
        $this->actingAs($this->rowan->user)->get($url)->assertNotFound();
        $this->actingAs($this->rowan->user)->get($photo)->assertNotFound();

        $removal = PostRemoval::query()->sole();
        expect($removal->publication_id)->toBe($post->id)
            ->and($removal->removed_by)->toBe(PostRemoval::AUTHOR)
            ->and($removal->actor_user_id)->toBe($this->rowan->user_id)
            ->and(Publication::withTrashed()->whereKey($post->id)->exists())->toBeTrue()
            ->and(SocialNotification::query()->where('kind', GentleNotifications::POST_REMOVED)->exists())->toBeFalse();
    });

    it('leaves an open post page by going home', function () {
        $post = removalPost($this->rowan, 'Gone in a moment');
        $page = Livewire::actingAs($this->rowan->user)->test(Post::class, ['post' => $post->id])->assertSee('Gone in a moment');

        $post->delete();

        $page->dispatch('bu-safety-changed')->assertRedirect(route('bu.home'));
    });

    it('offers Delete on your own posts and Report on other people\'s', function () {
        removalPost($this->rowan, 'Mine to delete');

        Livewire::actingAs($this->rowan->user)->test(Home::class)->assertSee('Delete post')->assertDontSee('Report this post');
        Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('Report this post')->assertDontSee('Delete post');
    });

    it('is refused for anyone else\'s post', function () {
        $post = removalPost($this->rowan, 'Not yours');

        removalRefused(fn () => Livewire::actingAs($this->ash->user)->test(SafetySheet::class)
            ->dispatch('bu-safety', action: 'delete-post', type: 'post', id: $post->id, handle: 'rowan', name: 'Rowan Moon'), 404);
        removalRefused(fn () => Livewire::actingAs($this->ash->user)->test(SafetySheet::class)->call('confirmDelete'), 404);
        $this->actingAs($this->ash->user);
        expect(fn () => app(PostRemovals::class)->byAuthor($this->ash, $post->id))->toThrow(ModelNotFoundException::class);

        expect(Publication::query()->whereKey($post->id)->exists())->toBeTrue()
            ->and(PostRemoval::query()->count())->toBe(0);
    });
});

describe('an administrator taking a post down from the report queue', function () {
    it('hides it everywhere, records who and why, and tells the author kindly', function () {
        $post = removalPost($this->rowan, 'Something that did not fit');
        $this->actingAs($this->ash->user);
        $report = app(Reports::class)->report($this->ash, 'post', $post->id, 'hate');

        Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)
            ->assertSee('Take down')
            ->set("reasons.{$report->id}", '  It was unkind to someone.  ')
            ->call('decide', $report->id, 'remove');

        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertNotFound();
        Livewire::actingAs($this->ash->user)->test(Home::class)->assertDontSee('Something that did not fit');
        Livewire::actingAs($this->ash->user)->test(MemberProfile::class, ['handle' => 'rowan'])->assertDontSee('Something that did not fit');

        $removal = PostRemoval::query()->sole();
        expect($removal->removed_by)->toBe(PostRemoval::ADMIN)
            ->and($removal->actor_user_id)->toBe($this->keeper->user_id)
            ->and($removal->reason)->toBe('It was unkind to someone.')
            ->and($removal->author_profile_id)->toBe($this->rowan->getKey());

        Livewire::actingAs($this->rowan->user)->test(Notifications::class)
            ->assertSee('One of your posts was taken down.')
            ->assertSee('It was unkind to someone.')
            ->assertSee(route('bu.guidelines'), false)
            ->assertDontSee('Ash Reed');
    });

    it('says nothing harsh when no reason is given', function () {
        $post = removalPost($this->rowan, 'Another one');
        $this->actingAs($this->ash->user);
        $report = app(Reports::class)->report($this->ash, 'post', $post->id, 'hate');

        Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->call('decide', $report->id, 'remove');

        expect(PostRemoval::query()->sole()->reason)->toBeNull();
        Livewire::actingAs($this->rowan->user)->test(Notifications::class)
            ->assertSee('One of your posts was taken down.')
            ->assertSee('Our guidelines explain how we look after each other here.');
    });

    it('is closed to people who are not administrators', function () {
        $post = removalPost($this->rowan, 'Still here');
        $this->actingAs($this->ash->user);
        $report = app(Reports::class)->report($this->ash, 'post', $post->id, 'hate');

        removalRefused(fn () => Livewire::actingAs($this->ash->user)->test(ReportsQueue::class), 403);
        removalRefused(fn () => app(PostRemovals::class)->takeDown($this->ash->user, $post), 403);

        expect(Publication::query()->whereKey($post->id)->exists())->toBeTrue()
            ->and(PostRemoval::query()->count())->toBe(0)
            ->and($report->fresh()->state)->toBe('open');
    });
});

describe('an administrator taking a post down from the admin panel', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('admin');
        Filament::setTenant(Team::factory()->create(['user_id' => $this->keeper->user_id]));
    });

    it('is closed to non-admins', function () {
        $this->actingAs($this->ash->user);

        expect(PostResource::canAccess())->toBeFalse();
    });

    it('lists posts, takes one down with a reason, and shows what happened', function () {
        $post = removalPost($this->rowan, 'Please take me down');
        $kept = removalPost($this->ash, 'Leave me be');
        $this->actingAs($this->keeper->user);
        expect(PostResource::canAccess())->toBeTrue()->and(PostResource::canCreate())->toBeFalse();

        Livewire::test(ListPosts::class)
            ->assertCanSeeTableRecords([$post, $kept])
            ->callTableAction('takeDown', $post, ['reason' => 'Not kind to someone.'])
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$post])
            ->filterTable('trashed', true)
            ->assertCanSeeTableRecords([$post, $kept])
            ->assertTableActionHidden('takeDown', $post);

        expect(Publication::query()->whereKey($post->id)->exists())->toBeFalse()
            ->and(Publication::query()->whereKey($kept->id)->exists())->toBeTrue();
        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertNotFound();
        expect(PostRemoval::query()->sole()->reason)->toBe('Not kind to someone.')
            ->and(SocialNotification::query()->where('profile_id', $this->rowan->getKey())->where('kind', GentleNotifications::POST_REMOVED)->count())->toBe(1);
    });

    it('says who removed what in the Status column', function () {
        $byAuthor = removalPost($this->rowan, 'Deleted by me');
        $byAdmin = removalPost($this->rowan, 'Taken down by the team');
        $legacy = removalPost($this->rowan, 'Removed some other way');
        app(PostRemovals::class)->byAuthor($this->rowan, $byAuthor->id);
        $this->actingAs($this->keeper->user);
        app(PostRemovals::class)->takeDown($this->keeper->user, $byAdmin);
        $legacy->delete();

        Livewire::test(ListPosts::class)->filterTable('trashed', true)
            ->assertSee('Deleted by author')->assertSee('Taken down')->assertSee('Removed some other way');
    });
});

it('does not link a notification to a post that is gone', function () {
    $post = removalPost($this->ash, 'Comment on me');
    $notification = app(CreateNotification::class)
        ->handle($this->ash->getKey(), 'post_comment', ['senders' => [(string) $this->rowan->getKey()], 'publication_id' => $post->id]);

    Livewire::actingAs($this->ash->user)->test(Notifications::class)->assertSee(route('bu.post', ['post' => $post->id]), false);

    $notification->forceFill(['state' => 'unread'])->save();
    $post->delete();

    Livewire::actingAs($this->ash->user)->test(Notifications::class)
        ->assertSee('Rowan Moon commented on your post.')->assertDontSee(route('bu.post', ['post' => $post->id]), false);
});
