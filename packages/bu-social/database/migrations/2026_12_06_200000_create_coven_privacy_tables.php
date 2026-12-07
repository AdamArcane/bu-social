<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('BU_circle_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('owner_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('member_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['owner_profile_id', 'member_profile_id']);
            $table->index(['member_profile_id', 'owner_profile_id']);
        });

        Schema::create('BU_privacy_settings', function (Blueprint $table): void {
            $table->foreignUuid('profile_id')->primary()->constrained('social_profiles')->cascadeOnDelete();
            $table->string('post_default', 16);
            $table->timestamps();
        });

        // Friendships are read from both ends; the module only indexes the source end.
        Schema::table('social_graph_relationships', function (Blueprint $table): void {
            $table->index(['target_profile_id', 'relationship_type', 'status'], 'BU_relationships_target_type_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BU_privacy_settings');
        Schema::dropIfExists('BU_circle_members');
        
        Schema::table('social_graph_relationships', function (Blueprint $table): void {
            if (DB::getSchemaBuilder()->hasTable('social_graph_relationships')) {
                try {
                    $table->dropIndex('BU_relationships_target_type_status_index');
                } catch (Exception $e) {
                    // Index may not exist or have dependencies
                }
            }
        });
    }
};
