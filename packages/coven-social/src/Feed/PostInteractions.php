<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Engagement\Actions\DeleteEngagement;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Likes and comments on any post the viewer may see. The module's own version only reaches
 * posts from people you follow, so a Friends of friends or Everyone post could be read but
 * not answered. This is the same flow, with VisiblePosts deciding which posts count.
 */
final readonly class PostInteractions
{
    public function __construct(
        private VisiblePosts $posts,
        private InteractWithFollowingPost $module,
        private CreateEngagement $create,
        private DeleteEngagement $delete,
        private CreateNotification $notify,
    ) {}

    public function like(Profile $viewer, string $postId, bool $like): void
    {
        Gate::authorize('social-network.engagement.create', [$viewer]);

        DB::transaction(function () use ($viewer, $postId, $like): void {
            $post = $this->posts->anywhere($viewer)->lockForUpdate()->findOrFail($postId);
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
            $post = $this->posts->anywhere($viewer)->findOrFail($postId);
            $parent = $parentId === null ? null : $this->module->comments($viewer, $postId)->findOrFail($parentId);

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
}
