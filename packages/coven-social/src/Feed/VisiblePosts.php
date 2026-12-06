<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Coven\Social\Privacy\Closeness;
use Illuminate\Database\Eloquent\Builder;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * Posts a viewer may see, decided by each post's own level through Closeness.
 *
 * `anywhere()` is every post the viewer may open (a post's page, a profile's posts).
 * `home()` narrows that to the viewer and the people they follow, which is what Home shows.
 */
final readonly class VisiblePosts
{
    public function __construct(private Closeness $closeness) {}

    /** @return Builder<Publication> */
    public function anywhere(Profile $viewer): Builder
    {
        $viewerId = (string) $viewer->getKey();

        $posts = Publication::query()
            ->with('author')
            ->where('kind', 'post')
            ->where('state', 'published')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $posts) => $posts->where('body', '<>', '')->orWhereNotNull('photo_path'))
            ->where(fn (Builder $posts) => $posts->where('author_profile_id', $viewerId)
                ->orWhereHas('author', fn (Builder $author) => $author->where('lifecycle_state', 'active')));

        $this->closeness->constrain($posts, $viewerId, 'author_profile_id', 'audience');

        return $posts;
    }

    /** @return Builder<Publication> */
    public function home(Profile $viewer): Builder
    {
        $following = Relationship::query()
            ->select('target_profile_id')
            ->where('source_profile_id', $viewer->getKey())
            ->where('relationship_type', 'follow')
            ->where('status', 'accepted');

        return $this->anywhere($viewer)->where(fn (Builder $posts) => $posts
            ->where('author_profile_id', $viewer->getKey())
            ->orWhereIn('author_profile_id', $following));
    }

    /** @return Builder<Publication> one member's posts, as the viewer may see them */
    public function by(Profile $viewer, Profile $author): Builder
    {
        return $this->anywhere($viewer)->where('author_profile_id', $author->getKey());
    }
}
