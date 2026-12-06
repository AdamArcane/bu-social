<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;

/** "Today" as the member lives it: in their own timezone when they have set one. */
final class MemberClock
{
    public static function now(?Authenticatable $user = null): CarbonImmutable
    {
        $user ??= auth()->user();
        $zone = $user?->getAttribute('timezone');

        if (! is_string($zone) || ! in_array($zone, timezone_identifiers_list(), true)) {
            $zone = (string) config('app.timezone', 'UTC');
        }

        return CarbonImmutable::now($zone);
    }

    public static function today(?Authenticatable $user = null): CarbonImmutable
    {
        return self::now($user)->startOfDay();
    }
}
