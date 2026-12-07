<?php

use bu\Social\Livewire\Composer;
use bu\Social\Livewire\EditProfile;
use bu\Social\Support\Avatar;
use bu\Social\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

/** A JPEG with a location and a camera make written into it, the way a phone does. */
function bu_jpeg_with_metadata(int $width, int $height): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 40, 90, 120));
    ob_start();
    imagejpeg($image, null, 95);
    $jpeg = (string) ob_get_clean();

    // An APP1 segment with an EXIF header and a marker string, right after the SOI marker.
    $payload = "Exif\0\0SECRET-CAMERA-OWNER";
    $segment = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

    return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
}

function bu_upload(string $name, string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

it('shrinks a large photo to the configured edge and stores it as WebP without its metadata', function () {
    Storage::fake('public');
    config(['bu.media.sizes.avatar' => 300]);
    $original = bu_jpeg_with_metadata(1200, 600);
    expect($original)->toContain('SECRET-CAMERA-OWNER');

    $path = app(ImageStore::class)->store(bu_upload('big.jpg', $original), 'avatars', 'avatar');

    expect($path)->toStartWith('avatars/')->toEndWith('.webp');
    $stored = Storage::disk('public')->get($path);
    expect($stored)->not->toContain('SECRET-CAMERA-OWNER')
        ->and(strlen($stored))->toBeLessThan(strlen($original));
    [$width, $height] = getimagesizefromstring($stored);
    expect([$width, $height])->toBe([300, 150]);
});

it('does not upscale a small photo', function () {
    Storage::fake('public');

    $path = app(ImageStore::class)->store(UploadedFile::fake()->image('small.png', 120, 80), 'avatars', 'avatar');

    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect([$width, $height])->toBe([120, 80]);
});

it('keeps only the processed file and nothing else', function () {
    Storage::fake('public');

    app(ImageStore::class)->store(UploadedFile::fake()->image('me.jpg', 800, 800), 'avatars', 'avatar');

    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
});

it('refuses a file that is not an image', function () {
    Storage::fake('public');

    expect(app(ImageStore::class)->store(bu_upload('x.jpg', 'not an image'), 'avatars', 'avatar'))->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('uses the disk named in config, for avatars and for private photos', function () {
    Storage::fake('media-public');
    Storage::fake('media-private');
    config(['bu.media.disk' => 'media-public', 'bu.media.private_disk' => 'media-private']);

    $public = app(ImageStore::class)->store(UploadedFile::fake()->image('a.jpg', 100, 100), 'avatars', 'avatar');
    $private = app(ImageStore::class)->store(UploadedFile::fake()->image('b.jpg', 100, 100), 'following-photos', 'photo', private: true);

    Storage::disk('media-public')->assertExists($public);
    Storage::disk('media-private')->assertExists($private);
    expect(ImageStore::diskName())->toBe('media-public')->and(ImageStore::diskName(true))->toBe('media-private');
});

it('serves an avatar from the configured disk, using its public url', function () {
    Storage::fake('media-public', ['url' => 'https://cdn.example.test/media-public']);
    config(['bu.media.disk' => 'media-public']);
    $user = buMember();
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['avatar_path' => 'avatars/a.webp']);

    $url = Avatar::url($profile->refresh(), $user);

    expect($url)->toBe('https://cdn.example.test/media-public/avatars/a.webp');
});

it('stores a profile photo through the resizer and removes the previous one', function () {
    Storage::fake('public');
    $user = buMember();
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => 'robin_ash']);
    $old = app(ImageStore::class)->store(UploadedFile::fake()->image('old.jpg', 100, 100), 'avatars', 'avatar');
    $profile->update(['avatar_path' => $old]);

    Livewire::actingAs($user)->test(EditProfile::class)
        ->set('photo', bu_upload('new.jpg', bu_jpeg_with_metadata(2000, 2000)))
        ->call('save')->assertHasNoErrors();

    $new = $profile->refresh()->avatar_path;
    expect($new)->toEndWith('.webp')->not->toBe($old);
    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($new);
    [$width] = getimagesizefromstring(Storage::disk('public')->get($new));
    expect($width)->toBe(512);
});

it('keeps a post photo on the private disk, resized, and serves it only to people who may see the post', function () {
    Storage::fake('local');
    $authorUser = buMember('Author');
    $friendUser = buMember('Friend');
    $strangerUser = buMember('Stranger');
    $repo = app(ProfileRepository::class);
    $repo->forUser($authorUser->getKey())->update(['handle' => 'author_x']);

    Livewire::actingAs($authorUser)->test(Composer::class)
        ->set('audience', 'private')
        ->set('photo', bu_upload('big.jpg', bu_jpeg_with_metadata(3000, 2000)))
        ->set('photoAlt', 'A blue wall')
        ->call('publish')->assertHasNoErrors();

    $post = Publication::query()->sole();
    expect($post->photo_path)->toEndWith('.webp');
    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($post->photo_path));
    expect([$width, $height])->toBe([1600, 1067]);

    $url = route('bu.post.photo', ['post' => $post->getKey()]);
    $response = $this->actingAs($authorUser)->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=86400');
    $this->actingAs($strangerUser)->get($url)->assertNotFound();
    $this->actingAs($friendUser)->get($url)->assertNotFound();
});

it('answers 404 when the photo file has gone missing or is not an image', function () {
    Storage::fake('local');
    $user = buMember();
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $post = Publication::query()->create([
        'id' => (string) Str::uuid(), 'author_profile_id' => $profile->getKey(), 'kind' => 'post', 'state' => 'published',
        'audience' => 'private', 'body' => 'hi', 'published_at' => now()->subMinute(),
    ]);
    $post->forceFill(['photo_path' => 'following-photos/gone.webp'])->save();
    $url = route('bu.post.photo', ['post' => $post->getKey()]);

    $this->actingAs($user)->get($url)->assertNotFound();

    Storage::disk('local')->put('following-photos/gone.webp', 'plain text, not an image');
    $this->actingAs($user)->get($url)->assertNotFound();
});

it('fails loudly when a media disk is not configured', function () {
    config(['bu.media.disk' => null]);

    expect(fn () => ImageStore::diskName())->toThrow(RuntimeException::class, 'BU_MEDIA_DISK');
});

it('defines the private R2 disk as its own bucket with no public url, and serves post photos from it', function () {
    $disk = config('filesystems.disks.r2-private');
    expect($disk['driver'])->toBe('s3')
        ->and($disk)->not->toHaveKey('url')
        ->and($disk['visibility'])->toBe('private');

    Storage::fake('r2-private');
    config(['bu.media.private_disk' => 'r2-private']);
    $user = buMember();
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $path = app(ImageStore::class)->store(bu_upload('a.jpg', bu_jpeg_with_metadata(800, 600)), 'following-photos', 'photo', private: true);
    $post = Publication::query()->create([
        'id' => (string) Str::uuid(), 'author_profile_id' => $profile->getKey(), 'kind' => 'post', 'state' => 'published',
        'audience' => 'private', 'body' => 'hi', 'published_at' => now()->subMinute(),
    ]);
    $post->forceFill(['photo_path' => $path])->save();

    Storage::disk('r2-private')->assertExists($path);
    $this->actingAs($user)->get(route('bu.post.photo', ['post' => $post->getKey()]))->assertOk();
});
