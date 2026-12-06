<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Carbon\CarbonImmutable;
use Coven\Social\Encouragement\Models\Reflection;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * The weekly reflection: opt-in, private, offered on a quiet day of the week, and never
 * chased. A week skipped is simply a week skipped.
 */
final class Reflections
{
    public static function isOffered(Profile $profile): bool
    {
        $days = array_map('intval', (array) config('coven.encouragement.reflection_days', [0, 6]));

        return CheckIns::settings($profile)->weekly_reflection
            && in_array(MemberClock::now()->dayOfWeek, $days, true);
    }

    public static function weekOf(): CarbonImmutable
    {
        return MemberClock::today()->startOfWeek(CarbonImmutable::MONDAY);
    }

    public static function prompt(?CarbonImmutable $weekOf = null): string
    {
        $prompts = array_values(array_filter((array) config('coven.encouragement.reflection_prompts', []), 'is_string'));
        if ($prompts === []) {
            return __('What helped you this week, even a little?');
        }

        $week = ($weekOf ?? self::weekOf())->weekOfYear;

        return __($prompts[$week % count($prompts)]);
    }

    public static function thisWeek(Profile $profile): ?Reflection
    {
        return Reflection::query()->where('profile_id', $profile->getKey())
            ->whereDate('week_of', self::weekOf()->toDateString())->first();
    }

    public static function save(Profile $profile, string $body): Reflection
    {
        $weekOf = self::weekOf();
        $reflection = self::thisWeek($profile) ?? new Reflection(['profile_id' => $profile->getKey(), 'week_of' => $weekOf]);
        $reflection->fill(['prompt' => self::prompt($weekOf), 'body' => trim($body)])->save();

        return $reflection;
    }
}
