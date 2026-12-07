<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

/** What a member is told outside the app: which kind, a sentence for an email, and where to look. */
final readonly class Alert
{
    public function __construct(public Kind $kind, public string $line, public string $url) {}
}
