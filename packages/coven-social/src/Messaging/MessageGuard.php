<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Messaging\Models\Message;

/**
 * The last line of defence: no message is stored across a block, or to someone who only takes
 * messages from their circle, whichever route it came by (the Coven pages, or the messaging
 * module's own API).
 */
final readonly class MessageGuard
{
    public function __construct(private Blocks $blocks, private Reachability $reachability) {}

    public function creating(Message $message): void
    {
        $sender = (string) $message->sender_profile_id;

        $others = DB::table('social_conversation_members')
            ->where('conversation_id', $message->conversation_id)
            ->where('profile_id', '!=', $sender)
            ->pluck('profile_id')->map(fn (mixed $id): string => (string) $id)->all();

        abort_if(array_intersect($others, $this->blocks->involving($sender)) !== [], 403);

        foreach ($others as $other) {
            abort_unless($this->reachability->allows($sender, $other, (string) $message->conversation_id), 403);
        }
    }
}
