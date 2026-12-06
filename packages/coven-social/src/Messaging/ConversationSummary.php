<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Illuminate\Support\Carbon;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** One conversation as one member sees it in their inbox. */
final readonly class ConversationSummary
{
    /** @param  list<Profile>  $others */
    public function __construct(
        public string $id,
        public array $others,
        public Message $lastMessage,
        public bool $lastFromViewer,
        public int $unread,
        public bool $muted,
        public bool $isRequest,
    ) {}

    public function lastAt(): Carbon
    {
        return Carbon::parse($this->lastMessage->created_at);
    }

    public function other(): Profile
    {
        return $this->others[0];
    }
}
