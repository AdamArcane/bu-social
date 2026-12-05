<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Reads a viewer's home feed, newest first.
 *
 * Deliberately chronological: no ranking and no engagement signals. Upstream GetFeed
 * is not used because its cursor compares random UUIDs, so its "next page" skips and
 * repeats entries.
 */
final class HomeTimeline
{
    /** @return Collection<int, PostView> */
    public function forViewer(Profile $viewer, int $limit): Collection
    {
        $publicationIds = FeedEntry::query()
            ->where('viewer_profile_id', $viewer->getKey())
            ->where('item_type', FanOutPublication::ITEM_TYPE)
            ->where(fn ($q) => $q->whereNull('visible_at')->orWhere('visible_at', '<=', now()))
            ->orderByDesc('visible_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->pluck('item_id');

        $publications = Publication::query()
            ->whereIn('id', $publicationIds)
            ->where('state', 'published')
            ->get()
            ->keyBy('id');

        $profiles = Profile::query()->whereIn('id', $publications->pluck('author_profile_id')->unique())->get()->keyBy('id');
        $users = $this->users($profiles->pluck('user_id')->unique());

        return $publicationIds
            ->map(function (string $id) use ($publications, $profiles, $users, $viewer): ?PostView {
                $publication = $publications->get($id);
                $author = $publication ? $profiles->get($publication->author_profile_id) : null;

                if ($publication === null || $author === null) {
                    return null;
                }

                $user = $users->get($author->user_id);

                return new PostView(
                    id: (string) $publication->getKey(),
                    authorName: (string) ($user?->getAttribute('name') ?: $author->handle),
                    authorHandle: (string) $author->handle,
                    authorAvatarUrl: $this->avatarUrl($author, $user),
                    title: $publication->title,
                    body: (string) $publication->body,
                    audience: (string) $publication->audience,
                    publishedAt: $publication->published_at ?? $publication->created_at,
                    isOwn: $author->getKey() === $viewer->getKey(),
                );
            })
            ->filter()
            ->values();
    }

    /** @return Collection<int|string, Model> */
    private function users(Collection $ids): Collection
    {
        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! class_exists($model)) {
            return collect();
        }

        return $model::query()->whereIn('id', $ids)->get()->keyBy('id');
    }

    private function avatarUrl(Profile $profile, ?Model $user): ?string
    {
        if (is_string($profile->avatar_path) && $profile->avatar_path !== '') {
            return str_starts_with($profile->avatar_path, 'http') ? $profile->avatar_path : Storage::disk('public')->url($profile->avatar_path);
        }

        // Only an uploaded photo: Jetstream's fallback is a third-party initials service,
        // and the card draws its own initials instead.
        if ($user !== null && $user->getAttribute('profile_photo_path')) {
            return $user->getAttribute('profile_photo_url');
        }

        return null;
    }
}
