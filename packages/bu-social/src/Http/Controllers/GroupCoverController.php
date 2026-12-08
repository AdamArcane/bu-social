<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use App\Support\StarterGroupActions;
use bu\Social\Support\GroupCover;
use bu\Social\Support\ImageStore;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A group's cover photo, for the people who can see the group. The file sits on the private disk,
 * so the only way to it is through this check, whichever disk that is (local, or a private R2 bucket).
 */
final class GroupCoverController
{
    public function __invoke(string $group, GetProfile $profiles, StarterGroupActions $groups, ImageStore $images): StreamedResponse
    {
        $community = $groups->group($group);
        $path = $community->getAttribute('cover_path');
        abort_unless(is_string($path) && $path !== '', 404);

        $membership = $groups->membership($profiles->forUser((int) auth()->id()), $community);
        abort_unless(GroupCover::visibleTo(auth()->user(), $community, $membership?->status === 'active'), 404);

        $disk = $images->disk(private: true);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
