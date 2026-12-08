<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use bu\Social\Encouragement\People;
use bu\Social\Privacy\Blocks;
use bu\Social\Safety\Mute;
use bu\Social\Safety\Mutes;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Tells people about what others do: friend requests, reactions, comments and group join decisions, in
 * the app and, where the member chose it, by email and push. The one place that decides who is never
 * notified: yourself, anyone a block stands between, and anyone you muted. Nobody is told they were
 * left out.
 */
final readonly class Notifier
{
    public const FRIEND_REQUEST = 'bu.friend_request';

    public const FRIEND_ACCEPTED = 'bu.friend_accepted';

    public const POST_REACTED = 'bu.post_reacted';

    public const POST_COMMENT = 'post_comment';

    public const COMMENT_REPLY = 'comment_reply';

    public const GROUP_APPROVED = 'bu.group_approved';

    public const GROUP_DECLINED = 'bu.group_declined';

    /** The most people one gathered notification remembers. */
    private const MAX_SENDERS = 20;

    public function __construct(
        private CreateNotification $create,
        private Blocks $blocks,
        private Mutes $mutes,
        private ChannelPreferences $preferences,
        private Delivery $delivery,
    ) {}

    /** One unread request per person, however many times it is sent and taken back. */
    public function friendRequested(Profile $from, Profile $to): void
    {
        $key = self::FRIEND_REQUEST.':'.$from->getKey();

        if ($this->allows($to, $from) && ! $this->unread($to, $key)) {
            $this->deliver($to, Kind::FriendRequest, self::FRIEND_REQUEST, $from, [], $key, __(':name sent you a friend request.', ['name' => People::name($from)]), $this->profileUrl($from));
        }
    }

    public function friendAccepted(Profile $acceptor, Profile $requester): void
    {
        if ($this->allows($requester, $acceptor)) {
            $this->deliver($requester, Kind::FriendAccepted, self::FRIEND_ACCEPTED, $acceptor, [], null, __(':name accepted your friend request.', ['name' => People::name($acceptor)]), $this->profileUrl($acceptor));
        }
    }

    /**
     * Reactions on one post gather into one notification that lists who, without saying which
     * reaction. Reacting again after a pause, or after taking one back, never adds the same person twice.
     */
    public function postReacted(Profile $reactor, string $authorId, string $postId): void
    {
        $author = Profile::query()->findOrFail($authorId);

        if (! $this->allows($author, $reactor)) {
            return;
        }

        $key = self::POST_REACTED.':'.$postId;
        $existing = SocialNotification::query()->where(['profile_id' => $author->getKey(), 'group_key' => $key])->latest()->first();
        $senders = $existing === null ? [] : array_values(array_filter((array) ($existing->payload['senders'] ?? []), 'is_string'));

        if (in_array((string) $reactor->getKey(), $senders, true)) {
            return;
        }

        if ($existing?->state === 'unread') {
            $existing->forceFill(['payload' => [...$existing->payload, 'senders' => array_slice([...$senders, (string) $reactor->getKey()], -self::MAX_SENDERS)]])->save();

            return;
        }

        $this->deliver($author, Kind::Reactions, self::POST_REACTED, $reactor, ['publication_id' => $postId], $key, __(':name reacted to your post.', ['name' => People::name($reactor)]), route('bu.post', ['post' => $postId]));
    }

    /** @param  self::POST_COMMENT|self::COMMENT_REPLY  $kind */
    public function commented(string $kind, Profile $commenter, string $recipientId, string $postId): void
    {
        $recipient = Profile::query()->findOrFail($recipientId);

        if ($this->allows($recipient, $commenter)) {
            $line = $kind === self::COMMENT_REPLY ? __(':name replied to your comment.', ['name' => People::name($commenter)]) : __(':name commented on your post.', ['name' => People::name($commenter)]);

            $this->deliver($recipient, Kind::Comments, $kind, $commenter, ['publication_id' => $postId], null, $line, route('bu.post', ['post' => $postId]));
        }
    }

    public function groupDecided(string $communityId, string $profileId, bool $approved): void
    {
        $member = Profile::query()->findOrFail($profileId);

        if ($this->mutes->isMuted($member, Mute::GROUP, $communityId)) {
            return;
        }

        $group = Community::query()->findOrFail($communityId);

        $this->deliver(
            $member,
            Kind::Groups,
            $approved ? self::GROUP_APPROVED : self::GROUP_DECLINED,
            null,
            ['community_id' => $communityId],
            null,
            $approved ? __('You are in :group.', ['group' => $group->name]) : __('Your request to join :group was not approved.', ['group' => $group->name]),
            $approved ? route('bu.groups.show', ['group' => $group->slug]) : route('bu.groups'),
        );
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

    private function profileUrl(Profile $profile): string
    {
        return route('bu.profile', ['handle' => $profile->handle]);
    }

    /**
     * The in-app notification, if the member wants one, then the other channels they chose.
     *
     * @param  array<string, mixed>  $payload
     */
    private function deliver(Profile $recipient, Kind $kind, string $type, ?Profile $actor, array $payload, ?string $key, string $line, string $url): void
    {
        if ($this->preferences->enabled((string) $recipient->getKey(), $kind, Channel::InApp)) {
            $senders = $actor === null ? [] : ['senders' => [(string) $actor->getKey()]];

            $this->create->handle((string) $recipient->getKey(), $type, [...$senders, ...$payload], 'in_app', $key);
        }

        $this->delivery->send($recipient, new Alert($kind, $line, $url));
    }
}
