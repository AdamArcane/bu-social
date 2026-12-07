<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

/** A way a notification can reach someone. */
enum Channel: string
{
    case InApp = 'in_app';
    case Email = 'email';
    case Push = 'push';

    public function label(): string
    {
        return match ($this) {
            self::InApp => __('In the app'),
            self::Email => __('By email'),
            self::Push => __('On this device'),
        };
    }
}
