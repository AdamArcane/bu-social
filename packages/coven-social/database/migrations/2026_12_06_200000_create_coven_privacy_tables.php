<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_circle_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('owner_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('member_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['owner_profile_id', 'member_profile_id']);
            $table->index(['member_profile_id', 'owner_profile_id']);
        });

        Schema::create('coven_privacy_settings', function (Blueprint $table): void {
            $table->foreignUuid('profile_id')->primary()->constrained('social_profiles')->cascadeOnDelete();
            $table->string('post_default', 16);
            $table->timestamps();
        });

        // Friendships are read from both ends; the module only indexes the source end.
        Schema::table('social_graph_relationships', function (Blueprint $table): void {
            $table->index(['target_profile_id', 'relationship_type', 'status'], 'coven_relationships_target_type_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('social_graph_relationships', function (Blueprint $table): void {
            $table->dropIndex('coven_relationships_target_type_status_index');
        });
        Schema::dropIfExists('coven_privacy_settings');
        Schema::dropIfExists('coven_circle_members');
    }
};
