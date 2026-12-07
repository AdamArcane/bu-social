<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use Illuminate\Support\Facades\Mail;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Sends a notification beyond the app, to the channels the member chose for it. Whether anyone
 * should be told at all is decided before this is called; this only honours the member's channels,
 * except for a mandatory kind, which is emailed whatever they chose.
 */
final readonly class Delivery
{
    public function __construct(private ChannelPreferences $preferences, private PushSubscriptions $subscriptions) {}

    public function send(Profile $recipient, Alert $alert): void
    {
        $profileId = (string) $recipient->getKey();

        if ($alert->kind->isMandatory() || $this->preferences->enabled($profileId, $alert->kind, Channel::Email)) {
            Mail::to($recipient->user)->queue(new ActivityMail($alert));
        }

        if ($this->preferences->enabled($profileId, $alert->kind, Channel::Push) && $this->subscriptions->any($profileId)) {
            SendPush::dispatch($profileId, $alert);
        }
    }
}
