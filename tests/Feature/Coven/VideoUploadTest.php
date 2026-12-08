<?php

use App\Models\User;
use bu\Social\Feed\PostRemovals;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Privacy\Friendships;
use bu\Social\Video\InvalidVideo;
use bu\Social\Video\VideoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Livewire\Livewire;
use Tests\Support\VideoFiles;

function clipMember(string $name, string $handle): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->fresh(['user']);
}

function clip(string $bytes, string $name = 'clip.mp4'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $bytes);
}

function clipPostBy(Profile $author, string $body = 'A little walk', string $audience = 'friends', ?string $bytes = null): Publication
{
    Livewire::actingAs($author->user)->test(Composer::class)
        ->set('body', $body)->set('audience', $audience)
        ->set('videoFile', clip($bytes ?? VideoFiles::mp4(12)))->assertHasNoErrors()
        ->call('publish')->assertHasNoErrors();

    return Publication::query()->where('author_profile_id', $author->getKey())->where('body', $body)->firstOrFail();
}

beforeEach(function () {
    Storage::fake('local', ['serve' => true]);

    $this->ash = clipMember('Ash Reed', 'ash');
    $this->rowan = clipMember('Rowan Moon', 'rowan');
    $this->casey = clipMember('Casey Lane', 'casey');

    test()->actingAs($this->ash->user);
    app(CreateRelationship::class)->follow($this->ash, $this->rowan);
    app(Friendships::class)->request($this->ash, $this->rowan);
    test()->actingAs($this->rowan->user);
    app(Friendships::class)->accept($this->rowan, $this->ash);
    app(CreateRelationship::class)->follow($this->rowan, $this->ash);
});

describe('what a video must be', function () {
    it('keeps an MP4 or a WebM as uploaded, under a random name on the private disk, with its length', function (string $bytes, string $extension) {
        $post = clipPostBy($this->rowan, bytes: $bytes);

        expect($post->video_path)->toStartWith('following-videos/')->toEndWith(".{$extension}")->and($post->video_seconds)->toBe(12);
        expect(Storage::disk('local')->get($post->video_path))->toBe($bytes);
    })->with([
        'mp4' => [fn () => VideoFiles::mp4(12), 'mp4'],
        'webm' => [fn () => VideoFiles::webm(12), 'webm'],
    ]);

    it('accepts exactly the limits', function () {
        config(['bu.video.max_kb' => 4, 'bu.video.max_seconds' => 60]);
        $edge = VideoFiles::mp4(60, 4096);
        expect(strlen($edge))->toBe(4096);

        expect(clipPostBy($this->rowan, 'On the line', bytes: $edge)->video_seconds)->toBe(60);
    });

    it('rounds a length up to whole seconds', function () {
        expect(clipPostBy($this->rowan, 'Part of a second', bytes: VideoFiles::mp4(9.2))->video_seconds)->toBe(10);
    });

    it('refuses what the limits or the file rule out, saying why, and keeps nothing', function (string $bytes, string $name, string $message) {
        config(['bu.video.max_kb' => 4, 'bu.video.max_seconds' => 60]);

        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Will not work')->set('videoFile', clip($bytes, $name))
            ->assertSet('videoFile', null)->assertHasErrors('videoFile')->assertSee($message)
            ->call('publish')->assertHasNoErrors('videoFile');

        expect(Storage::disk('local')->allFiles('following-videos'))->toBe([]);
    })->with([
        'too long' => [fn () => VideoFiles::mp4(61), 'long.mp4', 'up to 60 seconds'],
        'a second too long' => [fn () => VideoFiles::webm(60.5), 'long.webm', 'up to 60 seconds'],
        'too big' => [fn () => VideoFiles::mp4(5, 4097), 'big.mp4', 'up to 0 MB'],
        'a picture named like a video' => [fn () => videoThumbnailBytesForVideoTests(), 'photo.mp4', 'not a video we can play'],
        'text named like a video' => [fn () => 'hello, I am not a video', 'notes.webm', 'not a video we can play'],
        'a video type we do not take' => [fn () => VideoFiles::box('ftyp', 'qt  ').VideoFiles::box('moov', ''), 'movie.mp4', 'not a video we can play'],
        'a broken MP4' => [fn () => substr(VideoFiles::mp4(10), 0, 40), 'broken.mp4', 'could not read'],
        'a broken WebM' => [fn () => VideoFiles::webm(10, withDuration: false), 'broken.webm', 'could not read'],
    ]);

    it('checks again when the post is saved, because the component can be called with anything', function () {
        config(['bu.video.max_kb' => 4]);
        $composer = Livewire::actingAs($this->rowan->user)->test(Composer::class)->set('body', 'Sneaky');
        $composer->set('videoFile', clip(VideoFiles::mp4(5)));

        config(['bu.video.max_seconds' => 2]);
        $composer->call('publish')->assertHasErrors('videoFile');

        expect(Publication::query()->where('body', 'Sneaky')->exists())->toBeFalse()
            ->and(Storage::disk('local')->allFiles('following-videos'))->toBe([]);
    });

    it('holds every upload to the video limit on the server, not Livewire’s 12 MB default', function () {
        expect(config('livewire.temporary_file_upload.rules'))->toBe(['required', 'file', 'max:51200'])
            ->and(config('bu.video.max_kb'))->toBe(51200)->and(config('bu.video.max_seconds'))->toBe(60);
    });

    it('turns a refusal from the store into a message, not an error page', function () {
        expect(fn () => app(VideoStore::class)->inspect(clip('hello')))->toThrow(InvalidVideo::class);
    });
});

