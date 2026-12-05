<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Feed\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;
use Liberu\SocialNetwork\Feed\Contracts\FeedAuthorizer;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

final readonly class GetFollowingPosts
{
    public function __construct(private FeedAuthorizer $authorizer) {}

    /** @return CursorPaginator<int, Publication> */
    public function handle(Profile $viewer): CursorPaginator
    {
        return $this->query($viewer)->latest('published_at')->orderByDesc('id')
            ->cursorPaginate(20, cursorName: 'posts');
    }

    /** @return Builder<Publication> */
    public function query(Profile $viewer): Builder
    {
        $this->authorizer->view($viewer);

        $viewerId = $viewer->getKey();
        $following = Relationship::query()
            ->select('target_profile_id')
            ->where('source_profile_id', $viewerId)
            ->where('relationship_type', 'follow')
            ->where('status', 'accepted');

        return Publication::query()
            ->with('author')
            ->where('kind', 'post')
            ->where('state', 'published')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $posts) => $posts->where('body', '<>', '')->orWhereNotNull('photo_path'))
            ->where(function (Builder $posts) use ($viewer, $viewerId, $following): void {
                $posts->where('author_profile_id', $viewerId)
                    ->orWhere(function (Builder $posts) use ($viewer, $viewerId, $following): void {
                        $posts->whereIn('author_profile_id', $following)
                            ->whereIn('audience', ['public', 'followers'])
                            ->whereNotIn('author_profile_id', Block::query()->select('target_profile_id')->where('source_profile_id', $viewerId))
                            ->whereNotIn('author_profile_id', Block::query()->select('source_profile_id')->where('target_profile_id', $viewerId))
                            ->whereNotIn('author_profile_id', $viewer->blockedProfiles()->select('social_profiles.id')->getQuery())
                            ->whereNotIn('author_profile_id', $viewer->blockedByProfiles()->select('social_profiles.id')->getQuery())
                            ->whereHas('author', fn (Builder $author) => $author
                                ->where('lifecycle_state', 'active')
                                ->whereIn('visibility', ['public', 'followers']));
                    });
            });
    }
}
