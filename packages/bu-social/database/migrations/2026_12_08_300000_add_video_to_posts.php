<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A video a member uploaded to a post: where it is kept on the private disk, and how many seconds it plays. */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('social_publications', function (Blueprint $table): void {
            $table->string('video_path')->nullable();
            $table->unsignedSmallInteger('video_seconds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_publications', function (Blueprint $table): void {
            $table->dropColumn(['video_path', 'video_seconds']);
        });
    }
};
