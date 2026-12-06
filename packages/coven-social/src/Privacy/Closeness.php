<?php

declare(strict_types=1);

namespace Coven\Social\Privacy;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The one answer to "may this viewer see what this owner shared at this level?".
 *
 * Every feature asks here instead of reading relationships itself: the feed, a post's page,
 * profiles, search, fan-out and messaging. Closeness of a viewer to an owner, closest first:
 *
 *  - blocked: either side blocked the other. Sees nothing, whatever the level.
 *  - Circle: the owner put the viewer on their hand-picked Circle list.
 *  - Friends: an accepted friend request, in either direction.
 *  - Friends of friends: someone is a friend of both. Circle does not bridge.
 *  - Everyone: any other signed-in member.
 *
 * Friend and Circle sets are read once per request and kept until flush(), which anything that
 * changes them calls. Blocks are never kept: they are read fresh on every question, so a block
 * takes effect at once however it was made. The binding is scoped, so nothing survives into the
 * next Octane request.
 */
final class Closeness
{
    /** @var array<string, array<string, list<string>>> */
    private array $memo = [];

    public function __construct(private readonly Blocks $blocks) {}

    public function flush(): void
    {
        $this->memo = [];
    }

    public function allows(string $viewerId, string $ownerId, Level $level): bool
    {
        if ($viewerId === $ownerId) {
            return true;
        }

        $rank = $this->rank($viewerId, $ownerId);

        return $rank !== null && $level !== Level::OnlyMe && $rank <= $level->rank();
    }

    /**
     * How close the viewer is to the owner: 0 for themselves, 1 Circle, 2 Friends,
     * 3 Friends of friends, 4 anyone else. Null when a block stands between them.
     */
    public function rank(string $viewerId, string $ownerId): ?int
    {
        return $this->rankWith($viewerId, $ownerId, $this->blockedIds($ownerId));
    }

    /**
     * The level each viewer reaches with one owner, reading the owner's blocks once.
     *
     * @param  list<string>  $viewerIds
     * @return array<string, Level|null> null when blocked or the owner themselves
     */
    public function levelsOf(array $viewerIds, string $ownerId): array
    {
        $blocked = $this->blockedIds($ownerId);
        $levels = [];

        foreach (array_unique($viewerIds) as $viewerId) {
            $levels[$viewerId] = $this->levelFor($this->rankWith($viewerId, $ownerId, $blocked));
        }

        return $levels;
    }

    /** @param list<string> $ownerBlocks everyone the owner has blocked or been blocked by */
    private function rankWith(string $viewerId, string $ownerId, array $ownerBlocks): ?int
    {
        return match (true) {
            $viewerId === $ownerId => 0,
            in_array($viewerId, $ownerBlocks, true) => null,
            in_array($ownerId, $this->circleOwnerIds($viewerId), true) => Level::Circle->rank(),
            in_array($ownerId, $this->friendIds($viewerId), true) => Level::Friends->rank(),
            in_array($ownerId, $this->friendsOfFriendsIds($viewerId), true) => Level::FriendsOfFriends->rank(),
            default => Level::Everyone->rank(),
        };
    }

    /** The level a viewer reaches, for labels such as "Friend". Null when blocked or themselves. */
    public function levelOf(string $viewerId, string $ownerId): ?Level
    {
        return $this->levelFor($this->rank($viewerId, $ownerId));
    }

    private function levelFor(?int $rank): ?Level
    {
        return match ($rank) {
            1 => Level::Circle,
            2 => Level::Friends,
            3 => Level::FriendsOfFriends,
            4 => Level::Everyone,
            default => null,
        };
    }

