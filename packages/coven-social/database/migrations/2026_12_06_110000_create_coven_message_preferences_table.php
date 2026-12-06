<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How each member lets first messages reach them, per tier of closeness: direct, request or off.
 * No row means the defaults in Coven\Social\Messaging\MessagePreferences.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('coven_message_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('profile_id')->unique()->constrained('social_profiles')->cascadeOnDelete();
            $table->string('friends', 16)->default('direct');
            $table->string('circle', 16)->default('direct');
            $table->string('friends_of_friends', 16)->default('request');
            $table->string('others', 16)->default('request');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coven_message_preferences');
    }
};
