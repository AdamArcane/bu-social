<?php

use App\Models\User;
use bu\Social\Feed\Edits;
use bu\Social\Feed\PostRemovals;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Post;
use bu\Social\Privacy\Friendships;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Livewire\Livewire;

const VIDEO_LINK = 'https://youtu.be/dQw4w9WgXcQ';
const VIDEO_LINK_AFTER = 'https://www.youtube.com/watch?v=9bZkp7q19f0';
const VIMEO_LINK = 'https://vimeo.com/76979871/a1b2c3d4e5';

function videoMember(string $name, string $handle): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->fresh(['user']);
}

/** A real picture, as the platform's image host would send it. */
function videoThumbnailBytes(int $width = 480, int $height = 360): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 60, 60));
    ob_start();
    imagejpeg($image);

    return (string) ob_get_clean();
}

/** Replaces whatever the platforms were set to answer (a second Http::fake would only add a stub behind the first). */
function fakePlatforms(array $answers): void
{
    Http::swap(new Factory());
    Http::fake($answers);
}

function fakeYoutubeThumbnails(): void
{
    fakePlatforms(['i.ytimg.com/*' => Http::response(videoThumbnailBytes(), 200, ['Content-Type' => 'image/jpeg'])]);
}

function videoPostBy(Profile $author, string $body, string $link = VIDEO_LINK, string $audience = 'friends'): Publication
{
    Livewire::actingAs($author->user)->test(Composer::class)
        ->set('body', $body)->set('audience', $audience)
        ->set('video.link', $link)->call('addVideo')->assertHasNoErrors()
        ->call('publish')->assertHasNoErrors();

    return Publication::query()->where('author_profile_id', $author->getKey())->where('body', $body)->firstOrFail();
}

function videoCommentBy(Profile $who, Publication $post, string $body, string $link = VIDEO_LINK): Engagement
{
    Livewire::actingAs($who->user)->test(Post::class, ['post' => $post->id])
        ->set('reply', $body)->set('replyVideo.link', $link)->call('addReplyVideo')->assertHasNoErrors()
        ->call('postReply')->assertHasNoErrors();

    return Engagement::query()->where('actor_profile_id', $who->getKey())->where('body', $body)->firstOrFail();
}

beforeEach(function () {
    Storage::fake('local');
    fakeYoutubeThumbnails();

    $this->ash = videoMember('Ash Reed', 'ash');
    $this->rowan = videoMember('Rowan Moon', 'rowan');
    $this->casey = videoMember('Casey Lane', 'casey');

    test()->actingAs($this->ash->user);
    app(CreateRelationship::class)->follow($this->ash, $this->rowan);
    app(Friendships::class)->request($this->ash, $this->rowan);
    test()->actingAs($this->rowan->user);
    app(Friendships::class)->accept($this->rowan, $this->ash);
    app(CreateRelationship::class)->follow($this->rowan, $this->ash);
    SocialNotification::query()->delete();
});

