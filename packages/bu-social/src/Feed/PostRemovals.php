<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Encouragement\GentleNotifications;
use bu\Social\Safety\Moderators;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Actions\DeletePublication;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * The one way a post stops being shown after it was posted. Posts are soft-deleted upstream and
 * every reader goes through VisiblePosts, so removing the row hides the post everywhere at once.
 * Each removal is recorded in BU_post_removals; when an administrator removes a post, its author
 * is told, gently, with the reason if one was given.
 */
final readonly class PostRemovals
{
    public function __construct(private DeletePublication $delete, private CreateNotification $notify) {}

    /**
     * An author deleting their own post. The post is looked up among the author's own: upstream's
     * gate only confirms the profile belongs to whoever is signed in, not who wrote the post.
     */
    public function byAuthor(Profile $author, string $postId): void
    {
        $post = Publication::query()->where('kind', 'post')->where('author_profile_id', $author->getKey())->findOrFail($postId);

        DB::transaction(function () use ($author, $post): void {
            $this->delete->handle($author, $post);
            $this->record($post, PostRemoval::AUTHOR, $author->user_id);
        });
    }

    /** A site administrator taking a post down, with an optional reason the author will see. */
    public function takeDown(Authenticatable $admin, Publication $post, ?string $reason = null): void
    {
        abort_unless(Moderators::allows($admin), 403);
        $reason = filled($reason) ? trim($reason) : null;

        DB::transaction(function () use ($admin, $post, $reason): void {
            $post->delete();
            $this->record($post, PostRemoval::ADMIN, $admin->getAuthIdentifier(), $reason);
            $this->notify->handle((string) $post->author_profile_id, GentleNotifications::POST_REMOVED, ['reason' => $reason], 'in_app', GentleNotifications::POST_REMOVED.':'.$post->getKey());
        });
    }

    private function record(Publication $post, string $by, mixed $actorUserId, ?string $reason = null): void
    {
        PostRemoval::query()->create([
            'publication_id' => $post->getKey(),
            'author_profile_id' => $post->author_profile_id,
            'actor_user_id' => $actorUserId,
            'removed_by' => $by,
            'reason' => $reason,
        ]);
    }
}
