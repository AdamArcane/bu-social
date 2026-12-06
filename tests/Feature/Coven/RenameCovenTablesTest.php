<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function renameCovenTablesMigration(): object
{
    return require base_path('packages/bu-social/database/migrations/2026_12_06_700000_rename_coven_tables_to_bu.php');
}

it('moves coven_ tables and the donations settings group to the BU_ names', function () {
    Schema::rename('BU_mutes', 'coven_mutes');
    Schema::rename('BU_reports', 'coven_reports');
    DB::table('settings')->where('group', 'BU_donations')->update(['group' => 'coven_donations']);

    renameCovenTablesMigration()->up();

    expect(Schema::hasTable('BU_mutes'))->toBeTrue()
        ->and(Schema::hasTable('coven_mutes'))->toBeFalse()
        ->and(Schema::hasTable('BU_reports'))->toBeTrue()
        ->and(DB::table('settings')->where('group', 'BU_donations')->exists())->toBeTrue()
        ->and(DB::table('settings')->where('group', 'coven_donations')->exists())->toBeFalse();
});

it('leaves a database that already has the BU_ names untouched', function () {
    renameCovenTablesMigration()->up();

    expect(Schema::hasTable('BU_mutes'))->toBeTrue()
        ->and(Schema::hasTable('coven_mutes'))->toBeFalse();
});
