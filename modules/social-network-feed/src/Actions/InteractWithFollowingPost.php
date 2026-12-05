<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Feed\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Engagement\Actions\DeleteEngagement;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;

final readonly class InteractWithFollowingPost
{
    public function __construct(
        private GetFollowingPosts $posts,
        private CreateEngagement $create,
        private DeleteEngagement $delete,
        private CreateNotification $notify,
    ) {}

    public function like(Profile $viewer, string $postId, bool $like): void
    {
        Gate::authorize('social-network.engagement.create', [$viewer]);

        DB::transaction(function () use ($viewer, $postId, $like): void {
            $post = $this->posts->query($viewer)->lockForUpdate()->findOrFail($postId);
            $attributes = ['kind' => 'reaction', 'reaction_type' => 'like', 'target_type' => 'publication', 'target_id' => $post->getKey()];
            $existing = Engagement::query()->where($attributes)->where('actor_profile_id', $viewer->getKey())->first();

            if ($like && $existing === null) {
                $this->create->handle($viewer, $attributes);
            } elseif (! $like && $existing !== null) {
                $this->delete->handle($viewer, $existing);
            }
        });
    }

    public function comment(Profile $viewer, string $postId, string $body, ?string $parentId): void
    {
        DB::transaction(function () use ($viewer, $postId, $body, $parentId): void {
            $post = $this->posts->query($viewer)->findOrFail($postId);
            $parent = $parentId === null ? null : $this->comments($viewer, $postId)->findOrFail($parentId);

            $this->create->handle($viewer, [
                'kind' => $parent === null ? 'comment' : 'reply',
                'target_type' => $parent === null ? 'publication' : 'engagement',
                'target_id' => $parent?->getKey() ?? $post->getKey(),
                'body' => $body,
            ]);

            if (! config()->has('social-network-notifications.channels')) {
                return;
            }

            if ($post->author_profile_id !== $viewer->getKey()) {
                $kind = $parent?->actor_profile_id === $post->author_profile_id ? 'comment_reply' : 'post_comment';
                $this->notify->handle($post->author_profile_id, $kind, ['publication_id' => $postId]);
            }

            if ($parent !== null && $parent->actor_profile_id !== $viewer->getKey()
                && $parent->actor_profile_id !== $post->author_profile_id) {
                $this->notify->handle($parent->actor_profile_id, 'comment_reply', ['publication_id' => $postId]);
            }
        });
    }

    /** @return Builder<Engagement> */
    public function comments(Profile $viewer, string $postId): Builder
    {
        return $this->visibleEngagements($viewer)->where([
            'kind' => 'comment', 'target_type' => 'publication', 'target_id' => $postId,
        ]);
    }

    /** @return Builder<Engagement> */
    public function visibleEngagements(Profile $viewer): Builder
    {
        return Engagement::query()
            ->whereNotIn('actor_profile_id', Block::query()->where('source_profile_id', $viewer->getKey())->select('target_profile_id'))
            ->whereNotIn('actor_profile_id', Block::query()->where('target_profile_id', $viewer->getKey())->select('source_profile_id'))
            ->whereNotIn('actor_profile_id', $viewer->blockedProfiles()->select('social_profiles.id')->getQuery())
            ->whereNotIn('actor_profile_id', $viewer->blockedByProfiles()->select('social_profiles.id')->getQuery())
            ->whereHas('actor', fn (Builder $actor) => $actor->where('lifecycle_state', 'active')->orWhereKey($viewer->getKey()));
    }
}
