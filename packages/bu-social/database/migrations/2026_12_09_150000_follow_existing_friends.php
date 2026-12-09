<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Friends follow each other. Accepting a request has always done this, but a friendship that
 * was made another way, or whose follow was later removed, left a friend out of Home. Every
 * accepted friendship gets the missing follows now; existing follows are left as they are.
 */
return new class() extends Migration
{
    public function up(): void
    {
        $table = 'social_graph_relationships';

        DB::table($table)->where('relationship_type', 'friend')->where('status', 'accepted')
            ->orderBy('id')->chunk(500, function ($friendships) use ($table): void {
                $rows = $friendships->flatMap(fn (object $friendship): array => [
                    [$friendship->source_profile_id, $friendship->target_profile_id],
                    [$friendship->target_profile_id, $friendship->source_profile_id],
                ])->map(fn (array $pair): array => [
                    'id' => (string) Str::uuid(), 'source_profile_id' => $pair[0], 'target_profile_id' => $pair[1],
                    'relationship_type' => 'follow', 'status' => 'accepted', 'visibility' => 'followers',
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                DB::table($table)->insertOrIgnore($rows->all());
            });
    }

    public function down(): void {}
};
