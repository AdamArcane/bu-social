<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who can find a member in search (null means everyone, as before), and whether a public group
 * is listed in search (on, as before).
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('BU_privacy_settings', function (Blueprint $table): void {
            $table->string('search_level', 16)->nullable()->after('post_default');
        });

        Schema::table('social_communities', function (Blueprint $table): void {
            $table->boolean('listed_in_search')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('social_communities', fn (Blueprint $table) => $table->dropColumn('listed_in_search'));
        Schema::table('BU_privacy_settings', fn (Blueprint $table) => $table->dropColumn('search_level'));
    }
};
