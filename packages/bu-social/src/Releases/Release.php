<?php

declare(strict_types=1);

namespace bu\Social\Releases;

use Illuminate\Support\Carbon;

/** One version's release notes: what a member is told, in the restricted Markdown the editor writes. */
final readonly class Release
{
    public function __construct(
        public string $version,
        public string $title,
        public Carbon $date,
        public string $notes,
    ) {}
}
