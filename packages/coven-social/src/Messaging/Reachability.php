<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Facades\DB;

/**
 * How a message from one member reaches another, by the recipient's own choice for how close the
 * sender is to them. Blocks are checked separately.
 */
final readonly class Reachability
{
    public function __construct(private MessagePreferences $preferences, private Closeness $closeness) {}

    /** "direct", "request" or "off", for a first message from the sender. */
    public function access(string $sender, string $recipient): string
    {
        return $this->preferences->for($recipient)[$this->closeness->of($recipient, $sender)];
    }

    /**
     * The same, for several senders to one recipient.
     *
     * @param  list<string>  $senders
     * @return array<string, string>
     */
    public function accessFrom(array $senders, string $recipient): array
    {
        $choices = $this->preferences->for($recipient);

        return array_map(fn (string $tier): string => $choices[$tier], $this->closeness->among($recipient, $senders));
    }

    public function allows(string $sender, string $recipient, ?string $conversationId = null): bool
    {
        if ($this->access($sender, $recipient) !== MessagePreferences::OFF) {
            return true;
        }

        // A conversation they already accepted or answered stays open.
        return $conversationId !== null && (
            DB::table('coven_conversation_settings')->where(['conversation_id' => $conversationId, 'profile_id' => $recipient])->whereNotNull('accepted_at')->exists()
            || DB::table('social_messages')->where(['conversation_id' => $conversationId, 'sender_profile_id' => $recipient])->exists()
        );
    }

    /** Whether a first message from the sender would arrive as a request rather than directly. */
    public function arrivesAsRequest(string $sender, string $recipient): bool
    {
        return $this->access($sender, $recipient) !== MessagePreferences::DIRECT;
    }
}
