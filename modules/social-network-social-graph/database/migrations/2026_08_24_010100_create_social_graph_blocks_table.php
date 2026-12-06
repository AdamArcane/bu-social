<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        // MariaDB may retain the empty table when the earlier foreign-key creation failed.
        // Complete only that partial first-install state; preserve any populated table.
        if (Schema::hasTable('social_graph_blocks')) {
            if (DB::table('social_graph_blocks')->exists()) {
                throw new RuntimeException('Existing social_graph_blocks data requires manual migration review.');
            }

            Schema::table('social_graph_blocks', function (Blueprint $table): void {
                $table->foreign('source_profile_id')->references('id')->on('social_profiles')->cascadeOnDelete();
                $table->foreign('target_profile_id')->references('id')->on('social_profiles')->cascadeOnDelete();
                $table->unique(['source_profile_id', 'target_profile_id']);
            });

            return;
        }

        Schema::create('social_graph_blocks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('source_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->foreignUuid('target_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['source_profile_id', 'target_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_graph_blocks');
    }
};
