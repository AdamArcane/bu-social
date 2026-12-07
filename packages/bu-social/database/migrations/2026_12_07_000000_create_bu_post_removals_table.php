<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who took a post down and why. Posts are soft-deleted upstream, so the row stays; this is the
 * record of what happened to it, written whether the author deleted it or an administrator did.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('BU_post_removals', function (Blueprint $table): void {
            $table->id();
            $table->uuid('publication_id')->index();
            $table->foreignUuid('author_profile_id')->nullable()->constrained('social_profiles')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('removed_by', 8);
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BU_post_removals');
    }
};
