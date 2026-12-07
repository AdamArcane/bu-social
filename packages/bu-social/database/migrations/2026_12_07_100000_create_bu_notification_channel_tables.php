<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which channels a member wants each kind of notification on, and the devices they turned push on
 * for. Kept beside the upstream profile so the profiles module's tables stay as published.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('BU_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('channel', 16);
            $table->boolean('enabled');
            $table->timestamps();
            $table->unique(['profile_id', 'kind', 'channel']);
        });

        Schema::create('BU_push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            // The endpoint is a long URL, so uniqueness is on its hash.
            $table->string('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->string('public_key');
            $table->string('auth_token');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BU_push_subscriptions');
        Schema::dropIfExists('BU_notification_preferences');
    }
};
