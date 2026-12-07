<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An optional wide cover photo for a group, kept on the private disk, with the description screen readers hear. */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('social_communities', function (Blueprint $table): void {
            $table->string('cover_path')->nullable()->after('icon_path');
            $table->string('cover_alt', 500)->nullable()->after('cover_path');
        });
    }

    public function down(): void
    {
        Schema::table('social_communities', fn (Blueprint $table) => $table->dropColumn(['cover_path', 'cover_alt']));
    }
};
