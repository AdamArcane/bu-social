<?php

declare(strict_types=1);

namespace bu\Social\Profile;

use App\Models\User;
use bu\Social\Support\ImageStore;
use bu\Social\Support\ProfileCover;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Media\Models\MediaAsset;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Deleting an account removes the member's rows through foreign keys, which know nothing about
 * files. This removes what they uploaded, their avatar and cover and the photos in their posts and the thumbnails of videos on their posts and comments, once the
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

        $covers = $profiles->clone()->get()->map(fn (Profile $profile): ?string => ProfileCover::path($profile))->filter()->values()->all();

        $photos = Publication::withTrashed()->whereIn('author_profile_id', $profiles->clone()->select('id'))
            ->whereNotNull('photo_path')->pluck('photo_path')->all();

        $thumbnails = [
            ...Publication::withTrashed()->whereIn('author_profile_id', $profiles->clone()->select('id'))->whereNotNull('embed_thumbnail_path')->pluck('embed_thumbnail_path')->all(),
            ...Publication::withTrashed()->whereIn('author_profile_id', $profiles->clone()->select('id'))->whereNotNull('link_preview_image_path')->pluck('link_preview_image_path')->all(),
            ...Engagement::query()->whereIn('actor_profile_id', $profiles->clone()->select('id'))->whereNotNull('embed_thumbnail_path')->pluck('embed_thumbnail_path')->all(),
        ];

        $videos = MediaAsset::query()->whereIn('owner_profile_id', $profiles->clone()->select('id'))
            ->whereIn('id', Publication::withTrashed()->whereNotNull('video_asset_id')->select('video_asset_id'))
            ->get(['disk', 'path'])->groupBy('disk');

        DB::afterCommit(function () use ($avatars, $covers, $photos, $thumbnails, $videos): void {
            $this->images->disk()->delete([...$avatars, ...$covers]);
            $this->images->disk(private: true)->delete([...$photos, ...$thumbnails]);
            foreach ($videos as $disk => $assets) {
                Storage::disk($disk)->delete($assets->pluck('path')->all());
            }
        });
    }
}
