<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Feed\PostVideos;
use bu\Social\Feed\VisiblePosts;
use Liberu\SocialNetwork\Media\Models\MediaAsset;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PostVideoController
{
    public function __invoke(string $post, GetProfile $profiles, VisiblePosts $visible, PostVideos $videos): BinaryFileResponse
    {
        $viewer = $profiles->forUser((int) auth()->id());
        $publication = $visible->anywhere($viewer)->whereNotNull('video_asset_id')->findOrFail($post);
        $asset = MediaAsset::query()->where('owner_profile_id', $publication->author_profile_id)
            ->where('type', 'video')->where('state', 'ready')->findOrFail($publication->video_asset_id);

        return $videos->response($asset);
    }
}
