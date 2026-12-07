<?php

declare(strict_types=1);

namespace bu\Social\Privacy;

use bu\Social\Notifications\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * Friend requests. A friendship is the module's own `friend` relationship row: written by
 * whoever asks, `pending` until the other person accepts.
 *
 * Declining is quiet. The person who asked keeps seeing "Requested", so nobody is shown a
 * rejection. Accepting also makes each of you follow the other, so friends' posts reach Home;
 * either can unfollow later without ending the friendship.
 */
final readonly class Friendships
{
    public const NONE = 'none';

    public const REQUESTED = 'requested';

    public const INCOMING = 'incoming';

    public const FRIENDS = 'friends';

    public function __construct(private Closeness $closeness, private Blocks $blocks, private Notifier $notifier) {}

    /** Where the viewer stands with the other person. */
    public function status(Profile $viewer, Profile $other): string
    {
        $mine = $this->row($viewer, $other);
        $theirs = $this->row($other, $viewer);

        return match (true) {
            $mine?->status === 'accepted', $theirs?->status === 'accepted' => self::FRIENDS,
            $theirs?->status === 'pending' => self::INCOMING,
            in_array($mine?->status, ['pending', 'rejected'], true) => self::REQUESTED,
            default => self::NONE,
        };
    }

    public function request(Profile $from, Profile $to): string
    {
        $this->guard($from, $to);

        $status = $this->status($from, $to);

        if ($status === self::INCOMING) {
            $this->accept($from, $to);

            return self::FRIENDS;
        }

        if ($status !== self::NONE) {
            return $status;
        }

        DB::transaction(function () use ($from, $to): void {
            Relationship::query()->where($this->pair($from, $to))->delete();
            Relationship::query()->create([...$this->pair($from, $to), 'id' => (string) Str::uuid(), 'status' => 'pending']);
        });

        $this->notifier->friendRequested($from, $to);

        return self::REQUESTED;
    }

    /** Accept the request $from sent to $me. */
    public function accept(Profile $me, Profile $from): void
    {
        $this->guard($me, $from);

        DB::transaction(function () use ($me, $from): void {
            $updated = Relationship::query()->where($this->pair($from, $me))->where('status', 'pending')->update(['status' => 'accepted']);

            if ($updated === 0) {
                throw new PrivacyRefused(__('That request is no longer waiting.'));
            }

            $this->follow($me, $from);
            $this->follow($from, $me);
        });

        $this->closeness->flush();
        $this->notifier->friendAccepted($me, $from);
    }

    /** Decline quietly: the request stays "Requested" on their side and leaves your list. */
    public function decline(Profile $me, Profile $from): void
    {
        Relationship::query()->where($this->pair($from, $me))->where('status', 'pending')->update(['status' => 'rejected']);
    }

    /** Take back a request you sent. */
    public function cancel(Profile $me, Profile $to): void
    {
        Relationship::query()->where($this->pair($me, $to))->whereIn('status', ['pending', 'rejected'])->delete();
    }

    /** End a friendship. Follows stay as they are. */
    public function unfriend(Profile $me, Profile $other): void
    {
        Relationship::query()->where('status', 'accepted')
            ->where(fn ($rows) => $rows->where($this->pair($me, $other))->orWhere(fn ($rows) => $rows->where($this->pair($other, $me))))
            ->delete();

        $this->closeness->flush();
    }

    /**
     * People waiting for you to answer, oldest first, leaving out anyone a block stands between.
     *
     * @return Collection<int, Profile>
     */
    public function incoming(Profile $me): Collection
    {
        $ids = Relationship::query()
            ->where('target_profile_id', $me->getKey())
            ->where('relationship_type', 'friend')
            ->where('status', 'pending')
            ->whereNotIn('source_profile_id', $this->closeness->blockedIds((string) $me->getKey()))
            ->oldest()
            ->pluck('source_profile_id');

        $profiles = Profile::query()->with('user')->whereKey($ids->all())->where('lifecycle_state', 'active')->get()->keyBy(fn (Profile $p): string => (string) $p->getKey());

        return $ids->map(fn (mixed $id): ?Profile => $profiles->get((string) $id))->filter()->values();
    }

    private function guard(Profile $me, Profile $other): void
    {
        if ($me->is($other)) {
            throw new PrivacyRefused(__('You cannot be friends with yourself here.'));
        }

        if ($this->blocks->between((string) $me->getKey(), (string) $other->getKey())) {
            throw new PrivacyRefused(__('You cannot add this person.'));
        }
    }

    private function row(Profile $from, Profile $to): ?Relationship
    {
        return Relationship::query()->where($this->pair($from, $to))->first();
    }

    /** @return array{source_profile_id: mixed, target_profile_id: mixed, relationship_type: string} */
    private function pair(Profile $from, Profile $to): array
    {
        return ['source_profile_id' => $from->getKey(), 'target_profile_id' => $to->getKey(), 'relationship_type' => 'friend'];
    }

    private function follow(Profile $source, Profile $target): void
    {
        Relationship::query()->firstOrCreate(
            ['source_profile_id' => $source->getKey(), 'target_profile_id' => $target->getKey(), 'relationship_type' => 'follow'],
            ['id' => (string) Str::uuid(), 'status' => 'accepted'],
        );
    }
}
