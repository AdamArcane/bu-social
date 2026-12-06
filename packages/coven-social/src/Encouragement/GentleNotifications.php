<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Gathers a day's gestures of one kind into a single unread notification, so being thought
 * of by five people is one gentle line, not five pings.
 */
final readonly class GentleNotifications
{
    public const THINKING_OF_YOU = 'coven.thinking_of_you';

    public const KIND_WORD = 'coven.kind_word';

    /** The most senders a gathered notification remembers. */
    private const MAX_SENDERS = 20;

    public function __construct(private CreateNotification $create) {}

    public function gather(Profile $recipient, string $kind, Profile $sender): void
    {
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
