<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An optional uploaded icon for a group, stored on the public disk. Null keeps the built-in glyph. */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('social_communities', function (Blueprint $table): void {
            $table->string('icon_path')->nullable()->after('welcome');
        });
    }

    public function down(): void
    {
        Schema::table('social_communities', fn (Blueprint $table) => $table->dropColumn('icon_path'));
    }
};
