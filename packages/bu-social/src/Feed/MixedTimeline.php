<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use App\Models\GroupDiscussion;
use App\Support\StarterGroupAccess;
use bu\Social\Embeds\Embed;
use bu\Social\Embeds\LinkPreviews;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Encouragement\WarmThoughts;
use bu\Social\Privacy\Directory;
use bu\Social\Safety\Mutes;
use bu\Social\Support\Avatar;
use bu\Social\Support\Markup;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * The home feed: posts from you and the people you follow, and discussions from your
 * groups, in one stream, newest first. Never ranked.
 *
 * Posts are read through VisiblePosts, so each post's privacy level decides who sees it;
 * discussions through StarterGroupAccess. Anyone or any group the viewer muted is left out.
 * Paging re-reads the newest $limit of each source and merges them, so new items push older
 * ones down instead of being skipped or repeated.
 */
final readonly class MixedTimeline
{
    public const SHOW = ['all', 'people', 'groups'];

    public function __construct(
        private VisiblePosts $posts,
        private InteractWithFollowingPost $interact,
        private Directory $directory,
        private ReplyWishes $wishes,
        private WarmThoughts $warmThoughts,
        private Mutes $mutes,
        private Markup $markup,
    ) {}

    /**
     * Items from before $before only, when given: the page keeps showing what it loaded, and
     * anything newer waits behind the "new posts" pill instead of pushing the reader's place down.
     *
     * @return array{items: Collection<int, PostView|DiscussionView>, hasMore: bool}
     */
    public function forViewer(Profile $viewer, int $limit, string $show = 'all', ?CarbonInterface $before = null): array
    {
        $posts = $show === 'groups' ? collect() : $this->postViews($viewer, $this->postQuery($viewer, before: $before)
            ->latest('published_at')->orderByDesc('id')->limit($limit + 1)->get());
        $discussions = $show === 'people' ? collect() : $this->discussionViews($viewer, $limit + 1, $before);

        $merged = $posts->concat($discussions)
            ->sortByDesc(fn (PostView|DiscussionView $item): string => $this->sortKey($item))
            ->values();

        return ['items' => $merged->take($limit), 'hasMore' => $merged->count() > $limit];
    }

    /**
     * One member's posts, newest first, as the viewer may see them.
     *
     * @return array{items: Collection<int, PostView>, hasMore: bool}
     */
    public function byAuthor(Profile $viewer, Profile $author, int $limit): array
    {
        $posts = $this->postViews($viewer, $this->posts->by($viewer, $author)
            ->latest('published_at')->orderByDesc('id')->limit($limit + 1)->get());

        return ['items' => $posts->take($limit)->values(), 'hasMore' => $posts->count() > $limit];
    }

    /**
     * How many items arrived at or after $since that the viewer did not write themselves, up to $cap.
     * Read through the same rules as the feed, so blocked or hidden people never count.
     */
    public function countNewSince(Profile $viewer, CarbonInterface $since, string $show = 'all', int $cap = 20): int
    {
        $posts = $show === 'groups' ? 0 : $this->postQuery($viewer, since: $since)
            ->where('author_profile_id', '!=', $viewer->getKey())
            ->limit($cap)->pluck('id')->count();
        $discussions = $show === 'people' ? 0 : $this->discussionQuery($viewer, since: $since)
            ->where('profile_id', '!=', $viewer->getKey())
            ->limit($cap)->pluck('id')->count();

        return min($cap, $posts + $discussions);
    }

    public function post(Profile $viewer, string $postId): ?PostView
    {
        if (! Str::isUuid($postId)) {
            return null;
        }

        $post = $this->posts->anywhere($viewer)->find($postId);

        return $post === null ? null : $this->postViews($viewer, $post->newCollection([$post]))->first();
    }

    /**
     * @param  Collection<int, Publication>  $publications
     * @return Collection<int, PostView>
     */
    private function postViews(Profile $viewer, Collection $publications): Collection
    {
        if ($publications->isEmpty()) {
            return collect();
        }

        $publications->loadMissing('author.user');
        $ids = $publications->modelKeys();
        $canInteract = Gate::allows('social-network.engagement.create', [$viewer]);
        $engagements = $this->interact->visibleEngagements($viewer)->where('target_type', 'publication')->whereIn('target_id', $ids);

        $reactionKeys = array_keys(config('bu.reactions'));
        $reactions = $canInteract ? (clone $engagements)->where('kind', 'reaction')->whereIn('reaction_type', $reactionKeys)
            ->selectRaw('target_id, reaction_type, count(*) as total')->groupBy('target_id', 'reaction_type')->get()
            ->groupBy('target_id')->map(fn (Collection $rows): Collection => $rows->pluck('total', 'reaction_type')) : collect();
        $mine = $canInteract ? (clone $engagements)->where('kind', 'reaction')->where('actor_profile_id', $viewer->getKey())
            ->pluck('reaction_type', 'target_id') : collect();
        $comments = (clone $engagements)->where('kind', 'comment')
            ->selectRaw('target_id, count(*) as total')->groupBy('target_id')->pluck('total', 'target_id');
        $viewable = $this->viewable($viewer, $publications->pluck('author_profile_id'));
        $wishes = $this->wishes->for(ReplyWishes::POST, $ids);
        $warmSent = $this->warmThoughts->sentBy($viewer, ReplyWishes::POST, $ids);
        $warmFrom = $this->warmThoughts->namesFor($viewer, ReplyWishes::POST,
            $publications->where('author_profile_id', $viewer->getKey())->modelKeys());

        return $publications->map(function (Publication $post) use ($viewer, $reactionKeys, $reactions, $mine, $comments, $viewable, $wishes, $warmSent, $warmFrom): PostView {
            /** @var Profile $author */
            $author = $post->getRelation('author');
            $user = $author->getRelation('user');
            $id = (string) $post->getKey();

            return new PostView(
                id: $id,
                authorName: (string) ($user?->getAttribute('name') ?: $author->handle),
                authorHandle: (string) $author->handle,
                authorAvatarUrl: Avatar::url($author, $user),
                title: $post->title,
                body: (string) $post->body,
                audience: (string) $post->audience,
                publishedAt: $post->published_at ?? $post->created_at,
                isOwn: $author->is($viewer),
                photoUrl: $post->photo_path ? route('bu.post.photo', ['post' => $id]) : null,
                photoAlt: $post->photo_alt,
                reactions: array_filter(array_map(fn (string $key): int => (int) ($reactions[$id][$key] ?? 0), array_combine($reactionKeys, $reactionKeys))),
                myReaction: $mine[$id] ?? null,
                commentCount: (int) ($comments[$id] ?? 0),
                authorViewable: isset($viewable[$author->getKey()]),
                wish: $post->audience === 'private' ? null : ($wishes[$id] ?? null),
                warmSent: isset($warmSent[$id]),
                warmFrom: $warmFrom[$id] ?? [],
                editedAt: $post->edited_at ? Carbon::parse($post->edited_at) : null,
                videoUrl: $post->video_asset_id ? route('bu.post.video', ['post' => $id]) : null,
                linkPreview: LinkPreviews::card($post),
                linkPreviewImageUrl: $post->link_preview_image_path ? route('bu.post.link-preview-image', ['post' => $id]) : null,
                embed: Embed::fromModel($post),
                embedThumbnailUrl: $post->embed_thumbnail_path ? route('bu.post.video-thumbnail', ['post' => $id]) : null,
            );
        })->values();
    }

    /** @return Builder<Publication> */
    private function postQuery(Profile $viewer, ?CarbonInterface $before = null, ?CarbonInterface $since = null): Builder
    {
        $muted = $this->mutes->profileIds($viewer);

        return $this->posts->home($viewer)
            ->when($muted !== [], fn (Builder $query) => $query->whereNotIn($query->qualifyColumn('author_profile_id'), $muted))
            ->when($before, fn (Builder $query) => $query->where($query->qualifyColumn('published_at'), '<', $before))
            ->when($since, fn (Builder $query) => $query->where($query->qualifyColumn('published_at'), '>=', $since));
    }

    /** @return Builder<GroupDiscussion> */
    private function discussionQuery(Profile $viewer, ?CarbonInterface $before = null, ?CarbonInterface $since = null): Builder
    {
        $joined = StarterGroupAccess::memberships($viewer)->where('status', 'active')->select('community_id');
        $groups = StarterGroupAccess::groups()->whereIn('id', $joined)->whereNotIn('id', $this->mutes->groupIds($viewer))->select('id');
        $mutedPeople = $this->mutes->profileIds($viewer);

        return StarterGroupAccess::visibleAuthors(GroupDiscussion::query()->whereIn('community_id', $groups), $viewer)
            ->when($mutedPeople !== [], fn (Builder $query) => $query->whereNotIn($query->qualifyColumn('profile_id'), $mutedPeople))
            ->when($before, fn (Builder $query) => $query->where($query->qualifyColumn('created_at'), '<', $before))
            ->when($since, fn (Builder $query) => $query->where($query->qualifyColumn('created_at'), '>=', $since));
    }

    /** @return Collection<int, DiscussionView> */
    private function discussionViews(Profile $viewer, int $limit, ?CarbonInterface $before = null): Collection
    {
        $discussions = $this->discussionQuery($viewer, before: $before)
            ->with(['community', 'profile.user'])->withCount('replies')
            ->latest('created_at')->latest('id')->limit($limit)->get();
        $viewable = $this->viewable($viewer, $discussions->pluck('profile_id'));
        $wishes = $this->wishes->for(ReplyWishes::DISCUSSION, $discussions->modelKeys());

        return $discussions->map(fn (GroupDiscussion $item): DiscussionView => new DiscussionView(
            id: (int) $item->getKey(),
            groupSlug: (string) $item->community->slug,
            groupName: (string) $item->community->name,
            title: (string) $item->title,
            excerpt: Str::limit($this->markup->plain((string) $item->body), 220),
            author: $item->profile,
            authorViewable: isset($viewable[$item->profile_id]),
            isOwn: $item->profile_id === $viewer->getKey(),
            replyCount: (int) $item->replies_count,
            createdAt: $item->created_at,
            wish: $wishes[(string) $item->getKey()] ?? null,
            groupIcon: $item->community->getAttribute('icon_path'),
        ));
    }

    /** @return Collection<string, string> */
    private function viewable(Profile $viewer, Collection $profileIds): Collection
    {
        return $this->directory->findable($viewer)->whereKey($profileIds->unique()->all())->pluck('id', 'id');
    }

    /** Newest first; ties broken by kind and id so the order never shuffles between loads. */
    private function sortKey(PostView|DiscussionView $item): string
    {
        $time = $item instanceof PostView ? $item->publishedAt : $item->createdAt;

        return $this->stamp($time).'|'.($item instanceof PostView ? 'p|'.$item->id : 'd|'.str_pad((string) $item->id, 20, '0', STR_PAD_LEFT));
    }

    private function stamp(CarbonInterface $time): string
    {
        return $time->copy()->utc()->format('YmdHis.u');
    }
}
