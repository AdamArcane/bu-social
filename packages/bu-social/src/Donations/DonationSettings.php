<?php

declare(strict_types=1);

namespace bu\Social\Donations;

use Spatie\LaravelSettings\Settings;

/**
 * What an administrator sets under Admin > Settings > Donations. Each value, when filled in,
 * wins over the matching `bu.donations` config; left empty, the config is used.
 */
class DonationSettings extends Settings
{
    public ?string $url = null;

    public ?string $monthly_url = null;

    public ?string $monthly_cost = null;

    public static function group(): string
    {
        return 'BU_donations';
    }
}