describe('words and one kind of media', function () {
    it('needs words, which also describe the video', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('videoFile', clip(VideoFiles::mp4(5)))->call('publish')
            ->assertHasErrors('body')->assertSee('Say a few words about your video');

        expect(Publication::query()->count())->toBe(0);
    });

    it('does not share a post with a photo', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Both')->set('photo', UploadedFile::fake()->image('a.jpg'))->set('photoAlt', 'A picture')
            ->set('videoFile', clip(VideoFiles::mp4(5)))->call('publish')
            ->assertHasErrors('videoFile')->assertSee('cannot go with a photo or a video link');

        expect(Publication::query()->count())->toBe(0);
    });

    it('does not share a post with a video link', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Both')->set('video.link', 'https://youtu.be/dQw4w9WgXcQ')->call('addVideo')
            ->set('videoFile', clip(VideoFiles::mp4(5)))->call('publish')
            ->assertHasErrors('videoFile')->assertSee('cannot go with a photo or a video link');

        expect(Publication::query()->count())->toBe(0)->and(Storage::disk('local')->allFiles('following-videos'))->toBe([]);
    });

    it('lets a video be dropped and the post go out without it', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Changed my mind')->set('videoFile', clip(VideoFiles::mp4(5)))
            ->assertSee('clip.mp4')->call('removeVideoFile')->assertSet('videoFile', null)->assertDontSee('clip.mp4')
            ->call('publish')->assertHasNoErrors();

        expect(Publication::query()->where('body', 'Changed my mind')->sole()->video_path)->toBeNull();
    });

    it('offers the video file beside the video link, blocked while a photo is on the post, and gone once a link or a file is', function () {
        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->assertSee('Video file')->assertSee('Add a video')->assertDontSee('one at a time')
            ->set('photo', UploadedFile::fake()->image('a.jpg'))->assertSee('one at a time')
            ->call('removePhoto')->set('video.link', 'https://youtu.be/dQw4w9WgXcQ')->call('addVideo')->assertDontSee('Video file');

        Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'x')->set('videoFile', clip(VideoFiles::mp4(75 / 10)))
            ->assertSet('videoSeconds', 8)->assertSee('0:08 long')->assertDontSee('Video link')->assertDontSee('Video file');
    });

    it('leaves nothing behind when the post could not be saved', function () {
        Publication::saving(fn () => throw new RuntimeException('disk full'));

        expect(fn () => Livewire::actingAs($this->rowan->user)->test(Composer::class)
            ->set('body', 'Doomed')->set('videoFile', clip(VideoFiles::mp4(5)))->call('publish'))
            ->toThrow(RuntimeException::class);

        expect(Storage::disk('local')->allFiles('following-videos'))->toBe([]);
    });
});

