<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Feed\VisiblePosts;
use bu\Social\Support\ImageStore;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The thumbnail of a video on a post or comment, for people that post is for. Like a post's
 * photo it sits on the private disk, so the only way to it is through these checks. A comment's
 * thumbnail is only as visible as the post it is on, and its writer must not be someone blocked.
 */
final class EmbedThumbnailController
{
    public function post(string $post, GetProfile $profiles, VisiblePosts $visible, ImageStore $images): StreamedResponse
    {
        $publication = $visible->anywhere($profiles->forUser((int) auth()->id()))->whereNotNull('embed_thumbnail_path')->findOrFail($post);

        return $images->response($publication->embed_thumbnail_path);
    }

    public function comment(string $comment, GetProfile $profiles, VisiblePosts $visible, InteractWithFollowingPost $interact, ImageStore $images): StreamedResponse
    {
        $viewer = $profiles->forUser((int) auth()->id());
        $engagement = $interact->visibleEngagements($viewer)->whereIn('kind', ['comment', 'reply'])->whereNotNull('embed_thumbnail_path')->findOrFail($comment);

        // A reply answers a comment, which is on the post.
        $postId = $engagement->kind === 'comment' ? $engagement->target_id : Engagement::query()->whereKey($engagement->target_id)->value('target_id');
        $visible->anywhere($viewer)->findOrFail($postId);

        return $images->response($engagement->embed_thumbnail_path);
    }
}
