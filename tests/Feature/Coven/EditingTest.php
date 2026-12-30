<?php

use App\Models\User;
use bu\Social\Feed\Edits;
use bu\Social\Feed\PostInteractions;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\EditPost;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Post;
use bu\Social\Privacy\Friendships;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function editMember(string $name, string $handle): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->fresh(['user']);
}

function editPostBy(Profile $author, string $body, array $with = []): Publication
{
    $page = Livewire::actingAs($author->user)->test(Composer::class)->set('body', $body);
    foreach ($with as $property => $value) {
        $page->set($property, $value);
    }
    $page->call('publish')->assertHasNoErrors();

    return Publication::query()->where('author_profile_id', $author->getKey())->where('body', $body)->firstOrFail();
}

/** An abort() inside a Livewire call may surface as the exception or as a response; insist on the status. */
function editRefused(Closure $call, int $status): void
{
    try {
        $response = $call();
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe($status);

        return;
    } catch (ModelNotFoundException) {
        expect($status)->toBe(404);

        return;
    }

    $response->assertStatus($status);
}

function editComment(Profile $who, Publication $post, string $body, ?string $parent = null): Engagement
{
    test()->actingAs($who->user);
    app(PostInteractions::class)->comment($who, $post->id, $body, $parent);

    return Engagement::query()->where('actor_profile_id', $who->getKey())->where('body', $body)->firstOrFail();
}

beforeEach(function () {
    $this->ash = editMember('Ash Reed', 'ash');
    $this->rowan = editMember('Rowan Moon', 'rowan');

    test()->actingAs($this->ash->user);
    app(CreateRelationship::class)->follow($this->ash, $this->rowan);
    app(Friendships::class)->request($this->ash, $this->rowan);
    test()->actingAs($this->rowan->user);
    app(Friendships::class)->accept($this->rowan, $this->ash);
    app(CreateRelationship::class)->follow($this->rowan, $this->ash);
    SocialNotification::query()->delete();
});

describe('editing a post', function () {
    it('opens the composer with the post as written, and saves over it', function () {
        $post = editPostBy($this->rowan, 'First thoughts');

        $this->actingAs($this->rowan->user)->get(route('bu.post.edit', ['post' => $post->id]))->assertOk()->assertSee('Edit post');

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->assertSet('body', 'First thoughts')
            ->assertSet('audience', 'friends')
            ->set('body', '  Better thoughts  ')
            ->call('update')
            ->assertHasNoErrors()
            ->assertRedirect(route('bu.post', ['post' => $post->id]));

        $post->refresh();
        expect($post->body)->toBe('Better thoughts')->and($post->edited_at)->not->toBeNull();
    });

    it('keeps the audience the writer chooses, and moving it is not an edit of the words', function () {
        $post = editPostBy($this->rowan, 'For my friends', ['audience' => 'friends']);

        // Saving the words leaves the audience alone.
        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('body', 'For my friends, reworded')->call('update');
        expect($post->refresh()->audience)->toBe('friends');
        Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('For my friends, reworded');

        // Choosing "Only me" takes it away from everyone else, and only that changes.
        $before = $post->edited_at;
        $this->travel(1)->hours();
        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('audience', 'private')->call('update');
        $this->travelBack();
        $post->refresh();
        expect($post->audience)->toBe('private')->and($post->edited_at)->toBe($before);
        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertNotFound();

        // And back, as chosen.
        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->assertSet('audience', 'private')->set('audience', 'public')->call('update');
        expect($post->refresh()->audience)->toBe('public');
        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertOk();
    });

    it('refuses an audience that does not exist, and an empty post', function () {
        $post = editPostBy($this->rowan, 'Stays put');

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('audience', 'nobody')->call('update')->assertHasErrors('audience');
        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('body', '   ')->call('update')->assertHasErrors(['body' => 'required']);

        expect($post->refresh()->body)->toBe('Stays put')->and($post->audience)->toBe('friends');
    });

    it('is for the author only', function () {
        $post = editPostBy($this->rowan, 'Mine alone');

        $this->actingAs($this->ash->user)->get(route('bu.post.edit', ['post' => $post->id]))->assertNotFound();
        $this->actingAs($this->ash->user)->get('/posts/not-a-uuid-at-all-not-a-uuid-at-all!/edit')->assertNotFound();
        editRefused(fn () => Livewire::actingAs($this->ash->user)->test(Composer::class, ['post' => $post->id]), 404);
        editRefused(fn () => Livewire::actingAs($this->ash->user)->test(EditPost::class, ['post' => $post->id]), 404);
        editRefused(fn () => Livewire::actingAs($this->ash->user)->test(EditPost::class, ['post' => 'nope']), 404);
        expect(fn () => app(Edits::class)->post($this->ash, $post->id, 'Hijacked', 'public', null))->toThrow(ModelNotFoundException::class);

        expect($post->refresh()->body)->toBe('Mine alone')->and($post->edited_at)->toBeNull();
    });

    it('tells no one', function () {
        $post = editPostBy($this->rowan, 'Quiet change');
        editComment($this->ash, $post, 'I like this');
        $this->actingAs($this->ash->user);
        app(PostInteractions::class)->react($this->ash, $post->id, 'seen');
        SocialNotification::query()->delete();

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('body', 'Quiet change, edited')->call('update');
        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('audience', 'public')->call('update');

        expect(SocialNotification::query()->count())->toBe(0);
    });
});

