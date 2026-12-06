<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;

/**
 * Each member's choice, per tier of closeness, of how a first message from someone arrives:
 * straight to the inbox, as a request, or not at all.
 */
final class MessagePreferences
{
    public const DIRECT = 'direct';

    public const REQUEST = 'request';

    public const OFF = 'off';

    public const CHOICES = [self::DIRECT, self::REQUEST, self::OFF];

    /** @var array<string, string> */
    public const DEFAULTS = [
        Closeness::FRIENDS => self::DIRECT,
        Closeness::CIRCLE => self::DIRECT,
        Closeness::FRIENDS_OF_FRIENDS => self::REQUEST,
        Closeness::OTHERS => self::REQUEST,
    ];

    /** @return array<string, string> choice per tier */
    public function for(string $profileId): array
    {
        $row = DB::table('coven_message_preferences')->where('profile_id', $profileId)->first();
        $choices = self::DEFAULTS;

        foreach (Closeness::TIERS as $tier) {
            $value = $row?->{$tier} ?? null;

            if (in_array($value, self::CHOICES, true)) {
                $choices[$tier] = $value;
            }
        }

        return $choices;
    }

    public function set(string $profileId, string $tier, string $choice): void
    {
        abort_unless(in_array($tier, Closeness::TIERS, true) && in_array($choice, self::CHOICES, true), 422);

        if (DB::table('coven_message_preferences')->where('profile_id', $profileId)->exists()) {
            DB::table('coven_message_preferences')->where('profile_id', $profileId)->update([$tier => $choice, 'updated_at' => now()]);

            return;
        }

        DB::table('coven_message_preferences')->insert([...self::DEFAULTS, 'profile_id' => $profileId, $tier => $choice, 'created_at' => now(), 'updated_at' => now()]);
    }
}
