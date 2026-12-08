<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Notifications\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Engagement\Actions\DeleteEngagement;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Reactions and comments on any post the viewer may see. The module's own version only reaches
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
        private Notifier $notifier,
    ) {}

    /**
     * Set the viewer's one reaction to a post, or take it back with null. Choosing a different
     * reaction replaces the old one, and only a first reaction tells the author.
     */
    public function react(Profile $viewer, string $postId, ?string $reaction): void
    {
        Gate::authorize('social-network.engagement.create', [$viewer]);

        if ($reaction !== null && ! array_key_exists($reaction, config('bu.reactions'))) {
            throw new InvalidArgumentException("Unknown reaction [{$reaction}].");
        }

        DB::transaction(function () use ($viewer, $postId, $reaction): void {
            $post = $this->posts->anywhere($viewer)->lockForUpdate()->findOrFail($postId);
            $attributes = ['kind' => 'reaction', 'target_type' => 'publication', 'target_id' => $post->getKey()];
            $existing = Engagement::query()->where($attributes)->where('actor_profile_id', $viewer->getKey())->first();

            if ($existing?->reaction_type === $reaction) {
                return;
            }

            if ($existing !== null) {
                $this->delete->handle($viewer, $existing);
            }

            if ($reaction === null) {
                return;
            }

            $this->create->handle($viewer, [...$attributes, 'reaction_type' => $reaction]);

            if ($existing === null) {
                $this->notifier->postReacted($viewer, $post->author_profile_id, (string) $post->getKey());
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

            $kind = $parent?->actor_profile_id === $post->author_profile_id ? Notifier::COMMENT_REPLY : Notifier::POST_COMMENT;
            $this->notifier->commented($kind, $viewer, $post->author_profile_id, $postId);

            if ($parent !== null && $parent->actor_profile_id !== $post->author_profile_id) {
                $this->notifier->commented(Notifier::COMMENT_REPLY, $viewer, $parent->actor_profile_id, $postId);
            }
        });
    }
}
