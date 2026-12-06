<?php

declare(strict_types=1);

namespace Coven\Social\Invites;

use App\Support\StarterGroupAccess;
use App\Support\StarterGroupActions;
use Coven\Social\Encouragement\GentleNotifications;
use Coven\Social\Privacy\Blocks;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Throwable;

/**
 * Invite links: a personal one per member, and one per group they are in.
 *
 * An invite is a convenience, never a gate: signing up is open to anyone. Opening a link only
 * remembers it in the visitor's session. If they then create an account, the inviter gets one
 * quiet notification, the newcomer is offered (never given) a connection, and a group link
 * brings them into that group. Nothing is shared with the inviter beyond the fact they joined.
 */
final readonly class Invites
{
    /** Where an opened invite waits in the visitor's session until they sign up. */
    public const SESSION = 'coven.invite';

    /** Letters and digits that cannot be misread for one another. */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const CODE_LENGTH = 10;

    /** Quiet abuse limit on making new links, per member per hour. Never shown as a number. */
    private const RENEWALS_PER_HOUR = 6;

    public function __construct(private Blocks $blocks, private GentleNotifications $notifications) {}

    /** The member's current link, made on first use. With a group, the link for that group. */
    public function link(Profile $inviter, ?Community $group = null): Invite
    {
        if ($group !== null && ! $this->canInviteTo($inviter, $group)) {
            throw new InviteRefused(__('Only members of a group can invite people to it.'));
        }

        return Invite::query()->firstOrCreate(
            ['profile_id' => $inviter->getKey(), 'community_id' => $group?->getKey(), 'revoked_at' => null],
            ['code' => self::newCode()],
        );
    }

    public function url(Invite $invite): string
    {
        return route('coven.invite.show', ['code' => $invite->code]);
    }

    /**
     * Retire every link the member has shared, personal and group alike. Their next visit to
     * the invite page makes fresh ones. Returns false when they have done this too often lately.
     */
    public function renew(Profile $inviter): bool
    {
        $allowed = RateLimiter::attempt('coven-invite-renew:'.$inviter->getKey(), self::RENEWALS_PER_HOUR, function () use ($inviter): void {
            Invite::query()->where('profile_id', $inviter->getKey())->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }, 3600);

        return $allowed !== false;
    }

    /** A link that still works: not replaced, its inviter active, and still in the group it names. */
    public function find(string $code): ?Invite
    {
        if (preg_match('/^['.self::ALPHABET.']{'.self::CODE_LENGTH.'}$/', $code) !== 1) {
            return null;
        }

        $invite = Invite::query()->with(['profile.user', 'community'])->where('code', $code)->whereNull('revoked_at')->first();

        if ($invite === null || $invite->profile->getAttribute('lifecycle_state') !== 'active') {
            return null;
        }

        if ($invite->community_id !== null && ($invite->community === null || ! $this->canInviteTo($invite->profile, $invite->community))) {
            return null;
        }

        return $invite;
    }

    /** Remember an opened link until the visitor signs up in this browser. */
    public function remember(Session $session, Invite $invite): void
    {
        $session->put(self::SESSION, ['code' => $invite->code, 'opened_at' => now()->getTimestamp()]);
    }

    /** The link this visitor opened, if it still works. */
    public function held(Session $session): ?Invite
    {
        $held = $session->get(self::SESSION);

        return is_array($held) && is_string($held['code'] ?? null) ? $this->find($held['code']) : null;
    }

    /**
     * Record that a new member came through the link held in their session. Only an account
     * created after the link was opened counts, so signing in to an older account claims nothing.
     */
    public function claim(Model $user, Profile $newcomer, Session $session): ?InviteJoin
    {
        $held = $session->pull(self::SESSION);

        if (! is_array($held) || ! is_string($held['code'] ?? null)) {
            return null;
        }

        $invite = $this->find($held['code']);
        $createdAt = $user->getAttribute('created_at');
        $openedAt = (int) ($held['opened_at'] ?? PHP_INT_MAX);

        if ($invite === null
            || ! $createdAt instanceof Carbon
            || $createdAt->getTimestamp() + 1 < $openedAt
            || $invite->profile->is($newcomer)
            || InviteJoin::query()->where('user_id', $user->getKey())->exists()
            || $this->blocks->between((string) $invite->profile_id, (string) $newcomer->getKey())) {
            return null;
        }

        $join = InviteJoin::query()->create([
            'invite_id' => $invite->getKey(),
            'inviter_profile_id' => $invite->profile_id,
            'user_id' => $user->getKey(),
            'profile_id' => $newcomer->getKey(),
            'community_id' => $invite->community_id,
        ]);

        if ($invite->community !== null) {
            $this->joinGroup($newcomer, $invite->community);
        }

        $this->notifications->gather($invite->profile, GentleNotifications::INVITE_JOINED, $newcomer);

        return $join;
    }

    /** How the newcomer arrived, for the welcome flow, while the inviter is still around. */
    public function arrivalOf(Profile $newcomer): ?InviteJoin
    {
        $join = InviteJoin::query()->with(['inviter.user', 'community'])->where('profile_id', $newcomer->getKey())->first();

        if ($join === null
            || $join->inviter->getAttribute('lifecycle_state') !== 'active'
            || $this->blocks->between((string) $join->inviter_profile_id, (string) $newcomer->getKey())) {
            return null;
        }

        return $join;
    }

    /**
     * People who joined through any of the member's links, newest first. Anyone a block now
     * stands between, or who has left, is not listed.
     *
     * @return Collection<int, InviteJoin>
     */
    public function joinedThrough(Profile $inviter): Collection
    {
        return InviteJoin::query()->with(['profile.user', 'community'])
            ->where('inviter_profile_id', $inviter->getKey())
            ->whereNotIn('profile_id', $this->blocks->involving((string) $inviter->getKey()))
            ->whereHas('profile', fn ($profiles) => $profiles->where('lifecycle_state', 'active'))
            ->latest()->latest('id')
            ->get();
    }

    /**
     * Groups the member can invite people to: the open groups they are an active member of.
     *
     * @return Collection<int, Community>
     */
    public function groupsFor(Profile $member): Collection
    {
        return StarterGroupAccess::groups()
            ->whereIn('id', StarterGroupAccess::memberships($member)->where('status', 'active')->select('community_id'))
            ->orderBy('name')
            ->get();
    }

    public function canInviteTo(Profile $member, Community $group): bool
    {
        return StarterGroupAccess::groups()->whereKey($group->getKey())->exists()
            && StarterGroupAccess::memberships($member)->where('community_id', $group->getKey())->where('status', 'active')->exists();
    }

    private function joinGroup(Profile $newcomer, Community $group): void
    {
        try {
            app(StarterGroupActions::class)->join($newcomer, (string) $group->getAttribute('slug'));
        } catch (Throwable $exception) {
            // Signing up must never fail because a group could not be joined; they can join it later.
            report($exception);
        }
    }

    private static function newCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Invite::query()->where('code', $code)->exists());

        return $code;
    }
}
