<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use Minishlink\WebPush\WebPush;
use RuntimeException;

/** Whether this server can send browser push, and the sender when it can. */
final class Push
{
    public static function configured(): bool
    {
        return filled(config('bu.push.public_key')) && filled(config('bu.push.private_key')) && filled(config('bu.push.subject'));
    }

    public static function publicKey(): string
    {
        return (string) config('bu.push.public_key');
    }

    public static function sender(): WebPush
    {
        if (! self::configured()) {
            throw new RuntimeException('Web push needs VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY and VAPID_SUBJECT in the environment.');
        }

        return new WebPush(['VAPID' => [
            'subject' => config('bu.push.subject'),
            'publicKey' => config('bu.push.public_key'),
            'privateKey' => config('bu.push.private_key'),
        ]]);
    }
}
