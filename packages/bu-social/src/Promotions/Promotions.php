<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use Illuminate\Database\Eloquent\Collection;

/**
 * What members may be shown. The one place that decides: the switch is on, the campaign is active
 * and inside its dates, and its link is still approved. Nothing about the member takes part.
 */
final class Promotions
{
    public static function enabled(): bool
    {
        return app(PromotionSettings::class)->enabled;
    }

    /** @return Collection<int, Campaign> */
    public static function eligible(): Collection
    {
        if (! self::enabled()) {
            return new Collection();
        }

        return Campaign::query()->live(now())->orderBy('id')->get()
            ->filter(fn (Campaign $campaign): bool => Destination::problem((string) $campaign->destination_url) === null)
            ->values();
    }

    /** The campaign, only while it is still eligible. */
    public static function find(int $id): ?Campaign
    {
        return self::eligible()->firstWhere('id', $id);
    }
}
