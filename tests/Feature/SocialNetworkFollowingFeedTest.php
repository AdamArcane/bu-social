<?php

use App\Models\User;
use bu\Social\Livewire\Home;
use bu\Social\Notifications\Notifier;
use bu\Social\Privacy\Level;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Actions\GetFollowingPosts;
use Liberu\SocialNetwork\Feed\Filament\Pages\Entries;
use Liberu\SocialNetwork\Notifications\Filament\Pages\Notifications;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Actions\RemoveFollow;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

it('publishes a text post from the signed-in account and shows it in the feed', function (): void {
    $this->actingAs($user = User::factory()->create());
    // The old feed address now opens the bu home, where members write posts.
    $this->get('/app/entries')->assertRedirect(route('bu.home'));

    Livewire::test(Entries::class)
        ->set('body', '   ')
        ->call('publish')
        ->assertHasErrors(['body' => 'required'])
        ->set('body', 'Hello from my feed')
        ->call('publish')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSee('Hello from my feed');

    $post = Publication::query()->sole();
    expect($post->state)->toBe('published')
        ->and($post->audience)->toBe('followers')
        ->and($post->author->user_id)->toBe($user->getKey());
});

it('shows only visible text posts from the viewer and followed profiles in publication order', function (): void {
    $this->actingAs($user = User::factory()->create());
    $profile = fn (User $owner, string $handle) => Profile::query()->create([
        'id' => (string) Str::uuid(),
        'user_id' => $owner->getKey(),
        'handle' => $handle,
    ]);

    $viewer = $profile($user, 'viewer');
    $followed = $profile(User::factory()->create(), 'followed');
    $stranger = $profile(User::factory()->create(), 'stranger');
    $blocked = $profile(User::factory()->create(), 'blocked');
    foreach ([$followed, $blocked] as $target) {
        Relationship::query()->create([
            'id' => (string) Str::uuid(),
            'source_profile_id' => $viewer->getKey(),
            'target_profile_id' => $target->getKey(),
            'relationship_type' => 'follow',
            'status' => 'accepted',
        ]);
    }
    Block::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $blocked->getKey(),
        'target_profile_id' => $viewer->getKey(),
    ]);

    $post = fn (Profile $author, string $body, array $overrides = []) => Publication::query()->create(array_replace([
        'id' => (string) Str::uuid(),
        'author_profile_id' => $author->getKey(),
        'body' => $body,
        'kind' => 'post',
        'state' => 'published',
        'audience' => 'public',
        'published_at' => now()->subMinute(),
    ], $overrides));

    $post($viewer, 'My older post', ['audience' => 'private', 'published_at' => now()->subHour()]);
    $post($followed, 'Newer followed post', ['audience' => 'followers']);
    $post($followed, 'Private followed post', ['audience' => 'private']);
    $post($followed, 'Draft followed post', ['state' => 'draft']);
    $post($followed, 'Future followed post', ['published_at' => now()->addHour()]);
    $post($followed, 'Deleted followed post')->delete();
    $post($stranger, 'Unfollowed post');
    $post($blocked, 'Blocked post');

    $feed = app(GetFollowingPosts::class);
    expect($feed->handle($viewer)->pluck('body')->all())->toBe(['Newer followed post', 'My older post']);

    $publishedAt = now();
    foreach (range(1, 20) as $number) {
        $post($followed, "Same timestamp post {$number}", ['published_at' => $publishedAt]);
    }

    $firstPage = $feed->handle($viewer);
    expect($firstPage->count())->toBe(20);

    Livewire::test(Entries::class)
        ->assertDontSee('My older post')
        ->call('setPage', $firstPage->nextCursor()->encode(), 'posts')
        ->assertSeeInOrder(['Newer followed post', 'My older post'])
        ->assertDontSee('Same timestamp post')
        ->set('body', 'A post from page two')
        ->call('publish')
        ->assertSee('A post from page two')
        ->assertDontSee('My older post');

    $this->expectException(AuthorizationException::class);
    $feed->handle($followed);
});

