<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A video from another site on a post or a comment: the platform and the video's id (plus the
 * hash of an unlisted Vimeo video), and where its thumbnail is kept on the private disk. No
 * address and no markup is stored; the player's address is built from these when the page renders.
 */
return new class() extends Migration
{
    public function up(): void
    {
        foreach (['social_publications', 'social_engagements'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('embed_platform', 16)->nullable();
                $table->string('embed_id', 32)->nullable();
                $table->string('embed_hash', 32)->nullable();
                $table->string('embed_thumbnail_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['social_publications', 'social_engagements'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn(['embed_platform', 'embed_id', 'embed_hash', 'embed_thumbnail_path']);
            });
        }
    }
};