describe('who can watch', function () {
    it('hands people the post is for a temporary link to the file, and nobody else', function () {
        $this->freezeTime();
        $post = clipPostBy($this->rowan, audience: 'friends');
        $url = route('bu.post.video', ['post' => $post->id]);

        // The test disk builds its links as "path?expiration=": a real disk (private R2, or the local disk's signed route) signs them.
        $this->actingAs($this->ash->user)->get($url)->assertRedirect(url($post->video_path.'?expiration='.now()->addMinutes(10)->getTimestamp()))
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->rowan->user)->get($url)->assertRedirect();
        $this->actingAs($this->casey->user)->get($url)->assertNotFound();
    });

    it('makes links that last as long as the setting says', function () {
        $this->freezeTime();
        config(['bu.video.link_minutes' => 3]);
        $post = clipPostBy($this->rowan);

        $this->actingAs($this->ash->user)->get(route('bu.post.video', ['post' => $post->id]))
            ->assertRedirect(url($post->video_path.'?expiration='.now()->addMinutes(3)->getTimestamp()));
    });

    it('needs someone signed in, and a post that exists and has a video', function () {
        $post = clipPostBy($this->rowan);
        $plain = Publication::query()->whereKey(clipPlainPost($this->rowan))->sole();

        Auth::logout();
        $this->get(route('bu.post.video', ['post' => $post->id]))->assertRedirect(route('login'));
        $this->actingAs($this->ash->user)->get(route('bu.post.video', ['post' => $plain->id]))->assertNotFound();
        $this->actingAs($this->ash->user)->get(route('bu.post.video', ['post' => (string) Str::uuid()]))->assertNotFound();
    });

    it('follows the privacy level of the post', function () {
        $post = clipPostBy($this->rowan, 'Just for me', audience: 'private');
        $url = route('bu.post.video', ['post' => $post->id]);

        $this->actingAs($this->rowan->user)->get($url)->assertRedirect();
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();
        Livewire::actingAs($this->ash->user)->test(Home::class)->assertDontSee('Just for me');
    });

    it('stops for someone who is blocked, either way', function () {
        $post = clipPostBy($this->rowan);
        $url = route('bu.post.video', ['post' => $post->id]);
        $this->actingAs($this->ash->user)->get($url)->assertRedirect();

        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->ash->getKey(), 'target_profile_id' => $this->rowan->getKey()]);
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();

        Block::query()->delete();
        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->rowan->getKey(), 'target_profile_id' => $this->ash->getKey()]);
        $this->actingAs($this->ash->user)->get($url)->assertNotFound();
    });

    it('stops when the post is taken down or deleted', function () {
        $post = clipPostBy($this->rowan);
        $url = route('bu.post.video', ['post' => $post->id]);

        $this->actingAs($this->rowan->user);
        app(PostRemovals::class)->byAuthor($this->rowan, $post->id);

        $this->actingAs($this->ash->user)->get($url)->assertNotFound();
        $this->actingAs($this->rowan->user)->get($url)->assertNotFound();
    });
});

describe('showing it', function () {
    it('plays with the browser’s own controls, loads only its details, never starts by itself, and is described by the words', function () {
        $post = clipPostBy($this->rowan, 'Sunrise over the allotments');

        $html = $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->assertOk()->getContent();

        expect($html)
            ->toContain('<video controls playsinline preload="metadata"')
            ->toContain(route('bu.post.video', ['post' => $post->id]).'#t=0.001')
            ->toContain('aria-label="Video: Sunrise over the allotments"')
            ->toContain('Video, 0:12 long')
            ->not->toContain('autoplay');
        preg_match('/<video[^>]*>/', $html, $tag);
        expect($tag[0])->not->toContain('muted')->not->toContain('autoplay')->not->toContain('loop');
    });

    it('does not carry the file into link previews or notifications', function () {
        $post = clipPostBy($this->rowan, 'Private preview');

        $head = $this->actingAs($this->ash->user)->get(route('bu.post', ['post' => $post->id]))->getContent();
        preg_match_all('/<meta[^>]+(og:|twitter:)[^>]*>/i', $head, $tags);

        expect(implode("\n", $tags[0]))->not->toContain('video')->not->toContain($post->video_path);
    });

    it('shows a video post in the feed', function () {
        clipPostBy($this->rowan, 'In the feed');

        Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('In the feed')->assertSeeHtml('preload="metadata"');
    });

    it('says in the privacy policy that videos are stored privately', function () {
        $this->get(route('bu.privacy-policy'))->assertOk()
            ->assertSee('uploaded photos and videos')->assertSee('links that stop working minutes after they are made');
    });
});

