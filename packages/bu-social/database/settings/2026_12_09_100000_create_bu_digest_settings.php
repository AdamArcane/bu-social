<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class() extends SettingsMigration
{
    public function up(): void
    {
        // Off until an admin has approved the wording and set up Postmark.
        $this->migrator->add('BU_digest.enabled', false);
        $this->migrator->add('BU_digest.frequency', 'monthly');
        $this->migrator->add('BU_digest.show_posts', true);
        $this->migrator->add('BU_digest.show_new_members', true);
        $this->migrator->add('BU_digest.show_groups', true);
        $this->migrator->addEncrypted('BU_digest.postmark_token', null);
        $this->migrator->add('BU_digest.from_address', null);
        $this->migrator->add('BU_digest.from_name', null);
        $this->migrator->add('BU_digest.message_stream', 'broadcast');
    }
};
