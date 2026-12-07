<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use bu\Social\Privacy\Blocks;
use bu\Social\Safety\Mute;
use bu\Social\Safety\Mutes;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Creates the in-app notifications for what other people do: friend requests, likes, comments and
 * group join decisions. The one place that decides who is never notified: yourself, anyone a block
 * stands between, and anyone you muted. Nobody is told they were left out.
 */
final readonly class Notifier
{
    public const FRIEND_REQUEST = 'bu.friend_request';

    public const FRIEND_ACCEPTED = 'bu.friend_accepted';

    public const POST_LIKED = 'bu.post_liked';

    public const POST_COMMENT = 'post_comment';

    public const COMMENT_REPLY = 'comment_reply';

    public const GROUP_APPROVED = 'bu.group_approved';

    public const GROUP_DECLINED = 'bu.group_declined';

    /** The most people one gathered notification remembers. */
    private const MAX_SENDERS = 20;

    public function __construct(private CreateNotification $create, private Blocks $blocks, private Mutes $mutes) {}

    /** One unread request per person, however many times it is sent and taken back. */
    public function friendRequested(Profile $from, Profile $to): void
    {
        $key = self::FRIEND_REQUEST.':'.$from->getKey();

        if ($this->allows($to, $from) && ! $this->unread($to, $key)) {
            $this->deliver($to, self::FRIEND_REQUEST, $from, [], $key);
        }
    }

    public function friendAccepted(Profile $acceptor, Profile $requester): void
    {
        if ($this->allows($requester, $acceptor)) {
            $this->deliver($requester, self::FRIEND_ACCEPTED, $acceptor);
        }
    }

    /**
     * Likes on one post gather into one notification that lists who. Liking again after a pause,
     * or after unliking, never adds the same person twice.
     */
    public function postLiked(Profile $liker, string $authorId, string $postId): void
    {
        $author = Profile::query()->findOrFail($authorId);

        if (! $this->allows($author, $liker)) {
            return;
        }

        $key = self::POST_LIKED.':'.$postId;
        $existing = SocialNotification::query()->where(['profile_id' => $author->getKey(), 'group_key' => $key])->latest()->first();
        $senders = $existing === null ? [] : array_values(array_filter((array) ($existing->payload['senders'] ?? []), 'is_string'));

        if (in_array((string) $liker->getKey(), $senders, true)) {
            return;
        }

        if ($existing?->state === 'unread') {
            $existing->forceFill(['payload' => [...$existing->payload, 'senders' => array_slice([...$senders, (string) $liker->getKey()], -self::MAX_SENDERS)]])->save();

            return;
        }

        $this->deliver($author, self::POST_LIKED, $liker, ['publication_id' => $postId], $key);
    }

    /** @param  self::POST_COMMENT|self::COMMENT_REPLY  $kind */
    public function commented(string $kind, Profile $commenter, string $recipientId, string $postId): void
    {
        $recipient = Profile::query()->findOrFail($recipientId);

        if ($this->allows($recipient, $commenter)) {
            $this->deliver($recipient, $kind, $commenter, ['publication_id' => $postId]);
        }
    }

    public function groupDecided(string $communityId, string $profileId, bool $approved): void
    {
        $member = Profile::query()->findOrFail($profileId);

        if (! $this->mutes->isMuted($member, Mute::GROUP, $communityId)) {
            $this->deliver($member, $approved ? self::GROUP_APPROVED : self::GROUP_DECLINED, null, ['community_id' => $communityId]);
        }
    }

    private function allows(Profile $recipient, Profile $actor): bool
    {
        return ! $recipient->is($actor)
            && ! $this->blocks->between((string) $recipient->getKey(), (string) $actor->getKey())
            && ! $this->mutes->isMuted($recipient, Mute::PROFILE, (string) $actor->getKey());
    }

    private function unread(Profile $recipient, string $key): bool
    {
        return SocialNotification::query()->where(['profile_id' => $recipient->getKey(), 'group_key' => $key, 'state' => 'unread'])->exists();
    }

    /** @param  array<string, mixed>  $payload */
    private function deliver(Profile $recipient, string $kind, ?Profile $actor, array $payload = [], ?string $key = null): void
    {
        $senders = $actor === null ? [] : ['senders' => [(string) $actor->getKey()]];

        $this->create->handle((string) $recipient->getKey(), $kind, [...$senders, ...$payload], 'in_app', $key);
    }
}
