<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

/** A way a notification can reach someone beyond the app, which always shows every notification. */
enum Channel: string
{
    case Email = 'email';
    case Push = 'push';

    public function label(): string
    {
        return match ($this) {
            self::Email => __('By email'),
            self::Push => __('On this device'),
        };
    }
}
