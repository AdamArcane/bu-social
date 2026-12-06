<?php

declare(strict_types=1);

namespace Coven\Social\Privacy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Blocks in either direction, from both block tables the modules keep (profiles and social graph).
 * A block on either side outranks every privacy level: the two people see nothing of each other.
 */
final class Blocks
{
    public function between(string $a, string $b): bool
    {
        return in_array($b, $this->involving($a), true);
    }

    /**
     * Everyone the profile has blocked or been blocked by.
     *
     * @return list<string>
     */
    public function involving(string $profileId): array
    {
        $ids = [];

        foreach ($this->tables() as [$table, $source, $target]) {
            array_push(
                $ids,
                ...DB::table($table)->where($source, $profileId)->pluck($target)->map(fn (mixed $id): string => (string) $id)->all(),
                ...DB::table($table)->where($target, $profileId)->pluck($source)->map(fn (mixed $id): string => (string) $id)->all(),
            );
        }

        return array_values(array_unique($ids));
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function tables(): array
    {
        return array_values(array_filter([
            ['social_profile_blocks', 'blocker_profile_id', 'blocked_profile_id'],
            ['social_graph_blocks', 'source_profile_id', 'target_profile_id'],
        ], fn (array $table): bool => Schema::hasTable($table[0])));
    }
}
