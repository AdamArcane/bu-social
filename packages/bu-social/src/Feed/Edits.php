<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Embeds\Embed;
use bu\Social\Embeds\EmbedThumbnails;
use bu\Social\Support\ImageStore;
use bu\Social\Video\StoredVideo;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Throwable;

/**
 * An author changing their own post or comment. Only the current text is kept, with the time it
 * was last changed. Nothing is announced: no notification, no feed event, since an edit should
 * not pull people back. Posts and comments are looked up among the author's own, because the
 * upstream gate only confirms the profile belongs to whoever is signed in, not who wrote it.
 */
final readonly class Edits
{
    public function __construct(private ImageStore $images, private EmbedThumbnails $thumbnails) {}

    /**
     * @param  string|null  $newPhoto  the stored path of a replacement photo
     * @param  bool  $removePhoto  drop the photo (ignored when a replacement is given)
     * @param  Embed|null  $embed  the video link the post has afterwards: null for none, the current one to keep it
     * @param  StoredVideo|null  $newVideo  an uploaded video the post did not have
     * @param  bool  $removeVideo  drop the uploaded video the post has
     */
    public function post(Profile $author, string $postId, string $body, string $audience, ?string $photoAlt, ?string $newPhoto = null, bool $removePhoto = false, ?Embed $embed = null, ?StoredVideo $newVideo = null, bool $removeVideo = false): Publication
    {
        $post = Publication::query()->where('kind', 'post')->where('author_profile_id', $author->getKey())->findOrFail($postId);
        $oldPhoto = $post->photo_path;
        $replaced = $newPhoto !== null;
        $keepsPhoto = $replaced || ($oldPhoto !== null && ! $removePhoto);
        $oldThumbnail = $post->embed_thumbnail_path;
        $oldVideo = $post->video_path;
        $video = $newVideo ?? ($removeVideo || $oldVideo === null ? null : new StoredVideo($oldVideo, (int) $post->video_seconds));

        $post->forceFill([
            'body' => $body,
            'audience' => $audience,
            'photo_path' => $keepsPhoto ? ($newPhoto ?? $oldPhoto) : null,
            'photo_alt' => $keepsPhoto ? $photoAlt : null,
            'video_path' => $video?->path,
            'video_seconds' => $video?->seconds,
            ...$this->thumbnails->columnsFor($post, $embed),
        ]);

        // Moving a post to other people is not editing its words, so it does not say "edited".
        if ($post->isDirty(['body', 'photo_path', 'photo_alt', 'video_path', 'embed_platform', 'embed_id', 'embed_hash'])) {
            $post->forceFill(['edited_at' => now()]);
        }

        $this->save($post, $oldThumbnail);

        if ($oldPhoto !== null && $oldPhoto !== $post->photo_path) {
            $this->images->disk(private: true)->delete($oldPhoto);
        }

        if ($oldVideo !== null && $oldVideo !== $post->video_path) {
            $this->images->disk(private: true)->delete($oldVideo);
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

    /**
     * Change the words, and the video, of a comment or reply the author wrote on the given post.
     *
     * @param  Embed|null  $embed  the video it has afterwards: null for none, the current one to keep it
     */
    public function comment(Profile $author, string $postId, string $commentId, string $body, ?Embed $embed = null): Engagement
    {
        $comment = $this->ownComment($author, $postId, $commentId);
        $oldThumbnail = $comment->embed_thumbnail_path;
        $comment->forceFill(['body' => $body, ...$this->thumbnails->columnsFor($comment, $embed)]);

        if ($comment->isDirty(['body', 'embed_platform', 'embed_id', 'embed_hash'])) {
            $comment->forceFill(['edited_at' => now()]);
        }

        $this->save($comment, $oldThumbnail);

        return $comment;
    }

    /**
     * Saves, then removes the thumbnail the change replaced. A save that fails removes the one
     * that was fetched for it instead, so no file is left that nothing points at.
     */
    private function save(Publication|Engagement $model, ?string $oldThumbnail): void
    {
        $newThumbnail = $model->embed_thumbnail_path;

        try {
            DB::transaction(fn () => $model->save());
        } catch (Throwable $exception) {
            $this->thumbnails->forget($newThumbnail === $oldThumbnail ? null : $newThumbnail);

            throw $exception;
        }

        $this->thumbnails->forget($newThumbnail === $oldThumbnail ? null : $oldThumbnail);
    }
}
