<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Feed\VisiblePosts;
use bu\Social\Support\ImageStore;
use finfo;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The photo inside a post, for people the post is for. The file sits on the private disk, so the
 * only way to it is through this check, whichever disk that is (local, or a private R2 bucket).
 */
final class PostPhotoController
{
    public function __invoke(string $post, GetProfile $profiles, VisiblePosts $visible, ImageStore $images): StreamedResponse
    {
        $viewer = $profiles->forUser((int) auth()->id());
        $publication = $visible->anywhere($viewer)->whereNotNull('photo_path')->findOrFail($post);

        $disk = $images->disk(private: true);
        abort_unless($disk->exists($publication->photo_path), 404);

        // From the file's own first bytes: the disk's mimeType() falls back to the extension for
        // anything it cannot place, so a text file named .webp would be served as an image.
        $stream = $disk->readStream($publication->photo_path);
        $contentType = (new finfo(FILEINFO_MIME_TYPE))->buffer((string) fread($stream, 64));
        fclose($stream);
        abort_unless(in_array($contentType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

        return $disk->response($publication->photo_path, headers: [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
