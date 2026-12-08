<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class() extends SettingsMigration
{
    public function up(): void
    {
        // Off until a super admin turns it on. Only the parent site is approved to start with.
        $this->migrator->add('BU_promotions.enabled', false);
        $this->migrator->add('BU_promotions.hosts', ['beautifullyuncensored.com', 'www.beautifullyuncensored.com']);
    }
};
