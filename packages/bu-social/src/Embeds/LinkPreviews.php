<?php

declare(strict_types=1);

namespace bu\Social\Embeds;

use DOMDocument;
use finfo;
use GuzzleHttp\Psr7\Uri;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final readonly class LinkPreviews
{
    /** The most fetched from a pasted link: a page, a photo or a short video, whatever the upload limits allow. */
    private const MAX_FETCH_BYTES = 12 * 1024 * 1024;

    private const IMAGES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private const POSTER_BYTES = 2 * 1024 * 1024;

    public function __construct(private PublicLinkFetcher $fetcher) {}

    /**
     * @return array{upload: TemporaryUploadedFile}|array{card: array{url: string, title: string, description: ?string}, image: ?TemporaryUploadedFile}|null
     */
    public function resolve(string $url): ?array
    {
        $page = $this->fetcher->fetch($url, self::MAX_FETCH_BYTES);
        if ($page === null) {
            return null;
        }

        $bytes = $page['body'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (in_array($mime, self::IMAGES, true) || str_starts_with((string) $mime, 'video/')) {
            return $this->media($page['url'], $bytes, $mime);
        }

        if (! in_array($page['type'], ['text/html', 'application/xhtml+xml'], true)) {
            return null;
        }

        return $this->website($page['url'], $bytes);
    }

    /** @return array{url: string, title: string, description: ?string}|null */
    public static function card(Publication $post): ?array
    {
        if ($post->link_preview_url === null) {
            return null;
        }

        return [
            'url' => $post->link_preview_url,
            'title' => $post->link_preview_title,
            'description' => $post->link_preview_description,
        ];
    }

    /** @return array{upload: TemporaryUploadedFile}|null */
    private function media(string $url, string $bytes, string $mime): ?array
    {
        if (in_array($mime, self::IMAGES, true)) {
            $limit = ($mime === 'image/gif' ? 8 : 5) * 1024 * 1024;
            if (strlen($bytes) > $limit || ! $this->hasImageDimensions($bytes, 8000)) {
                return null;
            }
        }

        $filename = (new Uri($url))->getPath();
        $name = Str::limit(basename($filename), 120, '') ?: 'linked-media';
        $file = $this->stage($bytes, $name, $mime);

        return $file === null ? null : ['upload' => $file];
    }

    /**
     * @return array{card: array{url: string, title: string, description: ?string}, image: ?TemporaryUploadedFile}
     */
    private function website(string $url, string $html): array
    {
        $uri = new Uri($url);
        $document = new DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        $meta = [];
        foreach ($document->getElementsByTagName('meta') as $tag) {
            $name = strtolower($tag->getAttribute('property') ?: $tag->getAttribute('name'));
            if ($tag->getAttribute('content') !== '') {
                $meta[$name] ??= $tag->getAttribute('content');
            }
        }

        $title = $meta['og:title'] ?? $meta['twitter:title'] ?? $document->getElementsByTagName('title')->item(0)?->textContent ?? '';
        $description = $meta['og:description'] ?? $meta['twitter:description'] ?? $meta['description'] ?? '';
        $poster = $meta['og:image:secure_url'] ?? $meta['og:image'] ?? $meta['twitter:image'] ?? null;

        return [
            'card' => [
                'url' => $url,
                'title' => $this->text($title, 200) ?: $uri->getHost(),
                'description' => $this->text($description, 320) ?: null,
            ],
            'image' => $poster === null ? null : $this->poster($uri, trim($poster)),
        ];
    }

    private function text(string $value, int $length): string
    {
        return Str::limit(Str::squish($value), $length, '');
    }

    private function poster(Uri $page, string $source): ?TemporaryUploadedFile
    {
        $url = $source === '' ? null : PublicLinkFetcher::resolve($page, $source);
        $image = $url === null ? null : $this->fetcher->fetch($url, self::POSTER_BYTES);
        if ($image === null) {
            return null;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($image['body']);
        if (! in_array($mime, self::IMAGES, true) || ! $this->hasImageDimensions($image['body'], 4000)) {
            return null;
        }

        return $this->stage($image['body'], 'preview-image', $mime);
    }

    private function hasImageDimensions(string $bytes, int $maxEdge): bool
    {
        $size = @getimagesizefromstring($bytes);

        return $size !== false && max($size[0], $size[1]) <= $maxEdge;
    }

    private function stage(string $bytes, string $name, string $mime): ?TemporaryUploadedFile
    {
        $file = tmpfile();
        if ($file === false) {
            return null;
        }

        try {
            if (fwrite($file, $bytes) !== strlen($bytes)) {
                return null;
            }

            $upload = new UploadedFile(stream_get_meta_data($file)['uri'], $name, $mime, test: true);
            FileUploadConfiguration::storage();
            $path = FileUploadConfiguration::storeTemporaryFile($upload, FileUploadConfiguration::disk());

            return $path ? TemporaryUploadedFile::createFromLivewire(basename($path)) : null;
        } finally {
            fclose($file);
        }
    }
}
