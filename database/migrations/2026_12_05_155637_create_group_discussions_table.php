<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('group_discussions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('community_id')->constrained('social_communities')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('body');
            $table->timestamps();
            $table->index(['community_id', 'id']);
        });

        Schema::table('starter_group_replies', function (Blueprint $table): void {
            $table->foreignId('group_discussion_id')->nullable()->constrained()->cascadeOnDelete();
            $table->index(['community_id', 'group_discussion_id', 'id'], 'group_replies_thread_index');
        });
    }

    public function down(): void
    {
        Schema::table('starter_group_replies', function (Blueprint $table): void {
            $table->dropIndex('group_replies_thread_index');
            $table->dropConstrainedForeignId('group_discussion_id');
        });

        Schema::dropIfExists('group_discussions');
    }
};
