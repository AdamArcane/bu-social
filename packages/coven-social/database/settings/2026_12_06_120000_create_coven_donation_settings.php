<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class() extends SettingsMigration
{
    public function up(): void
    {
        // Empty by default, so the config (and COVEN_DONATION_URL) decides until an admin sets one.
        $this->migrator->add('coven_donations.url', null);
        $this->migrator->add('coven_donations.monthly_url', null);
        $this->migrator->add('coven_donations.monthly_cost', null);
    }
};
