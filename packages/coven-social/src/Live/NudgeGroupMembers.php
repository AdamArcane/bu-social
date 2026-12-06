<?php

declare(strict_types=1);

namespace Coven\Social\Live;

use App\Models\GroupDiscussion;
use Liberu\SocialNetwork\Communities\Models\Membership;

/**
 * A new discussion shows in the feed of everyone in its group. The author is left out; whether
 * anyone else actually sees it (blocks, mutes) is decided when their page checks.
 */
final readonly class NudgeGroupMembers
{
    public function __construct(private Nudger $nudger) {}

    public function handle(GroupDiscussion $discussion): void
    {
        if (! Nudger::websocketConfigured()) {
            return;
        }

        $members = Membership::query()
            ->where('community_id', $discussion->community_id)
            ->where('status', 'active')
            ->where('profile_id', '!=', $discussion->profile_id)
            ->pluck('profile_id');

        $this->nudger->send($members, Nudger::FEED);
    }
}
