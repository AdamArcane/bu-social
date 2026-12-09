<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use Illuminate\Support\Facades\DB;

/** A member's own choice about the digest, and the last period it was sent for. No row means on. */
final class DigestPreferences
{
    private const TABLE = 'BU_member_preferences';

    public function wants(string $profileId): bool
    {
        $value = DB::table(self::TABLE)->where('profile_id', $profileId)->value('digest');

        return $value === null || (bool) $value;
    }

    public function set(string $profileId, bool $wants): void
    {
        $now = now();

        DB::table(self::TABLE)->upsert(
            [['profile_id' => $profileId, 'digest' => $wants, 'created_at' => $now, 'updated_at' => $now]],
            ['profile_id'],
            ['digest', 'updated_at'],
        );
    }

    /** Take a period for a member. True for the one caller that got it; false if it was already sent. */
    public function claim(string $profileId, string $period): bool
    {
        $now = now();

        DB::table(self::TABLE)->insertOrIgnore(['profile_id' => $profileId, 'created_at' => $now, 'updated_at' => $now]);

        return DB::table(self::TABLE)
            ->where('profile_id', $profileId)
            ->where(fn ($row) => $row->whereNull('digest_sent_for')->orWhere('digest_sent_for', '<>', $period))
            ->update(['digest_sent_for' => $period, 'updated_at' => $now]) === 1;
    }
}
