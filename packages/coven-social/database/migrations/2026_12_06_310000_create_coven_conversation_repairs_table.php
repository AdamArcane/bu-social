<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_conversation_repairs', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('conversation_id')->constrained('social_conversations')->cascadeOnDelete();
            $table->foreignUuid('started_by_profile_id')->constrained('social_profiles')->cascadeOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignUuid('closed_by_profile_id')->nullable()->constrained('social_profiles')->nullOnDelete();
            $table->timestamps();
            $table->index(['conversation_id', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_conversation_repairs');
    }
};
