<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a member is in the welcome flow, and which version of the guidelines they agreed to.
 * `users.onboarding_completed_at` stays the one "done" flag; this table holds the detail,
 * so the host's users table gains nothing from Coven.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_member_onboarding', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->string('guidelines_version', 32)->nullable();
            $table->timestamp('guidelines_accepted_at')->nullable();
            $table->timestamp('first_week_dismissed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_member_onboarding');
    }
};
