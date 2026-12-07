<?php

declare(strict_types=1);

namespace bu\Social\Safety;

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use bu\Social\Accounts\AccountRestrictions;
use bu\Social\Accounts\Restriction;
use bu\Social\Accounts\RestrictionTerms;
use bu\Social\Feed\PostRemovals;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * What a moderator can do with a report. Every decision is written to BU_report_actions,
 * and acting on one report settles every open report about the same thing.
 */
final class Moderation
{
    public const ACTIONS = ['dismiss', 'remove', 'suspend', 'ban'];

    public function __construct(private PostRemovals $posts, private AccountRestrictions $accounts) {}

    /**
     * $reason is what the author of a removed post is told; $note stays private to the record. Suspending
     * or banning needs $terms: the reasons and, for a suspension, the day it ends.
     */
    public function decide(Authenticatable $moderator, Report $report, string $action, ?string $note = null, ?string $reason = null, ?RestrictionTerms $terms = null): void
    {
        abort_unless(Moderators::allows($moderator), 403);

        $this->settle($moderator, $report, $action, $note, $reason, $terms);
    }

    /**
     * A group moderator settling a report about something said in their own group. The caller has
     * already checked the report belongs to that group; suspending is never available here.
     */
    public function decideInGroup(Authenticatable $moderator, Report $report, string $action, ?string $note = null): void
    {
        abort_unless(in_array($report->target_type, ['discussion', 'reply'], true) && ! in_array($action, ['suspend', 'ban'], true), 422);

        $this->settle($moderator, $report, $action, $note);
    }

    private function settle(Authenticatable $moderator, Report $report, string $action, ?string $note, ?string $reason = null, ?RestrictionTerms $terms = null): void
    {
        abort_unless(in_array($action, self::ACTIONS, true), 422);
        abort_if($action === 'remove' && ! $this->canRemove($report), 422);
        $restricts = in_array($action, ['suspend', 'ban'], true);
        abort_if($restricts && ($report->target_author_profile_id === null || $terms === null), 422);
        abort_if($restricts && $terms?->kind !== ($action === 'ban' ? Restriction::BAN : Restriction::SUSPENSION), 422);

        DB::transaction(function () use ($moderator, $report, $action, $note, $reason, $terms): void {
            match ($action) {
                'remove' => $this->remove($moderator, $report, $reason),
                'suspend', 'ban' => $this->accounts->restrict($moderator, Profile::query()->findOrFail($report->target_author_profile_id), $terms),
                'dismiss' => null,
            };

            $related = Report::query()
                ->where('target_type', $report->target_type)
                ->where('target_id', $report->target_id)
                ->where('state', 'open')
                ->lockForUpdate()
                ->get();

            foreach ($related->push($report)->unique('id') as $settled) {
                $settled->update(['state' => $action === 'dismiss' ? 'dismissed' : 'resolved']);
                ReportAction::query()->create([
                    'report_id' => $settled->getKey(),
                    'actor_user_id' => $moderator->getAuthIdentifier(),
                    'action' => $action,
                    'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                ]);
            }
        });
    }

    public function canRemove(Report $report): bool
    {
        return in_array($report->target_type, ['post', 'discussion', 'reply', 'message'], true);
    }

    /** Whether the reported thing still exists, for the queue to say so. */
    public function targetExists(Report $report): bool
    {
        return match ($report->target_type) {
            'post' => Publication::query()->whereKey($report->target_id)->exists(),
            'discussion' => GroupDiscussion::query()->whereKey($report->target_id)->exists(),
            'reply' => StarterGroupReply::query()->whereKey($report->target_id)->exists(),
            'message' => Message::query()->whereKey($report->target_id)->exists(),
            default => Profile::query()->whereKey($report->target_id)->exists(),
        };
    }

    /** The reported message's text, read at the moment a moderator looks rather than copied. */
    public function messageBody(Report $report): ?string
    {
        if ($report->target_type !== 'message') {
            return null;
        }

        return Message::withTrashed()->find($report->target_id)?->displayBody();
    }

    /**
     * Posts and messages are soft-deleted upstream; group discussions and replies have no
     * soft delete, so they go, and the report's snapshot keeps what they said.
     */
    private function remove(Authenticatable $moderator, Report $report, ?string $reason): void
    {
        match ($report->target_type) {
            'post' => ($post = Publication::query()->whereKey($report->target_id)->first()) === null ? null : $this->posts->takeDown($moderator, $post, $reason),
            'discussion' => GroupDiscussion::query()->whereKey($report->target_id)->first()?->delete(),
            'reply' => StarterGroupReply::query()->whereKey($report->target_id)->first()?->delete(),
            'message' => Message::query()->whereKey($report->target_id)->first()?->delete(),
        };
    }
}
