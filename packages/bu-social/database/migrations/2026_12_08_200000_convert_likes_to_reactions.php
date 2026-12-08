<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Likes become reactions. Every reaction the old flow or the engagement module could store turns
 * into "I see you" (`seen`), keeping its created_at, and a member who somehow holds several on one
 * post keeps only the earliest, since a member now has at most one. The like notifications and the
 * "Likes" notification setting take the new names so nothing already gathered or chosen is lost.
 */
return new class() extends Migration
{
    private const LEGACY = ['like', 'love', 'celebrate', 'insightful'];

    public function up(): void
    {
        DB::transaction(function (): void {
            $reactions = fn () => DB::table('social_engagements')->where('kind', 'reaction');

            $extra = $reactions()->orderBy('created_at')->orderBy('id')->get(['id', 'actor_profile_id', 'target_type', 'target_id'])
                ->groupBy(fn (object $row): string => $row->actor_profile_id.'|'.$row->target_type.'|'.$row->target_id)
                ->flatMap(fn ($rows) => $rows->skip(1)->pluck('id'));

            $extra->chunk(500)->each(fn ($ids) => DB::table('social_engagements')->whereIn('id', $ids->all())->delete());

            $reactions()->whereIn('reaction_type', self::LEGACY)->update(['reaction_type' => 'seen']);

            DB::table('social_notifications')->where('kind', 'bu.post_liked')->update([
                'kind' => 'bu.post_reacted',
                'group_key' => DB::raw("replace(group_key, 'bu.post_liked:', 'bu.post_reacted:')"),
            ]);

            DB::table('BU_notification_preferences')->where('kind', 'likes')->update(['kind' => 'reactions']);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::table('social_engagements')->where('kind', 'reaction')->update(['reaction_type' => 'like']);

            DB::table('social_notifications')->where('kind', 'bu.post_reacted')->update([
                'kind' => 'bu.post_liked',
                'group_key' => DB::raw("replace(group_key, 'bu.post_reacted:', 'bu.post_liked:')"),
            ]);

            DB::table('BU_notification_preferences')->where('kind', 'reactions')->update(['kind' => 'likes']);
        });
    }
};
