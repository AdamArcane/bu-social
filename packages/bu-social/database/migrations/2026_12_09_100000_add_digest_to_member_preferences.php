<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The digest email is on for everyone until they turn it off. `digest_sent_for` is the period
 * (such as 2030-01 or 2030-W02) it was last sent for, so a period is never sent twice.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('BU_member_preferences', function (Blueprint $table): void {
            $table->boolean('digest')->default(true);
            $table->string('digest_sent_for', 8)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('BU_member_preferences', function (Blueprint $table): void {
            $table->dropColumn(['digest', 'digest_sent_for']);
        });
    }
};
