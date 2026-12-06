<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use App\Support\MemberProfileAccess;
use Coven\Social\Encouragement\Models\WarmThought;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * "Thinking of you". Only the person it is for ever sees who sent it, there is no count
 * anywhere, and a day's thoughts reach them as one notification.
 *
 * Callers check the sender can see the post or discussion it is about; this checks the
 * people: never yourself, never across a block, at most once per post, and once a day
 * on a profile.
 */
final readonly class WarmThoughts
{
    public function __construct(private GentleNotifications $notifications) {}

    /** @return bool false when the thought was already sent, so nothing new happened. */
    public function send(Profile $sender, Profile $recipient, ?string $subjectType = null, ?string $subjectId = null): bool
    {
        if ($sender->is($recipient)) {
            throw new InvalidArgumentException(__('You cannot send this to yourself.'));
        }

        $reachable = Profile::query()->whereKey($recipient->getKey());
        MemberProfileAccess::withoutBlocks($reachable, $sender);
        if (! $reachable->exists()) {
            throw new InvalidArgumentException(__('This person cannot receive that right now.'));
        }

        $already = WarmThought::query()->where([
            'sender_profile_id' => $sender->getKey(),
            'recipient_profile_id' => $recipient->getKey(),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
        ])->when($subjectType === null, fn ($query) => $query->where('created_at', '>=', now()->subDay()));

        if ($already->exists()) {
            return false;
        }

        $key = 'coven-warm-thoughts:'.$sender->getKey();
        if (RateLimiter::tooManyAttempts($key, max(1, (int) config('coven.encouragement.warm_thoughts_per_hour', 30)))) {
            throw new InvalidArgumentException(__('That is a lot of warmth for one hour. Try again a little later.'));
        }
        RateLimiter::hit($key, 3600);

        DB::transaction(function () use ($sender, $recipient, $subjectType, $subjectId): void {
            WarmThought::query()->create([
                'sender_profile_id' => $sender->getKey(),
                'recipient_profile_id' => $recipient->getKey(),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
            ]);

            $this->notifications->gather($recipient, GentleNotifications::THINKING_OF_YOU, $sender);
        });

        return true;
    }

    /**
     * Which of these the sender has already sent a thought about.
     *
     * @param  list<string|int>  $ids
     * @return array<string, true>
     */
    public function sentBy(Profile $sender, string $subjectType, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return WarmThought::query()->where('sender_profile_id', $sender->getKey())
            ->where('subject_type', $subjectType)->whereIn('subject_id', array_map('strval', $ids))
            ->pluck('subject_id')->mapWithKeys(fn (string $id): array => [$id => true])->all();
    }

    /**
     * Names of the people thinking of the recipient, per post or discussion. Someone the
     * recipient has since blocked, or who blocked them, is left out.
     *
     * @param  list<string|int>  $ids
     * @return array<string, list<string>>
     */
    public function namesFor(Profile $recipient, string $subjectType, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $senders = Profile::query();
        MemberProfileAccess::withoutBlocks($senders, $recipient);

        return WarmThought::query()->where('recipient_profile_id', $recipient->getKey())
            ->where('subject_type', $subjectType)->whereIn('subject_id', array_map('strval', $ids))
            ->whereIn('sender_profile_id', $senders->select('social_profiles.id'))
            ->with('sender.user')->oldest()->oldest('id')->get()
            ->groupBy('subject_id')
            ->map(fn ($thoughts): array => $thoughts
                ->map(fn (WarmThought $thought): string => People::name($thought->sender))
                ->unique()->values()->all())
            ->all();
    }

    public function forget(string $subjectType, string $subjectId): void
    {
        WarmThought::query()->where(['subject_type' => $subjectType, 'subject_id' => $subjectId])->delete();
    }
}
