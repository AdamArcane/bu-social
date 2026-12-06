<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Small per-member choices about how Coven behaves, kept beside the upstream profile rather than
 * in it so the profiles module's tables stay exactly as published. A missing row means defaults.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_member_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->unique()->constrained('social_profiles')->cascadeOnDelete();
            $table->boolean('live_updates')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_member_preferences');
    }
};
