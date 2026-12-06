<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;

/** A member's own choices about one conversation: accepted, muted, or set aside. */
final class ConversationSettings
{
    private const TABLE = 'coven_conversation_settings';

    public function accept(string $conversationId, string $profileId): void
    {
        $this->set($conversationId, $profileId, ['accepted_at' => now(), 'ignored_at' => null]);
    }

    public function ignore(string $conversationId, string $profileId): void
    {
        $this->set($conversationId, $profileId, ['ignored_at' => now()]);
    }

    public function mute(string $conversationId, string $profileId, bool $muted): void
    {
        $this->set($conversationId, $profileId, ['muted_at' => $muted ? now() : null]);
    }

    /** @param  array<string, mixed>  $values */
    private function set(string $conversationId, string $profileId, array $values): void
    {
        $key = ['conversation_id' => $conversationId, 'profile_id' => $profileId];

        if (DB::table(self::TABLE)->where($key)->exists()) {
            DB::table(self::TABLE)->where($key)->update([...$values, 'updated_at' => now()]);

            return;
        }

        DB::table(self::TABLE)->insert([...$key, ...$values, 'created_at' => now(), 'updated_at' => now()]);
    }
}
