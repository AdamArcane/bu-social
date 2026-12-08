<?php

declare(strict_types=1);

namespace bu\Social\Embeds;

use bu\Social\Support\ImageStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * The picture a video shows before it is played. It is fetched from the platform once, when the
 * post or comment is saved, and kept on the private disk like a post's photo, so a visitor's
 * browser never contacts the platform just by seeing the page. A platform that cannot give one
 * leaves the video without a thumbnail, which the page shows as a plain labelled placeholder.
 */
final readonly class EmbedThumbnails
{
    private const TIMEOUT_SECONDS = 5;

    private const MAX_BYTES = 2 * 1024 * 1024;

    public function __construct(private ImageStore $images) {}

    /** The stored path of the video's thumbnail, or null when there is none (or no video). */
    public function fetch(?Embed $embed): ?string
    {
        $source = $embed === null ? null : $this->source($embed);
        $bytes = $source === null ? null : $this->download($source);

        return $bytes === null ? null : $this->store($bytes);
    }

    /**
     * What an edited model should carry for $embed: what it has when the video is unchanged,
     * otherwise a fresh thumbnail.
     *
     * @return array{embed_platform: ?string, embed_id: ?string, embed_hash: ?string, embed_thumbnail_path: ?string}
     */
    public function columnsFor(Model $model, ?Embed $embed): array
    {
        $unchanged = $embed !== null && $embed->equals(Embed::fromModel($model));

        return Embed::columns($embed, $unchanged ? $model->getAttribute('embed_thumbnail_path') : $this->fetch($embed));
    }

    /** Remove a thumbnail nothing points at any more. */
    public function forget(?string $path): void
    {
        if ($path !== null) {
            $this->images->disk(private: true)->delete($path);
        }
    }

    private function source(Embed $embed): ?string
    {
        $host = (string) config("bu.embeds.{$embed->platform}.thumbnail_host");

        return match ($embed->platform) {
            'youtube' => "https://{$host}/vi/{$embed->id}/hqdefault.jpg",
            'vimeo' => $this->vimeoSource($embed, $host),
        };
    }

    /** Vimeo names the thumbnail in its oEmbed answer; only an address on its own image host is followed. */
    private function vimeoSource(Embed $embed, string $host): ?string
    {
        $answer = $this->get('https://vimeo.com/api/oembed.json', ['url' => $embed->canonicalUrl(), 'width' => 640]);
        $thumbnail = $answer?->json('thumbnail_url');

        return is_string($thumbnail) && str_starts_with($thumbnail, "https://{$host}/") ? $thumbnail : null;
    }

    private function download(string $url): ?string
    {
        $body = $this->get($url)?->body();

        return $body !== null && $body !== '' && strlen($body) <= self::MAX_BYTES ? $body : null;
    }

    /** @param array<string, mixed> $query */
    private function get(string $url, array $query = []): ?Response
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->withOptions(['allow_redirects' => false])->get($url, $query);
        } catch (ConnectionException) {
            return null;
        }

        return $response->successful() ? $response : null;
    }

    /** Decoded and re-encoded like any photo, so only a real image is kept, without its metadata. */
    private function store(string $bytes): ?string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'embed');
        file_put_contents($temporary, $bytes);

        try {
            return $this->images->store(new UploadedFile($temporary, 'thumbnail', test: true), 'embed-thumbnails', 'photo', private: true);
        } finally {
            unlink($temporary);
        }
    }
}
