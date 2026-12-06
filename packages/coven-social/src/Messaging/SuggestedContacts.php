<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;

/**
 * People a member follows or shares a group with, suggested first when writing a new message.
 * Not the Circle privacy level, which is its own, narrower thing.
 */
final class SuggestedContacts
{
    /**
     * Profile ids to suggest when the owner starts a new message.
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
