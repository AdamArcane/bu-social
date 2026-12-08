<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Feed\VisiblePosts;
use bu\Social\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;

/**
 * The uploaded video inside a post, for people the post is for. The file sits on the private disk,
 * so the only way to it is this check, which hands back a short-lived signed link to the file (a
 * private R2 bucket, or the signed route of the local disk). The link lets the browser seek and
 * stream without the app carrying the bytes, and stops working minutes later.
 */
final class PostVideoController
{
    public function __invoke(string $post, GetProfile $profiles, VisiblePosts $visible, ImageStore $images): RedirectResponse
    {
        $viewer = $profiles->forUser((int) auth()->id());
        $publication = $visible->anywhere($viewer)->whereNotNull('video_path')->findOrFail($post);

        $link = $images->disk(private: true)->temporaryUrl($publication->video_path, now()->addMinutes((int) config('bu.video.link_minutes')));

        return redirect()->away($link)->withHeaders(['Cache-Control' => 'private, no-store']);
    }
}
