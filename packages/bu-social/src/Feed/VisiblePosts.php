<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Level;
use Illuminate\Database\Eloquent\Builder;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * Posts a viewer may see, decided by each post's own level through Closeness.
 *
 * `anywhere()` is every post the viewer may open (a post's page, a profile's posts).
 * `home()` narrows that to what Home shows: the viewer's own posts, posts by people they follow
 * or are friends with, and Circle posts by anyone who put the viewer in their Circle. A Circle
 * needs no follow, so without that last part a Circle post would reach nobody's Home.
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

        $viewerId = (string) $viewer->getKey();
        $circledBy = $this->closeness->circleOwnerIds($viewerId);
        $friends = $this->closeness->friendIds($viewerId);

        return $this->anywhere($viewer)->where(fn (Builder $posts) => $posts
            ->where('author_profile_id', $viewer->getKey())
            ->orWhereIn('author_profile_id', $following)
            ->orWhereIn('author_profile_id', $friends)
            ->orWhere(fn (Builder $circle) => $circle
                ->where('audience', Level::Circle->value)
                ->whereIn('author_profile_id', $circledBy)));
    }

    /** @return Builder<Publication> one member's posts, as the viewer may see them */
    public function by(Profile $viewer, Profile $author): Builder
    {
        return $this->anywhere($viewer)->where('author_profile_id', $author->getKey());
    }
}
