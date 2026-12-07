<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use bu\Social\Notifications\Alert;
use bu\Social\Notifications\Delivery;
use bu\Social\Notifications\Kind;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Tells a member, by email, what happened to their account. These are mandatory kind: they cannot be
 * turned off, and they go out although the member can no longer sign in, which is why each one carries
 * a signed link to the status page rather than a link into the app. Sent once the change has committed.
 */
final readonly class RestrictionNotices
{
    /** A link in an email should keep working for a good while: people are slow to open the ones that hurt. */
    private const LINK_DAYS = 60;

    public function __construct(private Delivery $delivery) {}

    public function restricted(Restriction $restriction): void
    {
        $line = $restriction->isBan()
            ? __('Your account has been closed.')
            : __('Your account is paused until :date.', ['date' => $restriction->ends_at?->isoFormat('LL')]);

        $this->send($restriction, new Alert(
            Kind::Account,
            $line,
            self::statusUrl($restriction->user_id),
            __('A moderator told us: :reason', ['reason' => $restriction->reason_member]),
            __('Read more, or reply to us'),
        ));
    }

    /** $reply is a moderator's written answer to an appeal that led to this. */
    public function ended(Restriction $restriction, ?string $reply): void
    {
        $line = $restriction->ended_how === 'expired'
            ? __('Your pause has ended, and your account is open again.')
            : __('Your account is open again.');

        $this->send($restriction, new Alert(
            Kind::Account,
            $line,
            route('login'),
            $reply === null ? null : __('We read your appeal. :reply', ['reply' => $reply]),
            __('Sign in'),
        ));
    }

    public function appealUpheld(Restriction $restriction, string $reply): void
    {
        $this->send($restriction, new Alert(
            Kind::Account,
            __('We read your appeal.'),
            self::statusUrl($restriction->user_id),
            $reply,
            __('Read our reply'),
        ));
    }

    /** Opens the status page for this member from outside the app. Signed, so it cannot be pointed at anyone else. */
    public static function statusUrl(int $userId): string
    {
        return URL::temporarySignedRoute('bu.account.status.open', now()->addDays(self::LINK_DAYS), ['user' => $userId]);
    }

    private function send(Restriction $restriction, Alert $alert): void
    {
        DB::afterCommit(fn () => $this->delivery->send(Profile::query()->with('user')->findOrFail($restriction->profile_id), $alert));
    }
}