describe('adding a video to a post', function () {
    it('keeps the platform and id, with a thumbnail on the private disk, and no address or markup', function () {
        $post = videoPostBy($this->rowan, 'Worth a watch');

        expect([$post->embed_platform, $post->embed_id, $post->embed_hash])->toBe(['youtube', 'dQw4w9WgXcQ', null])
            ->and($post->embed_thumbnail_path)->toStartWith('embed-thumbnails/')->toEndWith('.webp')
            ->and($post->body)->toBe('Worth a watch');
        Storage::disk('local')->assertExists($post->embed_thumbnail_path);
        expect(json_encode($post->getAttributes()))->not->toContain('http')->not->toContain('<');
    });

    it('keeps the hash of an unlisted Vimeo video, and reads its thumbnail from Vimeo’s own image host', function () {
        fakePlatforms([
            'vimeo.com/api/oembed.json*' => Http::response(['thumbnail_url' => 'https://i.vimeocdn.com/video/1_640.jpg?r=pad']),
            'i.vimeocdn.com/*' => Http::response(videoThumbnailBytes(640, 360)),
        ]);

        $post = videoPostBy($this->rowan, 'A short film', VIMEO_LINK);

        expect([$post->embed_platform, $post->embed_id, $post->embed_hash])->toBe(['vimeo', '76979871', 'a1b2c3d4e5']);
        Storage::disk('local')->assertExists($post->embed_thumbnail_path);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'oembed.json') && $request['url'] === 'https://vimeo.com/76979871/a1b2c3d4e5');
    });

    it('asks the platform for the thumbnail once, when the post is saved, and never when it is shown', function () {
        $post = videoPostBy($this->rowan, 'Only once');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg');

        Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('Only once');
        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])->assertSee('Only once');
        $this->actingAs($this->ash->user)->get(route('bu.post.video-thumbnail', ['post' => $post->id]))->assertOk();

        Http::assertSentCount(1);
    });

    it('stores a thumbnail only when it is a picture, and shows a plain placeholder when it is not', function (mixed $answer) {
        fakePlatforms(['i.ytimg.com/*' => $answer]);

        $post = videoPostBy($this->rowan, 'No picture');

        expect($post->embed_id)->toBe('dQw4w9WgXcQ')->and($post->embed_thumbnail_path)->toBeNull();
        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->assertSee('YouTube')->assertSee('Play video from YouTube')->assertDontSee('video-thumbnail');
    })->with([
        'the platform says no' => fn () => Http::response('', 404),
        'the platform is down' => fn () => Http::response('', 503),
        'it never answers' => fn () => fn () => throw new ConnectionException('timed out'),
        'it sends something that is not a picture' => fn () => Http::response('<html>nope</html>', 200),
        'it sends nothing' => fn () => Http::response('', 200),
        'it sends too much' => fn () => Http::response(str_repeat('x', 2 * 1024 * 1024 + 1), 200),
    ]);

    it('does not follow a Vimeo answer that points anywhere but Vimeo’s image host', function (mixed $thumbnail) {
        fakePlatforms(['vimeo.com/api/oembed.json*' => Http::response(['thumbnail_url' => $thumbnail])]);

        $post = videoPostBy($this->rowan, 'Careful', VIMEO_LINK);

        expect($post->embed_thumbnail_path)->toBeNull();
        Http::assertSentCount(1);
    })->with([
        'another host' => 'https://evil.example/pic.jpg',
        'a lookalike host' => 'https://i.vimeocdn.com.evil.example/pic.jpg',
        'an internal address' => 'http://169.254.169.254/latest/meta-data',
        'no scheme' => 'i.vimeocdn.com/pic.jpg',
        'no address at all' => null,
    ]);

    it('does not follow a redirect from the platform', function () {
        fakePlatforms(['i.ytimg.com/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);

        expect(videoPostBy($this->rowan, 'No hops')->embed_thumbnail_path)->toBeNull();
    });

    it('turns away a link that is not a video from an allowed site, and keeps the post unsent', function (string $link) {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Not this')->set('video.link', $link)->call('addVideo')
            ->assertHasErrors(['video.link'])->assertSet('video.video', null)->assertSee('YouTube or Vimeo');

        expect(Publication::query()->count())->toBe(0);
        Http::assertNothingSent();
    })->with([
        'embed code' => '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
        'a script address' => 'javascript:alert(1)',
        'a lookalike host' => 'https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ',
        'another site' => 'https://example.com/video',
        'nothing' => '',
    ]);

    it('adds the video when the link is pasted, shows it as a chip, and takes it away again', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('video.link', VIDEO_LINK)->call('addVideo')
            ->assertSet('video.video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')->assertSet('video.link', '')
            ->assertSee('YouTube video')->assertSee('Remove video')
            ->call('removeVideo')
            ->assertSet('video.video', null)->assertDontSee('YouTube video')->assertSee('Add a video');
    });

    it('needs words with the video, like a post with a photo needs a description', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('video.link', VIDEO_LINK)->call('addVideo')->call('publish')
            ->assertHasErrors(['body']);

        expect(Publication::query()->count())->toBe(0);
    });

    it('starts the next post with no video', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'One')->set('video.link', VIDEO_LINK)->call('addVideo')->call('publish')
            ->assertSet('video.video', null)->assertSet('body', '');
    });

    it('removes the thumbnail again when the post could not be saved', function () {
        Publication::saving(fn () => throw new RuntimeException('disk full'));

        expect(fn () => Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Doomed')->set('video.link', VIDEO_LINK)->call('addVideo')->call('publish'))
            ->toThrow(RuntimeException::class);

        expect(Storage::disk('local')->allFiles('embed-thumbnails'))->toBe([]);
    });
});

