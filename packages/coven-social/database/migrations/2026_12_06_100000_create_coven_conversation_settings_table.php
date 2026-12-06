<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each member's own view of a conversation: whether they accepted it as a request, muted it,
 * or set a request aside. Kept beside the upstream membership row rather than in it, so the
 * messaging module's tables stay exactly as published.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_conversation_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('conversation_id')->constrained('social_conversations')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('muted_at')->nullable();
            $table->timestamp('ignored_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_conversation_settings');
    }
};
