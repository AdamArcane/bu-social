<?php

declare(strict_types=1);

namespace Coven\Social\Live;

use Illuminate\Support\Facades\DB;

/** A member's own choice about live updates. No row means the default: on. */
final class Preferences
{
    private const TABLE = 'coven_member_preferences';

    public function liveUpdates(string $profileId): bool
    {
        $value = DB::table(self::TABLE)->where('profile_id', $profileId)->value('live_updates');

        return $value === null || (bool) $value;
    }

    public function setLiveUpdates(string $profileId, bool $enabled): void
    {
        $now = now();

        DB::table(self::TABLE)->upsert(
            [['profile_id' => $profileId, 'live_updates' => $enabled, 'created_at' => $now, 'updated_at' => $now]],
            ['profile_id'],
            ['live_updates', 'updated_at'],
        );
    }
}
