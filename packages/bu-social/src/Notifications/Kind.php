<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

/**
 * The kinds of notification a member can tune, and the one place that says which channels each
 * may use and what is on by default. The settings page, the Notifier and delivery all read this.
 */
enum Kind: string
{
    case FriendRequest = 'friend_request';
    case FriendAccepted = 'friend_accepted';
    case Likes = 'likes';
    case Comments = 'comments';
    case Groups = 'groups';

    public function label(): string
    {
        return match ($this) {
            self::FriendRequest => __('Friend requests'),
            self::FriendAccepted => __('Friend requests accepted'),
            self::Likes => __('Likes'),
            self::Comments => __('Comments and replies'),
            self::Groups => __('Group join decisions'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::FriendRequest => __('When someone asks to be your friend.'),
            self::FriendAccepted => __('When someone says yes to your request.'),
            self::Likes => __('They gather into one, and only ever show in the app, so they never pile up in your inbox.'),
            self::Comments => __('When someone answers your post or your comment.'),
            self::Groups => __('When a group answers your request to join.'),
        };
    }

    /**
     * Likes are the only kind that never leave the app: they arrive too often to be anything but noise.
     *
     * @return list<Channel>
     */
    public function channels(): array
    {
        return $this === self::Likes ? [Channel::InApp] : Channel::cases();
    }

    /** Everything is quiet except the app itself until the member asks for more. */
    public function defaultOn(Channel $channel): bool
    {
        return $channel === Channel::InApp;
    }

    /** What a lock screen may say: nothing about who or what, only that there is something to see. */
    public function pushBody(): string
    {
        return match ($this) {
            self::FriendRequest => __('You have a new friend request.'),
            self::FriendAccepted => __('A friend request was accepted.'),
            self::Likes => __('Someone liked your post.'),
            self::Comments => __('You have a new comment.'),
            self::Groups => __('A group has answered your request.'),
        };
    }
}
