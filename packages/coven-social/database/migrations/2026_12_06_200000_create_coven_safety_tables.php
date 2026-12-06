<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mutes and reports. Upstream has no mute at all, and its report table keys targets by UUID,
 * which cannot hold group discussions and replies (integer ids), so Coven keeps its own.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_mutes', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->string('mutable_type', 16);
            $table->string('mutable_id', 64);
            $table->timestamps();
            $table->unique(['profile_id', 'mutable_type', 'mutable_id']);
        });

        Schema::create('coven_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('reporter_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->string('target_type', 16);
            $table->string('target_id', 64);
            $table->foreignUuid('target_author_profile_id')->nullable()->constrained('social_profiles')->nullOnDelete();
            $table->string('reason', 32);
            $table->text('details')->nullable();
            $table->json('snapshot')->nullable();
            $table->string('priority', 8)->default('normal');
            $table->string('state', 16)->default('open');
            $table->timestamps();
            $table->index(['state', 'priority', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });

        Schema::create('coven_report_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('report_id')->constrained('coven_reports')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 16);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_report_actions');
        Schema::dropIfExists('coven_reports');
        Schema::dropIfExists('coven_mutes');
    }
};