it('reacts to a followed post and notifies the right members when a conversation starts', function (): void {
    $get = app(GetProfile::class);
    $this->actingAs($authorUser = User::factory()->create());
    $author = $get->forUser($authorUser->getKey());
    Livewire::test(Entries::class)->set('body', 'A conversation starter')->call('publish')->assertHasNoErrors();
    $post = Publication::query()->sole();

    $this->actingAs($readerUser = User::factory()->create());
    $reader = $get->forUser($readerUser->getKey());
    app(CreateRelationship::class)->follow($reader, $author);

    $feed = Livewire::withQueryParams(['post' => $post->getKey()])->test(Entries::class);
    // Members react in bu, which shows a post only at a closeness level, so open it up for the reactions.
    $post->forceFill(['audience' => Level::Everyone->value])->save();
    $reactions = fn () => Engagement::query()->where(['kind' => 'reaction', 'target_id' => $post->getKey()]);
    $react = fn (?string $reaction) => Livewire::test(Home::class)->call('react', $post->getKey(), $reaction);
    $react('seen')->assertOk();
    $react('seen');
    expect($reactions()->count())->toBe(1)->and($reactions()->sole()->reaction_type)->toBe('seen')
        ->and($reactions()->sole()->actor_profile_id)->toBe($reader->getKey());
    $react('hug');
    expect($reactions()->count())->toBe(1)->and($reactions()->sole()->reaction_type)->toBe('hug');
    $react(null);
    expect($reactions()->count())->toBe(0);
    $react('proud');
    expect($reactions()->sole()->reaction_type)->toBe('proud');

    $reacted = SocialNotification::query()->sole();
    expect($reacted->profile_id)->toBe($author->getKey())->and($reacted->kind)->toBe(Notifier::POST_REACTED);
    $post->forceFill(['audience' => 'followers'])->save();

    $feed->set('commentBody', 'Thanks for sharing')->call('submitComment')->assertHasNoErrors()->assertSee('Thanks for sharing');

    $comment = Engagement::query()->where('kind', 'comment')->sole();
    $notification = SocialNotification::query()->where('kind', 'post_comment')->sole();
    expect($notification->profile_id)->toBe($author->getKey())->and($notification->kind)->toBe('post_comment');

    $this->actingAs($authorUser);
    Livewire::test(Notifications::class)
        ->call('openPost', $notification->getKey())
        ->assertRedirect(route('filament.app.pages.entries', ['post' => $post->getKey()]));
    expect($notification->refresh()->state)->toBe('read');

    Livewire::withQueryParams(['post' => $post->getKey()])->test(Entries::class)
        ->set('replyTo', $comment->getKey())->set('commentBody', 'You are welcome')
        ->call('submitComment')->assertHasNoErrors()->assertSee('You are welcome');

    expect(SocialNotification::query()
        ->where('profile_id', $reader->getKey())->sole()->kind)->toBe('comment_reply')
        ->and(SocialNotification::query()->where('profile_id', $author->getKey())->pluck('kind')->sort()->values()->all())
        ->toBe([Notifier::POST_REACTED, 'post_comment']);

    $this->actingAs($readerUser);
    app(RemoveFollow::class)->handle($reader, $author);
    $react('seen')->assertNotFound();
    $this->get(route('filament.app.pages.entries', ['post' => $post->getKey()]))
        ->assertRedirect(route('bu.post', ['post' => $post->getKey()]));
    $readerUser->forceFill(['onboarding_completed_at' => now()])->save();
    $this->get(route('bu.post', ['post' => $post->getKey()]))->assertNotFound();
});

it('serves a captionless photo with alt text only to members who can see the post', function (): void {
    Storage::fake('local');
    $get = app(GetProfile::class);
    $this->actingAs($authorUser = User::factory()->create());

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a36sAAAAASUVORK5CYII=');
    $file = UploadedFile::fake()->createWithContent('moon.png', $png);
    Livewire::test(Entries::class)->set('photo', $file)->call('publish')->assertHasErrors('photoAlt')
        ->set('photoAlt', 'A full moon over the trees')->call('publish')->assertHasNoErrors()->assertSee('A full moon over the trees');

    $post = Publication::query()->sole();
    $photo = route('filament.app.following.photo', ['postId' => $post->getKey()]);
    $response = $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->streamedContent())->toBe($png);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    $this->actingAs($readerUser = User::factory()->create());
    $this->get($photo)->assertNotFound();
    $reader = $get->forUser($readerUser->getKey());
    $author = $get->forUser($authorUser->getKey());
    app(CreateRelationship::class)->follow($reader, $author);
    $this->get($photo)->assertOk();

    $author->blockedProfiles()->attach($reader->getKey());
    $this->get($photo)->assertNotFound();
});
