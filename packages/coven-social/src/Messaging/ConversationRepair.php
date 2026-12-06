<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** A shared, optional invitation to clear up a misunderstanding in an existing conversation. */
final readonly class ConversationRepair
{
    public function __construct(private Inbox $inbox, private Messenger $messenger) {}

    public function active(string $conversationId): ?object
    {
        return DB::table('coven_conversation_repairs')
            ->where('conversation_id', $conversationId)->whereNull('closed_at')
            ->latest('id')->first();
    }

    public function start(Profile $viewer, string $conversationId): void
    {
        DB::transaction(function () use ($viewer, $conversationId): void {
            DB::table('social_conversations')->where('id', $conversationId)->lockForUpdate()->firstOrFail();
            $summary = $this->inbox->find($viewer, $conversationId);
            abort_if($summary === null, 404);
            abort_if($summary->isRequest, 403);

            if ($this->active($conversationId) !== null) {
                return;
            }

            // An ordinary message makes the invitation visible in the inbox, through the
            // existing encrypted delivery, notification, block, and rate-limit rules.
            $this->messenger->send($viewer, $conversationId, __('I think we may have misunderstood each other. Would you be open to trying again? No pressure.'));

            DB::table('coven_conversation_repairs')->insert([
                'conversation_id' => $conversationId,
                'started_by_profile_id' => $viewer->getKey(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function close(Profile $viewer, string $conversationId): void
    {
        DB::transaction(function () use ($viewer, $conversationId): void {
            DB::table('social_conversations')->where('id', $conversationId)->lockForUpdate()->firstOrFail();
            abort_if($this->inbox->find($viewer, $conversationId) === null, 404);

            DB::table('coven_conversation_repairs')
                ->where('conversation_id', $conversationId)->whereNull('closed_at')
                ->update(['closed_at' => now(), 'closed_by_profile_id' => $viewer->getKey(), 'updated_at' => now()]);
        });
    }
}