describe('the photo on an edited post', function () {
    beforeEach(fn () => Storage::fake('local'));

    function editPhotoPost(Profile $author): Publication
    {
        return editPostBy($author, 'With a picture', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 200), 'photoAlt' => 'A first photo']);
    }

    it('replaces the photo and clears away the old file', function () {
        $post = editPhotoPost($this->rowan);
        $old = $post->photo_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('photo', UploadedFile::fake()->image('b.jpg', 300, 200))
            ->set('photoAlt', 'A second photo')
            ->call('update')->assertHasNoErrors();

        $post->refresh();
        expect($post->photo_path)->not->toBe($old)->and($post->photo_alt)->toBe('A second photo');
        Storage::disk('local')->assertMissing($old)->assertExists($post->photo_path);
    });

    it('does not keep a new photo when the post is gone by the time it is saved', function () {
        $post = editPhotoPost($this->rowan);
        $kept = Storage::disk('local')->allFiles();

        $page = Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('photo', UploadedFile::fake()->image('b.jpg', 300, 200))
            ->set('photoAlt', 'A second photo');
        $post->delete();

        editRefused(fn () => $page->call('update'), 404);

        expect(Storage::disk('local')->allFiles())->toEqualCanonicalizing($kept);
    });
});

describe('editing a comment', function () {
    beforeEach(function () {
        $this->post = editPostBy($this->rowan, 'Talk to me');
        $this->comment = editComment($this->ash, $this->post, 'First reaction');
        SocialNotification::query()->delete();
    });

    it('needs words, within the limit', function () {
        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $this->post->id])
            ->call('startEditing', $this->comment->id)
            ->set('editBody', ' ')->call('saveEdit')->assertHasErrors(['editBody' => 'required'])
            ->set('editBody', str_repeat('a', 2001))->call('saveEdit')->assertHasErrors(['editBody' => 'max']);

        expect($this->comment->refresh()->body)->toBe('First reaction');
    });

    it('is for the writer only, and only on its own post', function () {
        $other = editPostBy($this->rowan, 'A different post');

        // The post's author cannot rewrite someone else's comment.
        editRefused(fn () => Livewire::actingAs($this->rowan->user)->test(Post::class, ['post' => $this->post->id])->call('startEditing', $this->comment->id), 404);
        editRefused(fn () => Livewire::actingAs($this->rowan->user)->test(Post::class, ['post' => $this->post->id])->call('saveEdit'), 404);
        // Nor reach it through another post, or with something that is not a comment id.
        editRefused(fn () => Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $other->id])->call('startEditing', $this->comment->id), 404);
        editRefused(fn () => Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $this->post->id])->call('startEditing', 'nope'), 404);
        expect(fn () => app(Edits::class)->comment($this->rowan, $this->post->id, $this->comment->id, 'Hijacked'))->toThrow(ModelNotFoundException::class);

        expect($this->comment->refresh()->body)->toBe('First reaction')->and($this->comment->edited_at)->toBeNull();
    });
});