describe('showing a video', function () {
    it('shows a click-to-load card: no player in the page, our own picture, and what pressing play does', function () {
        $post = videoPostBy($this->rowan, 'Press play when ready');

        $html = $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertOk()->getContent();

        expect($html)
            ->not->toContain('<iframe')
            ->not->toContain('i.ytimg.com')
            ->toContain(route('bu.post.video-thumbnail', ['post' => $post->id]))
            ->toContain('Plays from YouTube. Nothing loads from YouTube until you press play. Opening it there leaves BeU Social.')
            ->toContain('href="https://www.youtube.com/watch?v=dQw4w9WgXcQ" target="_blank" rel="noopener noreferrer"')
            ->toContain('Open on YouTube')
            ->toContain('aria-label="Play video from YouTube"')
            ->toContain('aspect-video')
            ->toContain('https:\/\/www.youtube-nocookie.com\/embed\/dQw4w9WgXcQ?autoplay=1');
    });

    it('shows the same card in the feed', function () {
        videoPostBy($this->rowan, 'In the feed');

        Livewire::actingAs($this->ash->user)->test(Home::class)
            ->assertSee('In the feed')->assertSee('Plays from YouTube');
    });

    it('serves the thumbnail as an image that only the browser of someone allowed can keep for itself', function () {
        $post = videoPostBy($this->rowan, 'A picture');

        $response = $this->actingAs($this->ash->user)->get(route('bu.post.video-thumbnail', ['post' => $post->id]))
            ->assertOk()->assertHeader('Content-Type', 'image/webp');

        expect($response->headers->get('Cache-Control'))->toContain('private')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('builds the player with the privacy settings of each platform and no pasted address', function () {
        fakePlatforms(['*' => Http::response('', 404)]);
        $youtube = videoPostBy($this->rowan, 'Y', 'https://youtu.be/dQw4w9WgXcQ?si=track&utm_source=x');
        $vimeo = videoPostBy($this->rowan, 'V', VIMEO_LINK);

        $page = fn (Publication $post) => $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->getContent();

        // The address sits in an attribute as a JSON string, so its slashes and ampersands are escaped.
        expect($page($youtube))->toContain('youtube-nocookie.com\/embed\/dQw4w9WgXcQ?autoplay=1\u0026rel=0\u0026playsinline=1')->not->toContain('si=track')->not->toContain('utm_source')
            ->and($page($vimeo))->toContain('player.vimeo.com\/video\/76979871?autoplay=1\u0026dnt=1\u0026h=a1b2c3d4e5');
    });

    it('does not put the video in a link preview', function () {
        $post = videoPostBy($this->rowan, 'Private preview');

        $head = $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->getContent();
        preg_match_all('/<meta[^>]+(og:|twitter:)[^>]*>/i', $head, $tags);

        expect(implode("\n", $tags[0]))->not->toContain('dQw4w9WgXcQ')->not->toContain('video-thumbnail')->not->toContain('youtube');
    });
});

describe('who can see a video', function () {
    it('gives the thumbnail only to people the post is for', function () {
        $post = videoPostBy($this->rowan, 'For friends', audience: 'friends');
        $url = route('bu.post.video-thumbnail', ['post' => $post->id]);

        $this->actingAs($this->rowan->user)->get($url)->assertOk();
        $this->actingAs($this->ash->user)->get($url)->assertOk();
        $this->actingAs($this->casey->user)->get($url)->assertNotFound();
    });

    it('does not show the video, or say it exists, to someone who cannot see the post', function () {
        $post = videoPostBy($this->rowan, 'Just for me', audience: 'private');

        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertNotFound();
        $this->actingAs($this->ash->user)->get(route('bu.post.video-thumbnail', ['post' => $post->id]))->assertNotFound();
        Livewire::actingAs($this->ash->user)->test(Home::class)->assertDontSee('Just for me')->assertDontSee('Plays from YouTube');
    });

    it('follows the post when its audience changes, and when it is taken down', function () {
        $post = videoPostBy($this->rowan, 'Moving about', audience: 'friends');
        $url = route('bu.post.video-thumbnail', ['post' => $post->id]);
        $this->actingAs($this->ash->user)->get($url)->assertOk();

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('audience', 'private')->call('update');
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('audience', 'friends')->call('update');
        $this->actingAs($this->ash->user)->get($url)->assertOk();

        $this->actingAs($this->rowan->user);
        app(PostRemovals::class)->byAuthor($this->rowan, $post->id);
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();
        $this->actingAs($this->rowan->user)->get($url)->assertNotFound();
    });

    it('needs someone signed in, and a post that exists and has a video', function () {
        $post = videoPostBy($this->rowan, 'Behind the door');
        $plain = Publication::query()->forceCreate([
            'id' => (string) Str::uuid(), 'author_profile_id' => $this->rowan->getKey(), 'kind' => 'post', 'state' => 'published',
            'audience' => 'friends', 'body' => 'No video', 'published_at' => now()->subMinute(),
        ]);

        Auth::forgetGuards();
        $this->get(route('bu.post.video-thumbnail', ['post' => $post->id]))->assertRedirect();
        $this->actingAs($this->ash->user)->get(route('bu.post.video-thumbnail', ['post' => $plain->id]))->assertNotFound();
        $this->actingAs($this->ash->user)->get(route('bu.post.video-thumbnail', ['post' => (string) Str::uuid()]))->assertNotFound();
        Auth::forgetGuards();
        $this->get(route('bu.comment.video-thumbnail', ['comment' => (string) Str::uuid()]))->assertRedirect();
    });

    it('tells no one about the video in a notification', function () {
        $post = videoPostBy($this->rowan, 'Notice me');
        videoCommentBy($this->ash, $post, 'Lovely');

        $notified = SocialNotification::query()->get()->toJson();

        expect(SocialNotification::query()->count())->toBeGreaterThan(0)
            ->and($notified)->not->toContain('dQw4w9WgXcQ')->not->toContain('youtu')->not->toContain('embed');
    });
});

describe('editing a post’s video', function () {
    it('adds a video to a post that had none, and says it was edited', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)->set('body', 'Plain words')->call('publish');
        $post = Publication::query()->where('body', 'Plain words')->sole();
        expect($post->embed_platform)->toBeNull()->and($post->edited_at)->toBeNull();

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->assertSet('video.video', null)->set('video.link', VIDEO_LINK_AFTER)->call('addVideo')->call('update')->assertHasNoErrors();

        $post->refresh();
        expect($post->embed_id)->toBe('9bZkp7q19f0')->and($post->embed_thumbnail_path)->not->toBeNull()->and($post->edited_at)->not->toBeNull();
    });

    it('opens with the video that is there, and keeps it, its thumbnail and its date when nothing about it changed', function () {
        $post = videoPostBy($this->rowan, 'Leave it be');
        fakePlatforms([]);
        $thumbnail = $post->embed_thumbnail_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->assertSet('video.video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')->assertSee('YouTube video')
            ->call('update')->assertHasNoErrors();

        $post->refresh();
        expect($post->embed_thumbnail_path)->toBe($thumbnail)->and($post->edited_at)->toBeNull();
        Http::assertNothingSent();
    });

    it('swaps the video, fetching the new thumbnail and clearing away the old one', function () {
        $post = videoPostBy($this->rowan, 'Changed my mind');
        $old = $post->embed_thumbnail_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('video.link', VIDEO_LINK_AFTER)->call('addVideo')->call('update')->assertHasNoErrors();

        $post->refresh();
        expect($post->embed_id)->toBe('9bZkp7q19f0')->and($post->embed_thumbnail_path)->not->toBe($old)->and($post->edited_at)->not->toBeNull();
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($post->embed_thumbnail_path);
    });

    it('takes the video off, with its thumbnail', function () {
        $post = videoPostBy($this->rowan, 'No more video');
        $old = $post->embed_thumbnail_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->call('removeVideo')->assertSet('video.video', null)->call('update')->assertHasNoErrors();

        $post->refresh();
        expect([$post->embed_platform, $post->embed_id, $post->embed_hash, $post->embed_thumbnail_path])->toBe([null, null, null, null])
            ->and($post->edited_at)->not->toBeNull();
        Storage::disk('local')->assertMissing($old);
        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertOk()->assertDontSee('Plays from YouTube');
    });

    it('leaves the post as it was, and no stray file, when the change could not be saved', function () {
        $post = videoPostBy($this->rowan, 'Steady');
        $old = $post->embed_thumbnail_path;
        $files = Storage::disk('local')->allFiles('embed-thumbnails');
        Publication::saving(fn () => throw new RuntimeException('disk full'));

        expect(fn () => Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('video.link', VIDEO_LINK_AFTER)->call('addVideo')->call('update'))->toThrow(RuntimeException::class);

        expect($post->refresh()->embed_id)->toBe('dQw4w9WgXcQ')->and($post->embed_thumbnail_path)->toBe($old)
            ->and(Storage::disk('local')->allFiles('embed-thumbnails'))->toBe($files);
    });

    it('is for the author only', function () {
        $post = videoPostBy($this->rowan, 'Mine');

        try {
            $response = Livewire::actingAs($this->ash->user)->test(Composer::class, ['post' => $post->id]);
        } catch (ModelNotFoundException) {
            return;
        }

        $response->assertStatus(404);
    });
});

