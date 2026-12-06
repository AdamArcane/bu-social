<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Carbon\CarbonInterface;
use Coven\Social\Encouragement\ReplyWish;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** A group discussion as it appears in the home feed. */
final readonly class DiscussionView
{
    public function __construct(
        public int $id,
        public string $groupSlug,
        public string $groupName,
        public string $title,
        public string $excerpt,
        public Profile $author,
        public bool $authorViewable,
        public bool $isOwn,
        public int $replyCount,
        public CarbonInterface $createdAt,
        public ?ReplyWish $wish = null,
        public ?string $groupIcon = null,
    ) {}
}
