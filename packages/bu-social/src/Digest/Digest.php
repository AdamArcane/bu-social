<?php

declare(strict_types=1);

namespace bu\Social\Digest;

/** What one member's digest says. Names and short excerpts only, never counts or rankings. */
final readonly class Digest
{
    /**
     * @param  list<array{author: string, excerpt: string}>|null  $posts  null when the section is switched off
     * @param  list<string>|null  $newMembers
     * @param  list<string>|null  $groups
     */
    public function __construct(
        public Frequency $frequency,
        public ?array $posts,
        public ?array $newMembers,
        public ?array $groups,
    ) {}

    /** True when no section has anything to say, so there is nothing worth sending. */
    public function isEmpty(): bool
    {
        return ($this->posts ?? []) === [] && ($this->newMembers ?? []) === [] && ($this->groups ?? []) === [];
    }
}
