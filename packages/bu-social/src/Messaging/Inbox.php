<?php

declare(strict_types=1);

namespace bu\Social\Messaging;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * A member's conversations, newest activity first, with the rules applied: nothing with someone
 * on either side of a block, nothing they set aside, and conversations that the member's own
 * settings send to requests marked as such until they accept or reply.
 */
final readonly class Inbox
{
    /** Conversations considered, newest first. Plenty for a personal inbox. */
    private const SCAN_LIMIT = 200;

    public function __construct(private Blocks $blocks, private Reachability $reachability) {}

    /** @return Collection<int, ConversationSummary> */
    public function for(Profile $viewer): Collection
    {
        return $this->summaries($viewer);
    }

    public function find(Profile $viewer, string $conversationId): ?ConversationSummary
    {
        return $this->summaries($viewer, $conversationId)->first();
    }

    /** Unread messages in accepted, unmuted conversations: the number on the Messages icon. */
    public function unreadCount(Profile $viewer): int
    {
        return (int) $this->summaries($viewer)
            ->reject(fn (ConversationSummary $summary): bool => $summary->isRequest || $summary->muted)
            ->sum('unread');
    }

    /** @return Collection<int, ConversationSummary> */
    private function summaries(Profile $viewer, ?string $only = null): Collection
    {
        $me = (string) $viewer->getKey();

        $memberships = DB::table('social_conversation_members as m')
            ->join('social_conversations as c', 'c.id', '=', 'm.conversation_id')
            ->leftJoin('BU_conversation_settings as s', function (JoinClause $join) use ($me): void {
                $join->on('s.conversation_id', '=', 'm.conversation_id')->where('s.profile_id', '=', $me);
            })
            ->where('m.profile_id', $me)
            ->when($only !== null, fn ($query) => $query->where('m.conversation_id', $only))
            ->get(['m.conversation_id', 'm.read_at', 'c.created_by_profile_id', 's.accepted_at', 's.muted_at', 's.ignored_at'])
            ->keyBy(fn (object $row): string => (string) $row->conversation_id);

        if ($memberships->isEmpty()) {
            return collect();
        }

        $lastMessages = $this->lastMessages($memberships->keys()->all());
        $ids = $lastMessages->keys()->all();

        if ($ids === []) {
            return collect();
        }

        $members = DB::table('social_conversation_members')
            ->whereIn('conversation_id', $ids)
            ->where('profile_id', '!=', $me)
            ->get(['conversation_id', 'profile_id'])
            ->groupBy(fn (object $row): string => (string) $row->conversation_id)
            ->map(fn (Collection $rows): array => $rows->map(fn (object $row): string => (string) $row->profile_id)->all());

        // A paused or closed member is left out, so a conversation with only them in it is hidden.
        $profiles = Profile::query()->with('user')->where('lifecycle_state', 'active')
            ->whereIn('id', $members->flatten()->unique()->all())
            ->get()->keyBy(fn (Profile $profile): string => (string) $profile->getKey());

        $blocked = $this->blocks->involving($me);
        $access = $this->reachability->accessFrom($memberships->pluck('created_by_profile_id')->map(fn (mixed $id): string => (string) $id)->unique()->values()->all(), $me);
        $unread = $this->unread($me, $ids);
        $repliedIn = DB::table('social_messages')->whereIn('conversation_id', $ids)->where('sender_profile_id', $me)
            ->distinct()->pluck('conversation_id')->map(fn (mixed $id): string => (string) $id)->all();

        return $lastMessages
            ->map(function (Message $last, string $id) use ($me, $memberships, $members, $profiles, $blocked, $access, $unread, $repliedIn): ?ConversationSummary {
                $membership = $memberships->get($id);
                $otherIds = $members->get($id, []);

                if ($membership->ignored_at !== null || $otherIds === [] || array_intersect($otherIds, $blocked) !== []) {
                    return null;
                }

                $others = array_values(array_filter(array_map(fn (string $other): ?Profile => $profiles->get($other), $otherIds)));

                if ($others === []) {
                    return null;
                }

                $creator = (string) $membership->created_by_profile_id;

                return new ConversationSummary(
                    id: $id,
                    others: $others,
                    lastMessage: $last,
                    lastFromViewer: (string) $last->sender_profile_id === $me,
                    unread: (int) ($unread[$id] ?? 0),
                    muted: $membership->muted_at !== null,
                    isRequest: $creator !== $me
                        && $membership->accepted_at === null
                        && ! in_array($id, $repliedIn, true)
                        && ($access[$creator] ?? MessagePreferences::REQUEST) !== MessagePreferences::DIRECT,
                );
            })
            ->filter()
            ->sortByDesc(fn (ConversationSummary $summary): string => (string) $summary->lastMessage->created_at)
            ->values();
    }

    /**
     * The newest message in each conversation, including removed ones so a thread keeps its place.
     *
     * @param  list<string>  $conversationIds
     * @return Collection<string, Message>
     */
    private function lastMessages(array $conversationIds): Collection
    {
        $latest = DB::table('social_messages')
            ->whereIn('conversation_id', $conversationIds)
            ->groupBy('conversation_id')
            ->select('conversation_id', DB::raw('max(created_at) as last_at'));

        return Message::withTrashed()
            ->joinSub($latest, 'latest', function (JoinClause $join): void {
                $join->on('latest.conversation_id', '=', 'social_messages.conversation_id')
                    ->on('latest.last_at', '=', 'social_messages.created_at');
            })
            ->orderByDesc('social_messages.created_at')
            ->limit(self::SCAN_LIMIT)
            ->get(['social_messages.*'])
            ->reverse()
            ->keyBy(fn (Message $message): string => (string) $message->conversation_id);
    }

    /**
     * @param  list<string>  $conversationIds
     * @return array<string, int>
     */
    private function unread(string $me, array $conversationIds): array
    {
        return DB::table('social_messages as msg')
            ->join('social_conversation_members as m', function (JoinClause $join) use ($me): void {
                $join->on('m.conversation_id', '=', 'msg.conversation_id')->where('m.profile_id', '=', $me);
            })
            ->whereIn('msg.conversation_id', $conversationIds)
            ->where('msg.sender_profile_id', '!=', $me)
            ->whereNull('msg.deleted_at')
            ->where(fn ($query) => $query->whereNull('m.read_at')->orWhereColumn('msg.created_at', '>', 'm.read_at'))
            ->groupBy('msg.conversation_id')
            ->select('msg.conversation_id', DB::raw('count(*) as unread'))
            ->pluck('unread', 'conversation_id')
            ->mapWithKeys(fn (mixed $count, mixed $id): array => [(string) $id => (int) $count])
            ->all();
    }
}
