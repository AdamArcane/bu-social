<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('starter_group_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('community_id')->constrained('social_communities')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['community_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('starter_group_replies');
    }
};
