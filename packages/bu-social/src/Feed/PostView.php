<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Embeds\Embed;
use bu\Social\Encouragement\ReplyWish;
use Carbon\CarbonInterface;

/**
 * Everything a post card renders, resolved up front so the view runs no queries.
 */
final readonly class PostView
{
    public function __construct(
        public string $id,
        public string $authorName,
        public string $authorHandle,
        public ?string $authorAvatarUrl,
        public ?string $title,
        public string $body,
        public string $audience,
        public CarbonInterface $publishedAt,
        public bool $isOwn,
        public ?string $photoUrl = null,
        public ?string $photoAlt = null,
        /** @var array<string, int> How many people chose each reaction, in the configured order. Only those chosen at least once. */
        public array $reactions = [],
        public ?string $myReaction = null,
        public int $commentCount = 0,
        public bool $authorViewable = false,
        public ?ReplyWish $wish = null,
        public bool $warmSent = false,
        /** @var list<string> Who is thinking of the author about this post. Only filled for the author. */
        public array $warmFrom = [],
        public ?CarbonInterface $editedAt = null,
        public ?Embed $embed = null,
        public ?string $embedThumbnailUrl = null,
        public ?string $videoUrl = null,
        /** @var array{url: string, title: string, description: ?string}|null */
        public ?array $linkPreview = null,
        public ?string $linkPreviewImageUrl = null,
    ) {}

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->authorName)) ?: [];
        $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));

        return $initials !== '' ? $initials : mb_strtoupper(mb_substr($this->authorHandle, 0, 1));
    }
}
