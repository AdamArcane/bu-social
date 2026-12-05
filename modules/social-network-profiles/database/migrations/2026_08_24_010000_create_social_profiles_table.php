<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        // Resume a first install if MariaDB created both tables before rejecting
        // the original overlong unique index name.
        if (Schema::hasTable('social_profiles')) {
            if (! Schema::hasTable('social_profile_blocks')
                || \Illuminate\Support\Facades\DB::table('social_profiles')->exists()
                || \Illuminate\Support\Facades\DB::table('social_profile_blocks')->exists()) {
                throw new \RuntimeException('Existing social profile data requires manual migration review.');
            }

            Schema::table('social_profile_blocks', function (Blueprint $table): void {
                $table->unique(['blocker_profile_id', 'blocked_profile_id'], 'social_profile_blocks_pair_unique');
            });

            return;
        }

        Schema::create('social_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('handle', 32)->unique();
            $table->text('bio')->nullable();
            $table->json('attributes')->nullable();
            $table->string('avatar_path', 2048)->nullable();
            $table->string('verification_status', 16)->default('unverified');
            $table->string('visibility', 16)->default('public');
            $table->string('lifecycle_state', 16)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('social_profile_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('blocker_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('blocked_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['blocker_profile_id', 'blocked_profile_id'], 'social_profile_blocks_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_profile_blocks');
        Schema::dropIfExists('social_profiles');
    }
};
