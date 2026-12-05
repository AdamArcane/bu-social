<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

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
    ) {}

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->authorName)) ?: [];
        $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));

        return $initials !== '' ? $initials : mb_strtoupper(mb_substr($this->authorHandle, 0, 1));
    }
}
