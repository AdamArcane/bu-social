<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The coven to bu rename edited earlier migrations in place, so databases that had already run them
 * kept the old coven_ table names and settings group while the code now reads BU_. This moves them
 * across; fresh installs already create the BU_ names and are left alone.
 */
return new class() extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'check_ins',
        'circle_members',
        'conversation_repairs',
        'conversation_settings',
        'encouragement_settings',
        'invite_joins',
        'invites',
        'kind_words',
        'member_onboarding',
        'member_preferences',
        'message_preferences',
        'mutes',
        'privacy_settings',
        'reflections',
        'reply_wishes',
        'report_actions',
        'reports',
        'warm_thoughts',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $suffix) {
            if (Schema::hasTable('coven_'.$suffix) && ! Schema::hasTable('BU_'.$suffix)) {
                Schema::rename('coven_'.$suffix, 'BU_'.$suffix);
            }
        }

        if (Schema::hasTable('settings')
            && ! DB::table('settings')->where('group', 'BU_donations')->exists()) {
            DB::table('settings')->where('group', 'coven_donations')->update(['group' => 'BU_donations']);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $suffix) {
            if (Schema::hasTable('BU_'.$suffix) && ! Schema::hasTable('coven_'.$suffix)) {
                Schema::rename('BU_'.$suffix, 'coven_'.$suffix);
            }
        }

        if (Schema::hasTable('settings')
            && ! DB::table('settings')->where('group', 'coven_donations')->exists()) {
            DB::table('settings')->where('group', 'BU_donations')->update(['group' => 'coven_donations']);
        }
    }
};
