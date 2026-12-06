<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Who moderates. The same people who can open administration: super admins and anyone in
 * ADMIN_EMAILS. COVEN_SAFETY_EMAILS, when set, replaces the list urgent reports are sent to.
 */
final class Moderators
{
    public static function allows(?Authenticatable $user): bool
    {
        return $user !== null && method_exists($user, 'isAdmin') && $user->isAdmin();
    }

    /** @return list<string> */
    public static function recipients(): array
    {
        $configured = array_values(array_filter((array) config('coven.safety.urgent_recipients', [])));

        if ($configured !== []) {
            return $configured;
        }

        $model = (string) config('auth.providers.users.model');
        $emails = [];

        $model::query()->select(['id', 'email'])->chunkById(200, function ($users) use (&$emails): void {
            foreach ($users as $user) {
                if (self::allows($user)) {
                    $emails[] = (string) $user->email;
                }
            }
        });

        return array_values(array_unique(array_filter($emails)));
    }
}
