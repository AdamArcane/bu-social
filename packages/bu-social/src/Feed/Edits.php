<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Support\ImageStore;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * An author changing their own post or comment. Only the current text is kept, with the time it
 * was last changed. Nothing is announced: no notification, no feed event, since an edit should
 * not pull people back. Posts and comments are looked up among the author's own, because the
 * upstream gate only confirms the profile belongs to whoever is signed in, not who wrote it.
 */
final readonly class Edits
{
    public function __construct(private ImageStore $images) {}

    /**
     * @param  string|null  $newPhoto  the stored path of a replacement photo
     * @param  bool  $removePhoto  drop the photo (ignored when a replacement is given)
     */
    public function post(Profile $author, string $postId, string $body, string $audience, ?string $photoAlt, ?string $newPhoto = null, bool $removePhoto = false): Publication
    {
        $post = Publication::query()->where('kind', 'post')->where('author_profile_id', $author->getKey())->findOrFail($postId);
        $oldPhoto = $post->photo_path;
        $replaced = $newPhoto !== null;
        $keepsPhoto = $replaced || ($oldPhoto !== null && ! $removePhoto);

        $post->forceFill([
            'body' => $body,
            'audience' => $audience,
            'photo_path' => $keepsPhoto ? ($newPhoto ?? $oldPhoto) : null,
            'photo_alt' => $keepsPhoto ? $photoAlt : null,
        ]);

        // Moving a post to other people is not editing its words, so it does not say "edited".
        if ($post->isDirty(['body', 'photo_path', 'photo_alt'])) {
            $post->forceFill(['edited_at' => now()]);
        }

        DB::transaction(fn () => $post->save());

        if ($oldPhoto !== null && $oldPhoto !== $post->photo_path) {
            $this->images->disk(private: true)->delete($oldPhoto);
        }

        return $post;
    }

    /** A comment or reply the author wrote on the given post, found among their own. */
    public function ownComment(Profile $author, string $postId, string $commentId): Engagement
    {
        $comment = Engagement::query()->where('actor_profile_id', $author->getKey())->whereIn('kind', ['comment', 'reply'])->findOrFail($commentId);
        $postOf = $comment->kind === 'comment' ? $comment->target_id : Engagement::query()->whereKey($comment->target_id)->value('target_id');
        abort_unless($postOf === $postId, 404);

        return $comment;
    }

    /** Change the words of a comment or reply the author wrote on the given post. */
    public function comment(Profile $author, string $postId, string $commentId, string $body): Engagement
    {
        $comment = $this->ownComment($author, $postId, $commentId)->forceFill(['body' => $body]);

        if ($comment->isDirty('body')) {
            $comment->forceFill(['edited_at' => now()]);
        }

        $comment->save();

        return $comment;
    }
}
