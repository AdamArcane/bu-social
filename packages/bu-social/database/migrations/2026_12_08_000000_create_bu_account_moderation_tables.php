<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Account-level moderation: who was paused or closed and why, the appeals they sent, and a log of
 * every action. None of these reference users or profiles by foreign key: a record outlives the
 * account it is about, because a ban's email hash must keep holding after the member has gone.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('BU_account_restrictions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->uuid('profile_id')->index();
            $table->string('kind', 12);
            $table->text('reason_private');
            $table->text('reason_member');
            // A suspension's end. Empty for a ban, and for a suspension that predates these records.
            $table->timestamp('ends_at')->nullable();
            // One-way hash of the banned member's email, so signing up again with it can be refused.
            $table->string('email_hash', 64)->nullable()->index();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('ended_how', 8)->nullable();
            $table->unsignedBigInteger('ended_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['ended_at', 'ends_at']);
        });

        Schema::create('BU_appeals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restriction_id')->constrained('BU_account_restrictions')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('message');
            $table->string('state', 8)->default('open')->index();
            $table->text('reply')->nullable();
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('BU_account_actions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('restriction_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->index();
            // Empty when the system acted, as when a suspension runs out.
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('action', 16);
            $table->text('reason_private')->nullable();
            $table->text('reason_member')->nullable();
            $table->timestamps();
        });

        $this->recordEarlierSuspensions();
    }

    public function down(): void
    {
        Schema::dropIfExists('BU_account_actions');
        Schema::dropIfExists('BU_appeals');
        Schema::dropIfExists('BU_account_restrictions');
    }

    /** Reports used to flip a flag with no reason and no end. Give each of those members a record, so they can appeal. */
    private function recordEarlierSuspensions(): void
    {
        $now = now();

        DB::table('social_profiles')->where('lifecycle_state', 'suspended')->orderBy('id')->each(function (object $profile) use ($now): void {
            DB::table('BU_account_restrictions')->insert([
                'user_id' => $profile->user_id,
                'profile_id' => $profile->id,
                'kind' => 'suspension',
                'reason_private' => 'Suspended from the reports queue before account records were kept.',
                'reason_member' => 'A moderator paused this account while our team looked into a report.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }
};
