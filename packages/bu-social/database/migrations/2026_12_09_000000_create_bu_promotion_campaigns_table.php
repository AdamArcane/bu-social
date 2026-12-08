<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discover More campaigns. Times are UTC: a campaign is live from `starts_at` (included) until
 * `ends_at` (excluded), and an empty end means it has none. The destination is empty only on a
 * campaign that is not active yet; the model refuses to activate one without an approved link.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('BU_promotion_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('title', 60);
            $table->string('description', 160);
            $table->string('cta_label', 28);
            $table->string('image_path', 255)->nullable();
            $table->string('image_alt', 200)->nullable();
            $table->string('destination_url', 500)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BU_promotion_campaigns');
    }
};
