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
            $table->text('link_preview_url')->nullable();
            $table->string('link_preview_title', 200)->nullable();
            $table->string('link_preview_description', 320)->nullable();
            $table->string('link_preview_image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_publications', function (Blueprint $table): void {
            $table->dropColumn(['link_preview_url', 'link_preview_title', 'link_preview_description', 'link_preview_image_path']);
        });
    }
};
