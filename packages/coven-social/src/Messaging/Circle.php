<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;

/**
 * A member's circle: the people whose messages go straight to their inbox. That is anyone they
 * follow or are friends with, and anyone they share a group with. Everyone else reaches them
 * as a request.
 */
final class Circle
{
    /**
     * Which of the candidates are in the owner's circle.
     *
     * @param  list<string>  $candidates
     * @return list<string>
     */
    public function among(string $owner, array $candidates): array
    {
        $candidates = array_values(array_diff(array_unique($candidates), [$owner]));

        if ($candidates === []) {
            return [];
        }

        $follows = DB::table('social_graph_relationships')
            ->where('source_profile_id', $owner)
            ->whereIn('target_profile_id', $candidates)
            ->whereIn('relationship_type', ['follow', 'friend'])
            ->where('status', 'accepted')
            ->pluck('target_profile_id');

        // A friendship is one row, so the other side's request counts too.
        $friends = DB::table('social_graph_relationships')
            ->where('target_profile_id', $owner)
            ->whereIn('source_profile_id', $candidates)
            ->where('relationship_type', 'friend')
            ->where('status', 'accepted')
            ->pluck('source_profile_id');

        $groupMates = DB::table('social_community_memberships as theirs')
            ->join('social_community_memberships as mine', 'mine.community_id', '=', 'theirs.community_id')
            ->where('mine.profile_id', $owner)
            ->where('mine.status', 'active')
            ->where('theirs.status', 'active')
            ->whereIn('theirs.profile_id', $candidates)
            ->pluck('theirs.profile_id');

        return $follows->merge($friends)->merge($groupMates)
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()->values()->all();
    }

    public function includes(string $owner, string $candidate): bool
    {
        return $this->among($owner, [$candidate]) !== [];
    }

    /**
     * Profile ids in the owner's circle, for suggesting who to message.
     *
     * @return list<string>
     */
    public function members(string $owner, int $limit = 50): array
    {
        $follows = DB::table('social_graph_relationships')
            ->where('source_profile_id', $owner)
            ->whereIn('relationship_type', ['follow', 'friend'])
            ->where('status', 'accepted')
            ->limit($limit)
            ->pluck('target_profile_id');

        $groupMates = DB::table('social_community_memberships as theirs')
            ->join('social_community_memberships as mine', 'mine.community_id', '=', 'theirs.community_id')
            ->where('mine.profile_id', $owner)
            ->where('mine.status', 'active')
            ->where('theirs.status', 'active')
            ->where('theirs.profile_id', '!=', $owner)
            ->limit($limit)
            ->pluck('theirs.profile_id');

        return $follows->merge($groupMates)
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()->take($limit)->values()->all();
    }
}
