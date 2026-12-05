<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who should see a profile's posts in their home feed: accepted followers and friends,
 * minus anyone on either side of a block.
 *
 * Reads the social-graph and profiles tables directly. Those modules expose no
 * "followers of X" action, and their actions authorize against the signed-in user,
 * which a queued fan-out does not have.
 */
final class Recipients
{
    /** @return Builder query selecting a single `profile_id` column */
    public function of(string $authorProfileId): Builder
    {
        $followers = DB::table('social_graph_relationships')
            ->select('source_profile_id as profile_id')
            ->where('target_profile_id', $authorProfileId)
            ->whereIn('relationship_type', ['follow', 'friend'])
            ->where('status', 'accepted');

        // A friendship is one row; the requester's side counts too.
        $friends = DB::table('social_graph_relationships')
            ->select('target_profile_id as profile_id')
            ->where('source_profile_id', $authorProfileId)
            ->where('relationship_type', 'friend')
            ->where('status', 'accepted');

        $query = DB::query()->fromSub($followers->union($friends), 'recipients')
            ->select('recipients.profile_id')
            ->where('recipients.profile_id', '!=', $authorProfileId);

        foreach ($this->blockTables() as [$table, $blocker, $blocked]) {
            $query->whereNotExists(fn (Builder $q) => $q->from($table)
                ->where(fn (Builder $pair) => $pair
                    ->where(fn (Builder $w) => $w->where($blocker, $authorProfileId)->whereColumn($blocked, 'recipients.profile_id'))
                    ->orWhere(fn (Builder $w) => $w->whereColumn($blocker, 'recipients.profile_id')->where($blocked, $authorProfileId))));
        }

        return $query->distinct();
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function blockTables(): array
    {
        return array_values(array_filter([
            ['social_profile_blocks', 'blocker_profile_id', 'blocked_profile_id'],
            ['social_graph_blocks', 'source_profile_id', 'target_profile_id'],
        ], fn (array $table): bool => Schema::hasTable($table[0])));
    }
}
