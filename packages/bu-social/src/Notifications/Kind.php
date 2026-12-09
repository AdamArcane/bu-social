<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

/**
 * The kinds of notification, and the one place that says which channels beyond the app each may use
 * and what is on by default. The settings page, the Notifier and delivery all read this.
 * Every notification always shows in the app.
 */
enum Kind: string
{
    case FriendRequest = 'friend_request';
    case FriendAccepted = 'friend_accepted';
    case Reactions = 'reactions';
    case Comments = 'comments';
    case Groups = 'groups';

    /** Notices about the member's own account. Never tunable: they are always emailed. */
    case Account = 'account';

    /**
     * The kinds a member chooses channels for: those that can reach them anywhere but the app.
     *
     * @return list<self>
     */
    public static function tunable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind): bool => ! $kind->isMandatory() && $kind->channels() !== []));
    }

    /** Whether this is sent by email whatever the member chose, because they need to know. */
    public function isMandatory(): bool
    {
        return $this === self::Account;
    }

    public function label(): string
    {
        return match ($this) {
            self::FriendRequest => __('Friend requests'),
            self::FriendAccepted => __('Friend requests accepted'),
            self::Reactions => __('Reactions'),
            self::Comments => __('Comments and replies'),
            self::Groups => __('Group join decisions'),
            self::Account => __('Account notices'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::FriendRequest => __('When someone asks to be your friend.'),
            self::FriendAccepted => __('When someone says yes to your request.'),
            self::Reactions => __('They gather into one, and only ever show in the app, so they never pile up in your inbox.'),
            self::Comments => __('When someone answers your post or your comment.'),
            self::Groups => __('When a group answers your request to join.'),
            self::Account => __('When a moderator pauses or closes your account, or answers an appeal.'),
        };
    }

    /**
     * The channels beyond the app. Reactions never leave it, since they arrive too often to be anything but
     * noise. Account notices only ever leave it: whoever they are about cannot sign in to read them.
     *
     * @return list<Channel>
     */
    public function channels(): array
    {
        return match ($this) {
            self::Reactions => [],
            self::Account => [Channel::Email],
            default => Channel::cases(),
        };
    }

    /** Every channel a kind may use is on until the member turns it off. */
    public function defaultOn(Channel $channel): bool
    {
        return true;
    }

    /** What a lock screen may say: nothing about who or what, only that there is something to see. */
    public function pushBody(): string
    {
        return match ($this) {
            self::FriendRequest => __('You have a new friend request.'),
            self::FriendAccepted => __('A friend request was accepted.'),
            self::Reactions => __('Someone reacted to your post.'),
            self::Comments => __('You have a new comment.'),
            self::Groups => __('A group has answered your request.'),
            self::Account => __('There is news about your account.'),
        };
    }
}
