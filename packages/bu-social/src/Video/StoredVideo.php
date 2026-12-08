<?php

declare(strict_types=1);

namespace bu\Social\Video;

/** An uploaded video once it is kept: where it is on the private disk, and how long it plays. */
final readonly class StoredVideo
{
    public function __construct(public string $path, public int $seconds) {}
}
