<?php

declare(strict_types=1);

namespace bu\Social\Profile;

use App\Models\User;
use bu\Social\Support\ImageStore;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Deleting an account removes the member's rows through foreign keys, which know nothing about
 * files. This removes what they uploaded, their avatar and the photos and videos in their posts and the thumbnails of videos on their posts and comments, once the
 * deletion has committed, so a rolled-back deletion never loses a photo.
 */
final readonly class DeletedMemberFiles
{
    public function __construct(private ImageStore $images) {}

    /** Call before the member's rows go: it reads their paths, then removes the files after commit. */
    public function forgetAfterDelete(User $user): void
    {
        $profiles = Profile::query()->where('user_id', $user->getKey());

        $avatars = $profiles->clone()->whereNotNull('avatar_path')->pluck('avatar_path')
            ->filter(fn (string $path): bool => ! str_starts_with($path, 'http'))
            ->values()->all();

        $photos = Publication::withTrashed()->whereIn('author_profile_id', $profiles->clone()->select('id'))
            ->whereNotNull('photo_path')->pluck('photo_path')->all();

        $videos = Publication::withTrashed()->whereIn('author_profile_id', $profiles->clone()->select('id'))
            ->whereNotNull('video_path')->pluck('video_path')->all();

        $thumbnails = [
            ...Publication::withTrashed()->whereIn('author_profile_id', $profiles->clone()->select('id'))->whereNotNull('embed_thumbnail_path')->pluck('embed_thumbnail_path')->all(),
            ...Engagement::query()->whereIn('actor_profile_id', $profiles->clone()->select('id'))->whereNotNull('embed_thumbnail_path')->pluck('embed_thumbnail_path')->all(),
        ];

        DB::afterCommit(function () use ($avatars, $photos, $videos, $thumbnails): void {
            $this->images->disk()->delete($avatars);
            $this->images->disk(private: true)->delete([...$photos, ...$videos, ...$thumbnails]);
        });
    }
}
