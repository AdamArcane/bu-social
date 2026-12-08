<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Feed\VisiblePosts;
use bu\Social\Support\ImageStore;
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

        return $images->response($publication->photo_path);
    }
}
