<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class() extends SettingsMigration
{
    public function up(): void
    {
        // Empty by default, so the config (and BU_DONATION_URL) decides until an admin sets one.
        $this->migrator->add('BU_donations.url', null);
        $this->migrator->add('BU_donations.monthly_url', null);
        $this->migrator->add('BU_donations.monthly_cost', null);
    }
};
