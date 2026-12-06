<?php

declare(strict_types=1);

namespace Coven\Social\Live;

use Liberu\SocialNetwork\Notifications\Events\NotificationCreated;
use Liberu\SocialNetwork\Notifications\Events\NotificationStateChanged;

/** A new notification, or one read in another tab: the owner's badge should catch up. */
final readonly class NudgeNotificationOwner
{
    public function __construct(private Nudger $nudger) {}

    public function handle(NotificationCreated|NotificationStateChanged $event): void
    {
        $this->nudger->send([(string) $event->notification->profile_id], Nudger::NOTIFICATIONS);
    }
}
