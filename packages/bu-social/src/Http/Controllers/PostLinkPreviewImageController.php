<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Feed\VisiblePosts;
use bu\Social\Support\ImageStore;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PostLinkPreviewImageController
{
    public function __invoke(string $post, GetProfile $profiles, VisiblePosts $visible, ImageStore $images): StreamedResponse
    {
        $viewer = $profiles->forUser((int) auth()->id());
        $publication = $visible->anywhere($viewer)->whereNotNull('link_preview_image_path')->findOrFail($post);
        $response = $images->response($publication->link_preview_image_path);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
