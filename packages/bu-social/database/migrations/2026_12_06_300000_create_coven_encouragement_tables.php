<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encouragement: how a writer would like people to respond, warm thoughts, kind words,
 * private check-ins and weekly reflections. Everything here is bu's own, keyed to
 * social profiles, so no module table changes.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('BU_reply_wishes', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 16);
            $table->string('subject_id', 64);
            $table->string('wish', 24);
            $table->timestamps();
            $table->unique(['subject_type', 'subject_id']);
        });

        Schema::create('BU_warm_thoughts', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('sender_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('recipient_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->string('subject_type', 16)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->timestamps();
            $table->index(['recipient_profile_id', 'subject_type', 'subject_id'], 'BU_warm_thoughts_recipient_subject_idx');
            $table->index(['sender_profile_id', 'subject_type', 'subject_id'], 'BU_warm_thoughts_sender_subject_idx');
        });

        Schema::create('BU_kind_words', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('sender_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('recipient_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_profile_id', 'created_at']);
        });

        Schema::create('BU_check_ins', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->date('checked_in_on');
            $table->string('feeling', 24);
            $table->text('note')->nullable();
            $table->uuid('shared_publication_id')->nullable();
            $table->timestamps();
            $table->unique(['profile_id', 'checked_in_on']);
        });

        Schema::create('BU_reflections', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->date('week_of');
            $table->string('prompt', 200);
            $table->text('body');
            $table->timestamps();
            $table->unique(['profile_id', 'week_of']);
        });

        Schema::create('BU_encouragement_settings', function (Blueprint $table): void {
            $table->foreignUuid('profile_id')->primary()->constrained('social_profiles')->cascadeOnDelete();
            $table->boolean('check_in_card')->default(true);
            $table->boolean('weekly_reflection')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BU_encouragement_settings');
        Schema::dropIfExists('BU_reflections');
        Schema::dropIfExists('BU_check_ins');
        Schema::dropIfExists('BU_kind_words');
        Schema::dropIfExists('BU_warm_thoughts');
        Schema::dropIfExists('BU_reply_wishes');
    }
};