describe('videos in comments', function () {
    it('adds a video to a comment and to a reply, each with its own thumbnail', function () {
        $post = videoPostBy($this->rowan, 'Talk about it');
        $comment = videoCommentBy($this->ash, $post, 'This one too');

        expect([$comment->embed_platform, $comment->embed_id])->toBe(['youtube', 'dQw4w9WgXcQ']);
        Storage::disk('local')->assertExists($comment->embed_thumbnail_path);

        Livewire::actingAs($this->rowan->user)->test(Post::class, ['post' => $post->id])
            ->set('replyTo', $comment->id)->set('reply', 'And this')->set('replyVideo.link', VIDEO_LINK_AFTER)->call('addReplyVideo')->call('postReply')->assertHasNoErrors();
        $reply = Engagement::query()->where('kind', 'reply')->sole();

        expect($reply->embed_id)->toBe('9bZkp7q19f0')->and($reply->embed_thumbnail_path)->not->toBe($comment->embed_thumbnail_path);

        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->assertSee('Plays from YouTube', escape: false)->assertSeeHtml(route('bu.comment.video-thumbnail', ['comment' => $comment->id]))
            ->assertSeeHtml(route('bu.comment.video-thumbnail', ['comment' => $reply->id]));
    });

    it('shows the reply form’s video as a chip, turns away a bad link, and starts the next comment clean', function () {
        $post = videoPostBy($this->rowan, 'Replying');

        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->set('replyVideo.link', 'https://example.com/clip')->call('addReplyVideo')->assertHasErrors(['replyVideo.link'])
            ->set('replyVideo.link', VIMEO_LINK)->call('addReplyVideo')->assertHasNoErrors()->assertSee('Vimeo video')
            ->call('removeReplyVideo')->assertDontSee('Vimeo video')
            ->set('replyVideo.link', VIDEO_LINK)->call('addReplyVideo')->set('reply', 'Done')->call('postReply')
            ->assertSet('replyVideo.video', null)->assertSet('reply', '');
    });

    it('needs words with the video', function () {
        $post = videoPostBy($this->rowan, 'Words please');

        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->set('replyVideo.link', VIDEO_LINK)->call('addReplyVideo')->call('postReply')->assertHasErrors(['reply']);

        expect(Engagement::query()->where('kind', 'comment')->count())->toBe(0);
    });

    it('removes the thumbnail again when the comment could not be saved', function () {
        $post = videoPostBy($this->rowan, 'Careful');
        $files = Storage::disk('local')->allFiles('embed-thumbnails');
        Engagement::saving(fn () => throw new RuntimeException('disk full'));

        expect(fn () => Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->set('reply', 'Doomed')->set('replyVideo.link', VIDEO_LINK_AFTER)->call('addReplyVideo')->call('postReply'))->toThrow(RuntimeException::class);

        expect(Storage::disk('local')->allFiles('embed-thumbnails'))->toBe($files);
    });

    it('edits a comment’s video in place: swap it, keep it, and take it off', function () {
        $post = videoPostBy($this->rowan, 'Editing');
        $comment = videoCommentBy($this->ash, $post, 'First go');
        $first = $comment->embed_thumbnail_path;
        $page = fn () => Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id]);

        // Kept as it is: no new fetch, no "edited".
        fakePlatforms([]);
        $page()->call('startEditing', $comment->id)->assertSet('editVideo.video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')->assertSee('YouTube video')->call('saveEdit');
        Http::assertNothingSent();
        expect($comment->refresh()->embed_thumbnail_path)->toBe($first)->and($comment->edited_at)->toBeNull();

        // Swapped.
        fakeYoutubeThumbnails();
        $page()->call('startEditing', $comment->id)->set('editVideo.link', VIDEO_LINK_AFTER)->call('addEditVideo')->call('saveEdit')->assertHasNoErrors()->assertSet('editingComment', null);
        $comment->refresh();
        expect($comment->embed_id)->toBe('9bZkp7q19f0')->and($comment->edited_at)->not->toBeNull();
        Storage::disk('local')->assertMissing($first);
        $second = $comment->embed_thumbnail_path;

        // Taken off.
        $page()->call('startEditing', $comment->id)->call('removeEditVideo')->call('saveEdit')->assertHasNoErrors();
        $comment->refresh();
        expect([$comment->embed_platform, $comment->embed_thumbnail_path])->toBe([null, null]);
        Storage::disk('local')->assertMissing($second);

        // Added to a comment that had none.
        $page()->call('startEditing', $comment->id)->assertSet('editVideo.video', null)
            ->set('editVideo.link', VIMEO_LINK)->call('addEditVideo')->call('saveEdit')->assertHasNoErrors();
        expect($comment->refresh()->embed_platform)->toBe('vimeo');
    });

    it('drops an unsaved video when editing is set aside', function () {
        $post = videoPostBy($this->rowan, 'Second thoughts');
        $comment = videoCommentBy($this->ash, $post, 'Hmm');

        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->call('startEditing', $comment->id)->call('removeEditVideo')->call('cancelEditing')
            ->assertSet('editVideo.video', null);

        expect($comment->refresh()->embed_id)->toBe('dQw4w9WgXcQ');
    });

    it('removes the thumbnail again when the edit could not be saved', function () {
        $post = videoPostBy($this->rowan, 'Edit trouble');
        $comment = videoCommentBy($this->ash, $post, 'Edit me');
        $files = Storage::disk('local')->allFiles('embed-thumbnails');
        Engagement::saving(fn () => throw new RuntimeException('disk full'));

        expect(fn () => Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])
            ->call('startEditing', $comment->id)->set('editVideo.link', VIDEO_LINK_AFTER)->call('addEditVideo')->call('saveEdit'))->toThrow(RuntimeException::class);

        expect($comment->refresh()->embed_id)->toBe('dQw4w9WgXcQ')->and(Storage::disk('local')->allFiles('embed-thumbnails'))->toBe($files);
    });

    it('only lets the writer change the video, and only on their own comment', function () {
        $post = videoPostBy($this->rowan, 'Mine to guard');
        $comment = videoCommentBy($this->ash, $post, 'Not yours');

        expect(fn () => app(Edits::class)->comment($this->rowan, $post->id, $comment->id, 'Changed', null))->toThrow(ModelNotFoundException::class);
        expect($comment->refresh()->embed_id)->toBe('dQw4w9WgXcQ');
    });

    it('gives a comment’s thumbnail to whoever can see the comment and no one else', function () {
        $post = videoPostBy($this->rowan, 'Seen by friends', audience: 'friends');
        $comment = videoCommentBy($this->ash, $post, 'A friend’s video');
        $url = route('bu.comment.video-thumbnail', ['comment' => $comment->id]);

        $this->actingAs($this->rowan->user)->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->actingAs($this->ash->user)->get($url)->assertOk();
        // Casey cannot see the post, so cannot see what is said on it.
        $this->actingAs($this->casey->user)->get($url)->assertNotFound();

        // Someone blocked by the commenter, or who blocked them, loses it too.
        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->rowan->getKey(), 'target_profile_id' => $this->ash->getKey()]);
        $this->actingAs($this->rowan->user)->get($url)->assertNotFound();
    });

    it('gives a reply’s thumbnail through the comment it answers, and follows the post', function () {
        $post = videoPostBy($this->rowan, 'A thread', audience: 'friends');
        $comment = videoCommentBy($this->ash, $post, 'Top level', VIDEO_LINK);
        Livewire::actingAs($this->rowan->user)->test(Post::class, ['post' => $post->id])
            ->set('replyTo', $comment->id)->set('reply', 'Reply')->set('replyVideo.link', VIDEO_LINK_AFTER)->call('addReplyVideo')->call('postReply');
        $reply = Engagement::query()->where('kind', 'reply')->sole();
        $url = route('bu.comment.video-thumbnail', ['comment' => $reply->id]);

        $this->actingAs($this->ash->user)->get($url)->assertOk();
        $this->actingAs($this->casey->user)->get($url)->assertNotFound();

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])->set('audience', 'private')->call('update');
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();
    });

    it('answers 404 for a comment with no video, or one that is not a comment', function () {
        $post = videoPostBy($this->rowan, 'Plain comment below');
        Livewire::actingAs($this->ash->user)->test(Post::class, ['post' => $post->id])->set('reply', 'Just words')->call('postReply');
        $plain = Engagement::query()->where('kind', 'comment')->sole();

        $this->actingAs($this->ash->user)->get(route('bu.comment.video-thumbnail', ['comment' => $plain->id]))->assertNotFound();
        $this->actingAs($this->ash->user)->get(route('bu.comment.video-thumbnail', ['comment' => (string) Str::uuid()]))->assertNotFound();
    });
});

