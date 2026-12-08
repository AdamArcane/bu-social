<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use Spatie\LaravelSettings\Settings;

/**
 * What a super admin sets under Admin > Community > Promotions settings: whether Discover More is
 * shown at all, and the hosts a campaign link may point to. There is no other source for either.
 */
class PromotionSettings extends Settings
{
    public bool $enabled;

    /** @var list<string> Normalized host names; empty approves nothing. */
    public array $hosts;

    public static function group(): string
    {
        return 'BU_promotions';
    }
}
