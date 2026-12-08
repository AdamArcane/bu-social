<?php

namespace Database\Seeders;

use bu\Social\Promotions\Campaign;
use Illuminate\Database\Seeder;

/**
 * The three launch campaigns, inactive and with no link or artwork, so nothing is shown until a
 * super admin fills them in under Admin > Community > Promotions and activates them. The copy is
 * placeholder text, marked as such. Not part of DatabaseSeeder; run it once when ready:
 *
 *     php artisan db:seed --class=PromotionCampaignsSeeder
 *
 * Safe to run again: a campaign that already exists, edited or not, is left alone.
 */
final class PromotionCampaignsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Beautifully Uncensored Podcast', 'Bryn Journal', 'EventWillow'] as $name) {
            Campaign::query()->firstOrCreate(['name' => $name], [
                'title' => $name,
                'description' => 'Placeholder copy: replace before activating.',
                'cta_label' => 'Placeholder button',
            ]);
        }
    }
}
