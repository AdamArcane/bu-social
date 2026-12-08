<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

/** Where a campaign is in its life, worked out from its switch and its dates. Never stored. */
enum CampaignStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Scheduled => __('Scheduled'),
            self::Active => __('Active'),
            self::Ended => __('Ended'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Scheduled => 'info',
            self::Active => 'success',
            self::Ended => 'warning',
        };
    }
}
