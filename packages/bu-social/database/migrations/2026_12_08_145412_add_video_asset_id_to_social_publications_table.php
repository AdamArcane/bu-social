<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('social_publications', function (Blueprint $table): void {
            $table->foreignUuid('video_asset_id')->nullable()->constrained('social_media_assets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('social_publications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('video_asset_id');
        });
    }
};