describe('the content security policy', function () {
    it('lets a page frame the video players it is configured for, and nothing else', function () {
        $response = $this->actingAs($this->ash->user)->get(route('bu.home'))->assertOk();

        expect($response->headers->get('Content-Security-Policy'))->toBe('frame-src https://www.youtube-nocookie.com https://player.vimeo.com');
    });

    it('is set on pages anyone can open too, and follows the allowlist', function () {
        config(['bu.embeds.vimeo.embed_host' => 'player.example.test']);

        $this->get('/')->assertHeader('Content-Security-Policy', 'frame-src https://www.youtube-nocookie.com https://player.example.test');
    });
});

describe('the rest of the app', function () {
    it('removes the thumbnails of a deleted member’s posts and comments, and nobody else’s', function () {
        $keep = videoPostBy($this->ash, 'Staying');
        $gone = videoPostBy($this->rowan, 'Leaving');
        $goneComment = videoCommentBy($this->rowan, $keep, 'Leaving too', VIDEO_LINK_AFTER);
        $keptComment = videoCommentBy($this->ash, $gone, 'Staying too');
        $keptThumbnail = $keptComment->embed_thumbnail_path;
        $paths = [$gone->embed_thumbnail_path, $goneComment->embed_thumbnail_path];

        $this->rowan->user->delete();

        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        Storage::disk('local')->assertExists($keep->embed_thumbnail_path);
        Storage::disk('local')->assertExists($keptThumbnail);
    });

    it('offers each video on its own platform, in a new tab, labelled as leaving the site', function () {
        $post = videoPostBy($this->ash, 'Vimeo card', VIMEO_LINK);

        $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertOk()
            ->assertSee('Open on Vimeo')->assertSee('(opens in a new tab)')
            ->assertSeeHtml('href="https://vimeo.com/76979871/a1b2c3d4e5" target="_blank" rel="noopener noreferrer"');
    });

    it('says in the privacy policy that videos load from their platform only on play', function () {
        $this->get(route('bu.privacy-policy'))->assertOk()
            ->assertSee('YouTube or Vimeo')->assertSee('Until you do, nothing loads from them')->assertSee('Last updated December 8, 2026');
    });
});
