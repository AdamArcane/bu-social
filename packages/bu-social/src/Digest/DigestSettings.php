<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use Spatie\LaravelSettings\Settings;

/** What an admin sets under Admin > Community > Digest settings. Nothing is sent while `enabled` is off. */
class DigestSettings extends Settings
{
    public bool $enabled;

    public string $frequency;

    public bool $show_posts;

    public bool $show_new_members;

    public bool $show_groups;

    /** The Postmark server API token. Stored encrypted and never shown back. */
    public ?string $postmark_token;

    public ?string $from_address;

    public ?string $from_name;

    public string $message_stream;

    public static function group(): string
    {
        return 'BU_digest';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['postmark_token'];
    }

    public function cadence(): Frequency
    {
        return Frequency::from($this->frequency);
    }
}
