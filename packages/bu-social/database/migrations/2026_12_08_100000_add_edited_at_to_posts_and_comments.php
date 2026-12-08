<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a post or comment was last changed by its author. Only the current text is kept, with no
 * history, so this is the whole record of an edit.
 */
return new class() extends Migration
{
    public function up(): void
    {
        foreach (['social_publications', 'social_engagements'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->timestamp('edited_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['social_publications', 'social_engagements'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('edited_at');
            });
        }
    }
};
