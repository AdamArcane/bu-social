<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * One Discover More promotion. Live between `starts_at` (included) and `ends_at` (excluded), both
 * UTC and both optional, while `is_active` is on and its link is approved.
 *
 * @property int $id
 * @property string $name
 * @property string $title
 * @property string $description
 * @property string $cta_label
 * @property ?string $image_path
 * @property ?string $image_alt
 * @property ?string $destination_url
 * @property bool $is_active
 * @property ?Carbon $starts_at
 * @property ?Carbon $ends_at
 */
final class Campaign extends Model
{
    protected $table = 'BU_promotion_campaigns';

    protected $guarded = [];

    protected $attributes = ['is_active' => false];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected static function booted(): void
    {
        // The rules hold for every write, not only the ones that come through the admin form.
        self::saving(function (self $campaign): void {
            if (filled($campaign->destination_url)) {
                Destination::check($campaign->destination_url);
            } elseif ($campaign->is_active) {
                throw new InvalidDestination(__('Add an approved link before activating a campaign.'));
            }

            if ($campaign->starts_at !== null && $campaign->ends_at !== null && $campaign->ends_at <= $campaign->starts_at) {
                throw new InvalidArgumentException(__('A campaign must end after it starts.'));
            }
        });
    }

    /**
     * Campaigns whose switch is on and whose dates include this moment.
     *
     * @param  Builder<self>  $query
     */
    public function scopeLive(Builder $query, Carbon $now): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now));
    }

    public function status(): CampaignStatus
    {
        $now = now();

        return match (true) {
            $this->ends_at !== null && $this->ends_at <= $now => CampaignStatus::Ended,
            ! $this->is_active => CampaignStatus::Draft,
            $this->starts_at !== null && $this->starts_at > $now => CampaignStatus::Scheduled,
            default => CampaignStatus::Active,
        };
    }
}
