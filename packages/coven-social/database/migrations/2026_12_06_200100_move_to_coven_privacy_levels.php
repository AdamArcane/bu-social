<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves the old three-way choices onto Coven's levels. Where there is no exact match the
 * tighter level wins, so nothing becomes more visible than it was:
 *
 *  - "followers" becomes Friends. One-way followers lose access to those older items.
 *  - a private profile becomes Circle, which is identical today because every Circle starts empty.
 *  - "public" and a private post ("only me") keep their values.
 */
return new class() extends Migration
{
    public function up(): void
    {
        DB::table('social_publications')->where('audience', 'followers')->update(['audience' => 'friends']);
        DB::table('social_profiles')->where('visibility', 'followers')->update(['visibility' => 'friends']);
        DB::table('social_profiles')->where('visibility', 'private')->update(['visibility' => 'circle']);
    }

    public function down(): void
    {
        DB::table('social_publications')->whereIn('audience', ['circle', 'friends', 'friends_friends'])->update(['audience' => 'followers']);
        DB::table('social_profiles')->whereIn('visibility', ['friends', 'friends_friends'])->update(['visibility' => 'followers']);
        DB::table('social_profiles')->where('visibility', 'circle')->update(['visibility' => 'private']);
    }
};
