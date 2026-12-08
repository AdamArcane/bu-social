<?php

use bu\Social\Embeds\PublicLinkFetcher;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Post;
use GuzzleHttp\Psr7\Uri;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Media\Models\MediaAsset;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;
use Mockery\MockInterface;

function linkPreviewPng(): string
{
    $image = UploadedFile::fake()->image('picture.png', 120, 60);

    return (string) file_get_contents($image->getRealPath());
}

it('shows an Open Graph card and serves its saved image only to people in the post audience', function () {
    Storage::fake('local');
    $writer = buMember();
    $other = buMember('Someone else');
    $url = 'https://journal.example/story';
    $poster = 'https://journal.example/preview/image.png';
    $image = linkPreviewPng();

    $this->mock(PublicLinkFetcher::class, function (MockInterface $fetcher) use ($url, $poster, $image): void {
        $fetcher->shouldReceive('fetch')->once()->with($url, 12 * 1024 * 1024)
            ->andReturn(['url' => $url, 'type' => 'text/html', 'body' => <<<'HTML'
                <!doctype html><html><head>
                    <title>Fallback title</title>
                    <meta property="og:title" content="Gardens &amp; the coast">
                    <meta property="og:description" content="A walk worth taking">
                    <meta property="og:image" content="/preview/image.png">
                </head><body>An article</body></html>
                HTML]);
        $fetcher->shouldReceive('fetch')->once()->with($poster, 2 * 1024 * 1024)
            ->andReturn(['url' => $poster, 'type' => 'image/png', 'body' => $image]);
    });

    Livewire::actingAs($writer)->test(Composer::class)
        ->assertSeeHtml('data-preview-links')
        ->set('body', $url)
        ->set('audience', 'private')
        ->call('attachExternalLink', $url)
        ->assertSet('expanded', true)
        ->assertSee('Gardens & the coast')
        ->assertSee('A walk worth taking')
        ->assertSeeHtml('aria-label="Remove link preview"')
        ->call('publish')->assertHasNoErrors()
        ->assertSet('linkPreview', null);

    $post = Publication::query()->sole();
    $path = $post->link_preview_image_path;
    $preview = route('bu.post.link-preview-image', ['post' => $post->id]);

    Storage::disk('local')->assertExists($path);
    Livewire::actingAs($writer)->test(Post::class, ['post' => $post->id])
        ->assertSee('Gardens & the coast')->assertSeeHtml($preview)->assertDontSeeHtml($poster);
    $this->actingAs($writer)->get($preview)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->actingAs($other)->get($preview)->assertNotFound();

    Livewire::actingAs($writer)->test(Composer::class, ['post' => $post->id])
        ->assertSee('A walk worth taking')
        ->set('body', 'Updated: '.$url)
        ->call('update')->assertHasNoErrors();
    expect($post->refresh()->link_preview_image_path)->toBe($path);
    Storage::disk('local')->assertExists($path);

    Livewire::actingAs($writer)->test(Composer::class, ['post' => $post->id])
        ->call('removeLinkPreview')
        ->call('update')->assertHasNoErrors();

    expect($post->refresh()->link_preview_url)->toBeNull();
    Storage::disk('local')->assertMissing($path);
    $this->actingAs($writer)->get($preview)->assertNotFound();
});

it('imports a direct image URL through the regular photo attachment flow', function () {
    Storage::fake('local');
    $writer = buMember();
    $url = 'https://media.example/photo';
    $image = linkPreviewPng();

    $this->mock(PublicLinkFetcher::class, function (MockInterface $fetcher) use ($url, $image): void {
        $fetcher->shouldReceive('fetch')->once()->with($url, 12 * 1024 * 1024)
            ->andReturn(['url' => $url, 'type' => 'image/png', 'body' => $image]);
    });

    Livewire::actingAs($writer)->test(Composer::class)
        ->set('body', $url)
        ->call('attachExternalLink', $url)
        ->assertSeeHtml('aria-label="Remove photo"')
        ->call('publish')->assertHasNoErrors();

    $post = Publication::query()->sole();
    expect($post->photo_path)->toEndWith('.webp')->and($post->link_preview_url)->toBeNull();
    Storage::disk('local')->assertExists($post->photo_path);
});

it('imports direct video links into private storage and renders an inline player', function () {
    Storage::fake('local');
    $writer = buMember();
    $url = 'https://media.example/video.mp4';
    $bytes = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free";

    $this->mock(PublicLinkFetcher::class, function (MockInterface $fetcher) use ($url, $bytes): void {
        $fetcher->shouldReceive('fetch')->once()->with($url, 12 * 1024 * 1024)
            ->andReturn(['url' => $url, 'type' => 'video/mp4', 'body' => $bytes]);
    });

    Livewire::actingAs($writer)->test(Composer::class)
        ->set('body', $url)
        ->call('attachExternalLink', $url)
        ->assertSeeHtml('playsinline')
        ->call('publish')->assertHasNoErrors();

    $post = Publication::query()->sole();
    $asset = MediaAsset::query()->findOrFail($post->video_asset_id);
    expect($asset->mime_type)->toBe('video/mp4')->and($asset->disk)->toBe('local');

    Livewire::actingAs($writer)->test(Home::class)
        ->assertSeeHtml('src="'.route('bu.post.video', ['post' => $post->id]).'" controls playsinline preload="auto"');
});

it('recognizes pasted YouTube and Vimeo links without sending them through the generic fetcher', function (string $url, string $platform) {
    Storage::fake('local');
    Http::fake(['*' => Http::response('', 404)]);
    $writer = buMember();

    $this->mock(PublicLinkFetcher::class, fn (MockInterface $fetcher) => $fetcher->shouldNotReceive('fetch'));
    Livewire::actingAs($writer)->test(Composer::class)
        ->set('body', $url)
        ->call('attachExternalLink', $url)
        ->assertSee($platform.' video')
        ->call('publish')->assertHasNoErrors();

    expect(Publication::query()->sole()->embed_platform)->toBe(strtolower($platform));
})->with([
    ['https://youtu.be/dQw4w9WgXcQ', 'YouTube'],
    ['https://vimeo.com/76979871', 'Vimeo'],
]);

it('keeps the pasted text when a preview cannot be made', function () {
    $url = 'https://journal.example/unavailable';
    $this->mock(PublicLinkFetcher::class, fn (MockInterface $fetcher) => $fetcher->shouldReceive('fetch')->once()->andReturnNull());

    Livewire::actingAs(buMember())->test(Composer::class)
        ->set('body', $url)
        ->call('attachExternalLink', $url)
        ->assertSee('A preview is unavailable for that link.')
        ->assertSet('body', $url)
        ->call('publish')->assertHasNoErrors();

    expect(Publication::query()->sole()->body)->toBe($url);
});

it('limits link fetching and redirect destinations to ordinary public web addresses', function () {
    $base = new Uri('https://example.com/stories/index.html');

    expect(PublicLinkFetcher::resolve($base, '../header.png'))->toBe('https://example.com/header.png')
        ->and(PublicLinkFetcher::resolve($base, 'file:///image.png'))->toBeNull()
        ->and(PublicLinkFetcher::webUri('http://localhost'))->toBeNull()
        ->and(PublicLinkFetcher::webUri('https://user@example.com/'))->toBeNull()
        ->and(PublicLinkFetcher::webUri('https://example.com:8080/'))->toBeNull();
});
