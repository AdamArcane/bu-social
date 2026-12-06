<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Coven\Social\Support\Avatar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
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
                    authorAvatarUrl: Avatar::url($author, $user),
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
}
