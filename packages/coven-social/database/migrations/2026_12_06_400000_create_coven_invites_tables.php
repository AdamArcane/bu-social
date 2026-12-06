<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invite links. A member has one personal link and one per group they are in; replacing them
 * marks the old rows revoked rather than deleting them, so who joined through them stays known.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_invites', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('community_id')->nullable()->constrained('social_communities')->cascadeOnDelete();
            $table->string('code', 32)->unique();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['profile_id', 'community_id', 'revoked_at']);
        });

        Schema::create('coven_invite_joins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invite_id')->constrained('coven_invites')->cascadeOnDelete();
            $table->foreignUuid('inviter_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('community_id')->nullable()->constrained('social_communities')->nullOnDelete();
            $table->timestamps();
            $table->index(['inviter_profile_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_invite_joins');
        Schema::dropIfExists('coven_invites');
    }
};