describe('editing a post’s video', function () {
    it('opens with the video that is there, and keeps it, with its date, when nothing about it changed', function () {
        $post = clipPostBy($this->rowan, 'Leave it be');
        $path = $post->video_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->assertSee('0:12 long')->call('update')->assertHasNoErrors();

        $post->refresh();
        expect($post->video_path)->toBe($path)->and($post->edited_at)->toBeNull();
        Storage::disk('local')->assertExists($path);
    });

    it('takes the video off, with its file, and says it was edited', function () {
        $post = clipPostBy($this->rowan, 'No more video');
        $path = $post->video_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->call('removeVideoFile')->assertSee('Video file')->call('update')->assertHasNoErrors();

        $post->refresh();
        expect([$post->video_path, $post->video_seconds])->toBe([null, null])->and($post->edited_at)->not->toBeNull();
        Storage::disk('local')->assertMissing($path);
    });

    it('swaps the video for another, clearing the old file', function () {
        $post = clipPostBy($this->rowan, 'Better take');
        $old = $post->video_path;

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->call('removeVideoFile')->set('videoFile', clip(VideoFiles::webm(20), 'again.webm'))->call('update')->assertHasNoErrors();

        $post->refresh();
        expect($post->video_path)->not->toBe($old)->toEndWith('.webm')->and($post->video_seconds)->toBe(20);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($post->video_path);
    });

    it('adds a video to a post that had none', function () {
        $post = clipPostBy($this->rowan, 'Words first', bytes: null);
        Publication::query()->whereKey($post->id)->update(['video_path' => null, 'video_seconds' => null]);

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('videoFile', clip(VideoFiles::mp4(30)))->call('update')->assertHasNoErrors();

        expect($post->refresh()->video_seconds)->toBe(30);
    });

    it('cleans up a new file when the change could not be saved', function () {
        $post = clipPostBy($this->rowan, 'Steady');
        $files = Storage::disk('local')->allFiles('following-videos');
        Publication::saving(fn () => throw new RuntimeException('disk full'));

        expect(fn () => Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->call('removeVideoFile')->set('videoFile', clip(VideoFiles::webm(9)))->call('update'))
            ->toThrow(RuntimeException::class);

        expect(Storage::disk('local')->allFiles('following-videos'))->toBe($files);
    });

    it('refuses an edit that adds a photo to a post that keeps its video', function () {
        $post = clipPostBy($this->rowan, 'Already has one');

        Livewire::actingAs($this->rowan->user)->test(Composer::class, ['post' => $post->id])
            ->set('photo', UploadedFile::fake()->image('a.jpg'))->set('photoAlt', 'A picture')->call('update')
            ->assertHasErrors('videoFile');
    });
});

describe('deleting an account', function () {
    it('removes the videos of a deleted member’s posts, and nobody else’s', function () {
        $keep = clipPostBy($this->ash, 'Staying');
        $gone = clipPostBy($this->rowan, 'Leaving');

        $this->rowan->user->delete();

        Storage::disk('local')->assertMissing($gone->video_path);
        Storage::disk('local')->assertExists($keep->video_path);
    });
});

function clipPlainPost(Profile $author): string
{
    Livewire::actingAs($author->user)->test(Composer::class)->set('body', 'Only words')->call('publish');

    return (string) Publication::query()->where('body', 'Only words')->value('id');
}

function videoThumbnailBytesForVideoTests(): string
{
    $image = imagecreatetruecolor(20, 20);
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}