    /**
     * Limit a query to rows the viewer may see, where each row names its owner and the level
     * it was shared at. The viewer's own rows always pass.
     */
    public function constrain(Builder $query, string $viewerId, string $ownerColumn, string $levelColumn): Builder
    {
        $circle = $this->circleOwnerIds($viewerId);
        $friends = $this->friendIds($viewerId);
        $wider = $this->friendsOfFriendsIds($viewerId);
        $blocked = $this->blockedIds($viewerId);

        return $query->where(fn (Builder $rows) => $rows
            ->where($ownerColumn, $viewerId)
            ->orWhere(fn (Builder $others) => $others
                ->whereNotIn($ownerColumn, $blocked)
                ->where(fn (Builder $levels) => $levels
                    ->where($levelColumn, Level::Everyone->value)
                    ->orWhere(fn (Builder $q) => $q->where($levelColumn, Level::FriendsOfFriends->value)
                        ->whereIn($ownerColumn, array_values(array_unique([...$circle, ...$friends, ...$wider]))))
                    ->orWhere(fn (Builder $q) => $q->whereIn($levelColumn, Level::Friends->storedAs())
                        ->whereIn($ownerColumn, array_values(array_unique([...$circle, ...$friends]))))
                    ->orWhere(fn (Builder $q) => $q->where($levelColumn, Level::Circle->value)
                        ->whereIn($ownerColumn, $circle)))));
    }

    /**
     * Everyone who may see what the owner shares at a level, for pushing it to them.
     * Null means anyone who is not blocked.
     *
     * @return list<string>|null
     */
    public function audience(string $ownerId, Level $level): ?array
    {
        if ($level === Level::Everyone) {
            return null;
        }

        $ids = match ($level) {
            Level::OnlyMe => [],
            Level::Circle => $this->circleMemberIds($ownerId),
            Level::Friends => [...$this->circleMemberIds($ownerId), ...$this->friendIds($ownerId)],
            Level::FriendsOfFriends => [...$this->circleMemberIds($ownerId), ...$this->friendIds($ownerId), ...$this->friendsOfFriendsIds($ownerId)],
        };

        return array_values(array_diff(array_unique($ids), $this->blockedIds($ownerId), [$ownerId]));
    }

    /** @return list<string> */
    public function friendIds(string $profileId): array
    {
        return $this->remember('friends', $profileId, fn (): array => $this->friendsOf([$profileId]));
    }

    /** @return list<string> friends of the profile's friends, not counting the profile itself */
    public function friendsOfFriendsIds(string $profileId): array
    {
        return $this->remember('fof', $profileId, function () use ($profileId): array {
            $friends = $this->friendIds($profileId);

            return $friends === [] ? [] : array_values(array_diff($this->friendsOf($friends), [$profileId]));
        });
    }

    /** @return list<string> people who have put this profile in their Circle */
    public function circleOwnerIds(string $profileId): array
    {
        return $this->remember('circled-by', $profileId, fn (): array => DB::table('coven_circle_members')
            ->where('member_profile_id', $profileId)->pluck('owner_profile_id')
            ->map(fn (mixed $id): string => (string) $id)->all());
    }

    /** @return list<string> the profile's own Circle */
    public function circleMemberIds(string $profileId): array
    {
        return $this->remember('circle', $profileId, fn (): array => DB::table('coven_circle_members')
            ->where('owner_profile_id', $profileId)->pluck('member_profile_id')
            ->map(fn (mixed $id): string => (string) $id)->all());
    }

    /** @return list<string> read fresh every time, never remembered */
    public function blockedIds(string $profileId): array
    {
        return $this->blocks->involving($profileId);
    }

    /**
     * Accepted friendships of any of the given profiles. A friendship is one row, written by
     * whoever asked, so both directions count.
     *
     * @param  list<string>  $profileIds
     * @return list<string>
     */
    private function friendsOf(array $profileIds): array
    {
        $rows = fn (string $from, string $to) => DB::table('social_graph_relationships')
            ->select($to.' as profile_id')
            ->whereIn($from, $profileIds)
            ->where('relationship_type', 'friend')
            ->where('status', 'accepted');

        return $rows('source_profile_id', 'target_profile_id')
            ->union($rows('target_profile_id', 'source_profile_id'))
            ->pluck('profile_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()->values()->all();
    }

    /**
     * @param  callable(): list<string>  $load
     * @return list<string>
     */
    private function remember(string $set, string $profileId, callable $load): array
    {
        return $this->memo[$set][$profileId] ??= $load();
    }
}
