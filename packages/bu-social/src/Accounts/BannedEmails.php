<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

/**
 * A ban is only worth anything if it holds after the member deletes their account and comes back, so
 * the ban keeps a one-way hash of the address. Nobody can read an address from it; it can only answer
 * "was this one closed?".
 */
final class BannedEmails
{
    public static function hash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }

    public function blocks(string $email): bool
    {
        return Restriction::query()->inForce()->where('kind', Restriction::BAN)->where('email_hash', self::hash($email))->exists();
    }
}
