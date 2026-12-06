<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How close someone is to a member, from that member's side. Checked from the closest tier out:
 *
 * - friends: you follow each other, or you accepted a friend request between you
 * - circle: you follow them, or you are both in one of the same groups
 * - friends of friends: a friend of one of your friends
 * - others: everyone else
 *
 * These are the app-wide privacy levels. Messaging reads them only through this class, so it can
 * defer to a shared privacy policy once one exists.
 */
final class Closeness
{
    public const FRIENDS = 'friends';

    public const CIRCLE = 'circle';

    public const FRIENDS_OF_FRIENDS = 'friends_of_friends';

    public const OTHERS = 'others';

    public const TIERS = [self::FRIENDS, self::CIRCLE, self::FRIENDS_OF_FRIENDS, self::OTHERS];

    public function of(string $owner, string $candidate): string
    {
        return $this->among($owner, [$candidate])[$candidate] ?? self::OTHERS;
    }

    /**
     * @param  list<string>  $candidates
     * @return array<string, string> tier per candidate id
     */
    public function among(string $owner, array $candidates): array
    {
        $candidates = array_values(array_diff(array_unique($candidates), [$owner]));

        if ($candidates === []) {
            return [];
        }

        $friends = $this->friendsOf([$owner], $candidates)->get($owner, collect())->all();
        $rest = array_values(array_diff($candidates, $friends));
        $circle = $this->circleOf($owner, $rest);
        $rest = array_values(array_diff($rest, $circle));

        $ownFriends = $this->friendsOf([$owner])->get($owner, collect())->all();
        $friendsOfFriends = $ownFriends === [] || $rest === []
            ? []
            : $this->friendsOf($ownFriends, $rest)->flatten()->unique()->values()->all();

        $tiers = [];

        foreach ($candidates as $candidate) {
            $tiers[$candidate] = match (true) {
                in_array($candidate, $friends, true) => self::FRIENDS,
                in_array($candidate, $circle, true) => self::CIRCLE,
                in_array($candidate, $friendsOfFriends, true) => self::FRIENDS_OF_FRIENDS,
                default => self::OTHERS,
            };
        }

        return $tiers;
    }

    /**
     * Friends of each of the given people: mutual follows and accepted friendships, in either direction.
     *
     * @param  list<string>  $people
     * @param  list<string>|null  $only  limit the friends found to these ids
     * @return Collection<string, Collection<int, string>>
     */
    private function friendsOf(array $people, ?array $only = null): Collection
    {
        $mutual = DB::table('social_graph_relationships as out')
            ->join('social_graph_relationships as back', function ($join): void {
                $join->on('back.source_profile_id', '=', 'out.target_profile_id')
                    ->on('back.target_profile_id', '=', 'out.source_profile_id');
            })
            ->whereIn('out.source_profile_id', $people)
            ->when($only !== null, fn ($query) => $query->whereIn('out.target_profile_id', $only))
            ->where('out.relationship_type', 'follow')->where('out.status', 'accepted')
            ->where('back.relationship_type', 'follow')->where('back.status', 'accepted')
            ->get(['out.source_profile_id as person', 'out.target_profile_id as friend']);

        $asked = DB::table('social_graph_relationships')
            ->whereIn('source_profile_id', $people)
            ->when($only !== null, fn ($query) => $query->whereIn('target_profile_id', $only))
            ->where('relationship_type', 'friend')->where('status', 'accepted')
            ->get(['source_profile_id as person', 'target_profile_id as friend']);

        $accepted = DB::table('social_graph_relationships')
            ->whereIn('target_profile_id', $people)
            ->when($only !== null, fn ($query) => $query->whereIn('source_profile_id', $only))
            ->where('relationship_type', 'friend')->where('status', 'accepted')
            ->get(['target_profile_id as person', 'source_profile_id as friend']);

        return $mutual->concat($asked)->concat($accepted)
            ->groupBy(fn (object $row): string => (string) $row->person)
            ->map(fn (Collection $rows): Collection => $rows->map(fn (object $row): string => (string) $row->friend)->unique()->values());
    }

    /**
     * @param  list<string>  $candidates
     * @return list<string>
     */
    private function circleOf(string $owner, array $candidates): array
    {
        if ($candidates === []) {
            return [];
        }

        $follows = DB::table('social_graph_relationships')
            ->where('source_profile_id', $owner)
            ->whereIn('target_profile_id', $candidates)
            ->where('relationship_type', 'follow')
            ->where('status', 'accepted')
            ->pluck('target_profile_id');

        $groupMates = DB::table('social_community_memberships as theirs')
            ->join('social_community_memberships as mine', 'mine.community_id', '=', 'theirs.community_id')
            ->where('mine.profile_id', $owner)
            ->where('mine.status', 'active')
            ->where('theirs.status', 'active')
            ->whereIn('theirs.profile_id', $candidates)
            ->pluck('theirs.profile_id');

        return $follows->merge($groupMates)->map(fn (mixed $id): string => (string) $id)->unique()->values()->all();
    }
}
