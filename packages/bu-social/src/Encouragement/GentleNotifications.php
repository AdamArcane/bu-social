<?php

declare(strict_types=1);

namespace bu\Social\Encouragement;

use bu\Social\Safety\Mute;
use bu\Social\Safety\Mutes;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Gathers a day's gestures of one kind into a single unread notification, so being thought
 * of by five people is one gentle line, not five pings. Nothing is gathered from someone
 * the recipient muted; the sender is not told.
 */
final readonly class GentleNotifications
{
    public const THINKING_OF_YOU = 'bu.thinking_of_you';

    public const KIND_WORD = 'bu.kind_word';

    /** Someone created their account through the recipient's invite link. */
    public const INVITE_JOINED = 'bu.invite_joined';

    /** An administrator took one of the recipient's posts down. */
    public const POST_REMOVED = 'bu.post_removed';

    /** The most senders a gathered notification remembers. */
    private const MAX_SENDERS = 20;

    public function __construct(private CreateNotification $create, private Mutes $mutes) {}

    public function gather(Profile $recipient, string $kind, Profile $sender): void
    {
        if ($this->mutes->isMuted($recipient, Mute::PROFILE, (string) $sender->getKey())) {
            return;
        }

        $groupKey = $kind.':'.now()->toDateString();

        $existing = SocialNotification::query()->where([
            'profile_id' => $recipient->getKey(),
            'kind' => $kind,
            'group_key' => $groupKey,
            'state' => 'unread',
        ])->latest()->first();

        if ($existing === null) {
            $this->create->handle((string) $recipient->getKey(), $kind, ['senders' => [(string) $sender->getKey()]], 'in_app', $groupKey);

            return;
        }

        $payload = is_array($existing->payload) ? $existing->payload : [];
        $senders = array_values(array_unique([...array_filter((array) ($payload['senders'] ?? []), 'is_string'), (string) $sender->getKey()]));
        $payload['senders'] = array_slice($senders, -self::MAX_SENDERS);

        $existing->forceFill(['payload' => $payload])->save();
    }
}
