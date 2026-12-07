<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use App\Models\User;
use bu\Social\Notifications\PushSubscriptions;
use bu\Social\Safety\Moderators;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Pausing, closing and reopening accounts: the one place that decides who is restricted.
 *
 * A restriction record says who, why and until when. `social_profiles.lifecycle_state` is the single
 * flag every screen reads to hide a member's profile, posts, comments, group talk and messages, and it
 * is written here and nowhere else: "suspended" while a restriction is in force, "active" the moment it
 * ends. Nothing a member made is ever deleted.
 */
final readonly class AccountRestrictions
{
    public function __construct(private RestrictionNotices $notices, private PushSubscriptions $push) {}

    public function inForceFor(int $userId): ?Restriction
    {
        return Restriction::query()->inForce()->where('user_id', $userId)->latest('id')->first();
    }

    /** Only administrators act, never on another administrator, which also keeps anyone from acting on themselves. */
    public function restrict(Authenticatable $moderator, Profile $member, RestrictionTerms $terms): Restriction
    {
        abort_unless(Moderators::allows($moderator), 403);
        $user = User::query()->findOrFail($member->user_id);
        abort_if(Moderators::allows($user), 403);

        $restriction = DB::transaction(function () use ($moderator, $member, $user, $terms): Restriction {
            Profile::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();
            abort_if($this->inForceFor($user->id) !== null, 409);

            $restriction = Restriction::query()->create([
                'user_id' => $user->id,
                'profile_id' => $member->getKey(),
                'kind' => $terms->kind,
                'reason_private' => $terms->privateReason,
                'reason_member' => $terms->memberReason,
                'ends_at' => $terms->endsAt,
                'email_hash' => $terms->kind === Restriction::BAN ? BannedEmails::hash($user->email) : null,
                'actor_user_id' => $moderator->getAuthIdentifier(),
            ]);

            $this->hide($member);
            $this->endAccess($user, (string) $member->getKey());
            $this->log($restriction, $terms->kind === Restriction::BAN ? AccountAction::BAN : AccountAction::SUSPEND, (int) $moderator->getAuthIdentifier(), $terms->privateReason, $terms->memberReason);

            return $restriction;
        });

        $this->notices->restricted($restriction);

        return $restriction;
    }

    /** $appealReply is the moderator's written answer, when lifting is the outcome of an appeal. */
    public function lift(Authenticatable $moderator, Restriction $restriction, ?string $appealReply = null): void
    {
        abort_unless(Moderators::allows($moderator), 403);

        $this->end($restriction, 'lifted', (int) $moderator->getAuthIdentifier(), $appealReply);
    }

    /** Ends every suspension whose day has come, and returns how many. Run every minute by the scheduler. */
    public function endDue(): int
    {
        $due = Restriction::query()->inForce()->where('ends_at', '<=', now())->get();

        foreach ($due as $restriction) {
            $this->end($restriction, 'expired', null, null);
        }

        return $due->count();
    }

    /** Suspension records go twelve months after they end. A ban is kept, because its email hash has to keep holding. */
    public function forgetOld(): int
    {
        $old = Restriction::query()->where('kind', Restriction::SUSPENSION)->where('ended_at', '<', now()->subMonths(12))->pluck('id');

        DB::transaction(function () use ($old): void {
            AccountAction::query()->whereIn('restriction_id', $old)->delete();
            Appeal::query()->whereIn('restriction_id', $old)->delete();
            Restriction::query()->whereIn('id', $old)->delete();
        });

        return $old->count();
    }

    private function end(Restriction $restriction, string $how, ?int $byUserId, ?string $reply): void
    {
        $ended = DB::transaction(function () use ($restriction, $how, $byUserId, $reply): Restriction {
            $locked = Restriction::query()->whereKey($restriction->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->inForce(), 409);

            $locked->update(['ended_at' => now(), 'ended_how' => $how, 'ended_by_user_id' => $byUserId]);
            Profile::query()->whereKey($locked->profile_id)->update(['lifecycle_state' => 'active']);
            // An appeal still waiting has nothing left to ask for.
            Appeal::query()->where('restriction_id', $locked->id)->where('state', Appeal::OPEN)
                ->update(['state' => Appeal::LIFTED, 'decided_by_user_id' => $byUserId, 'decided_at' => now()]);
            $this->log($locked, $how === 'lifted' ? AccountAction::LIFT : AccountAction::EXPIRE, $byUserId, null, $reply);

            return $locked;
        });

        $this->notices->ended($ended, $reply);
    }

    private function hide(Profile $member): void
    {
        Profile::query()->whereKey($member->getKey())->update(['lifecycle_state' => 'suspended']);
    }

    /**
     * Sign the member out everywhere. Sessions can only be listed by member when they live in the database;
     * on any other driver the middleware refuses their next request instead. Their "remember me" cookie
     * stops working, their API tokens are revoked and their devices stop receiving push.
     */
    private function endAccess(User $user, string $profileId): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
        $this->push->forgetAll($profileId);
    }

    private function log(Restriction $restriction, string $action, ?int $actorId, ?string $private, ?string $member): void
    {
        AccountAction::query()->create([
            'restriction_id' => $restriction->id,
            'user_id' => $restriction->user_id,
            'actor_user_id' => $actorId,
            'action' => $action,
            'reason_private' => $private,
            'reason_member' => $member,
        ]);
    }
}
