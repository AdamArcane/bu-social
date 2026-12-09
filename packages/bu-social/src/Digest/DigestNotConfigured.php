<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use RuntimeException;

/** The digest was about to go out before Postmark was set up. Nothing is sent. */
final class DigestNotConfigured extends RuntimeException
{
    public static function incomplete(): self
    {
        return new self(__('bu::digest.not_configured'));
    }
}
