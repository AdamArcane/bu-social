<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Support\StarterGroupAccess;
use Coven\Social\Feed\MixedTimeline;
use Coven\Social\Privacy\Directory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Filing a report. One queue for everything a member can report: posts, group discussions and
 * replies, profiles and messages. The reporter is never shown to the person reported.
 *
 * "I'm worried about this person" is urgent: it goes to the top of the queue and emails the
 * people who moderate. Nothing is scanned automatically; every report comes from a person.
 */
final readonly class Reports
{
    public const TARGETS = ['post', 'discussion', 'reply', 'profile', 'message'];

    public const REASONS = ['unkind', 'hate', 'spam', 'sexual', 'worried', 'other'];

    public function __construct(private MixedTimeline $timeline, private Directory $directory) {}

    /** @return array<string, array{label: string, hint: string}> */
    public static function reasons(): array
    {
        return [
            'unkind' => ['label' => __('Unkind, bullying or harassing'), 'hint' => __('Aimed at someone, or making this place feel unsafe.')],
            'hate' => ['label' => __('Hateful'), 'hint' => __('Attacks people for who they are.')],
            'worried' => ['label' => __('I’m worried about this person'), 'hint' => __('They may be struggling or at risk. We will look as soon as we can.')],
            'spam' => ['label' => __('Spam or a scam'), 'hint' => __('Selling, recruiting, fake accounts or suspicious links.')],
            'sexual' => ['label' => __('Sexual content'), 'hint' => __('Nothing sexual belongs here.')],
            'other' => ['label' => __('Something else'), 'hint' => __('Tell us a little about it below.')],
        ];
    }

    /**
     * Report something the reporter can see. Returns null when they already have an open
     * report on it, so a second tap is absorbed quietly.
     */
    public function report(Profile $reporter, string $targetType, string $targetId, string $reason, ?string $details = null): ?Report
    {
        abort_unless(in_array($targetType, ['post', 'discussion', 'reply', 'profile'], true), 404);
        [$authorId, $snapshot] = $this->resolve($reporter, $targetType, $targetId);
        abort_if($authorId === (string) $reporter->getKey(), 403);

        return $this->file($reporter, $targetType, $targetId, $authorId, $reason, $details, $snapshot);
    }

    /**
     * File a report whose target the caller has already checked the reporter may see
     * (messaging guards conversation membership itself).
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function file(Profile $reporter, string $targetType, string $targetId, ?string $authorId, string $reason, ?string $details = null, array $snapshot = []): ?Report
    {
        abort_unless(in_array($targetType, self::TARGETS, true) && in_array($reason, self::REASONS, true), 422);
        $details = $details === null ? null : Str::limit(trim($details), 2000, '');

        $report = DB::transaction(function () use ($reporter, $targetType, $targetId, $authorId, $reason, $details, $snapshot): ?Report {
            $open = Report::query()->where([
                'reporter_profile_id' => $reporter->getKey(),
                'target_type' => $targetType,
                'target_id' => $targetId,
                'state' => 'open',
            ])->lockForUpdate()->first();

            if ($open !== null) {
                return null;
            }

            return Report::query()->create([
                'reporter_profile_id' => $reporter->getKey(),
                'target_type' => $targetType,
                'target_id' => $targetId,
                'target_author_profile_id' => $authorId,
                'reason' => $reason,
                'details' => $details !== '' ? $details : null,
                'snapshot' => $snapshot,
                'priority' => $reason === 'worried' ? 'urgent' : 'normal',
                'state' => 'open',
            ]);
        });

        if ($report?->isUrgent()) {
            $recipients = Moderators::recipients();

            if ($recipients !== []) {
                Notification::route('mail', $recipients)->notify(new UrgentReportNotification($report));
            }
        }

        return $report;
    }

    /**
     * The reported item's author and a copy of what it said, so moderators see what was
     * reported even if it is later edited or deleted.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function resolve(Profile $reporter, string $type, string $id): array
    {
        return match ($type) {
            'post' => $this->post($reporter, $id),
            'discussion' => $this->discussion($reporter, $id),
            'reply' => $this->reply($reporter, $id),
            'profile' => $this->profile($reporter, $id),
        };
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function post(Profile $reporter, string $id): array
    {
        abort_if($this->timeline->post($reporter, $id) === null, 404);
        $post = Publication::query()->with('author')->findOrFail($id);

        return [(string) $post->author_profile_id, [
            'author' => $post->author?->handle,
            'title' => $post->title,
            'body' => Str::limit((string) $post->body, 2000),
        ]];
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function discussion(Profile $reporter, string $id): array
    {
        abort_unless(ctype_digit($id), 404);
        $discussion = StarterGroupAccess::visibleAuthors(GroupDiscussion::query(), $reporter)->with(['profile', 'community'])->findOrFail($id);
        $this->guardMember($reporter, (string) $discussion->community_id);

        return [(string) $discussion->profile_id, [
            'author' => $discussion->profile?->handle,
            'group' => $discussion->community?->slug,
            'title' => $discussion->title,
            'body' => Str::limit((string) $discussion->body, 2000),
        ]];
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function reply(Profile $reporter, string $id): array
    {
        abort_unless(ctype_digit($id), 404);
        $reply = StarterGroupAccess::visibleAuthors(StarterGroupReply::query(), $reporter)->with('profile')->findOrFail($id);
        $this->guardMember($reporter, (string) $reply->community_id);

        return [(string) $reply->profile_id, [
            'author' => $reply->profile?->handle,
            'group' => StarterGroupAccess::groups()->whereKey($reply->community_id)->value('slug'),
            'discussion' => $reply->group_discussion_id,
            'body' => Str::limit((string) $reply->body, 2000),
        ]];
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function profile(Profile $reporter, string $id): array
    {
        abort_unless(Str::isUuid($id), 404);
        $profile = $this->directory->findable($reporter)->with('user')->findOrFail($id);

        return [(string) $profile->getKey(), [
            'author' => $profile->handle,
            'name' => $profile->user?->getAttribute('name'),
            'bio' => Str::limit((string) $profile->bio, 2000),
        ]];
    }

    private function guardMember(Profile $reporter, string $communityId): void
    {
        abort_unless(
            StarterGroupAccess::memberships($reporter)->where('community_id', $communityId)->where('status', 'active')->exists(),
            404,
        );
    }
}
