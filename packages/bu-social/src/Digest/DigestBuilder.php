<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use App\Models\GroupDiscussion;
use App\Support\StarterGroupAccess;
use bu\Social\Feed\VisiblePosts;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Directory;
use bu\Social\Safety\Mutes;
use bu\Social\Support\Markup;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Reads what a member would have seen on Home over the period, and nothing more: posts come
 * through VisiblePosts, new members through Directory and groups through StarterGroupAccess,
 * the same rules the feed uses, with the member's mutes and blocks applied.
 */
final readonly class DigestBuilder
{
    public function __construct(
        private DigestSettings $settings,
        private VisiblePosts $posts,
        private Closeness $closeness,
        private Directory $directory,
        private Mutes $mutes,
        private Markup $markup,
    ) {}

    public function for(Profile $recipient, CarbonImmutable $until): Digest
    {
        $until = $until->setTimezone((string) config('app.timezone'));
        $frequency = $this->settings->cadence();
        $since = $frequency->since($until);

        return new Digest(
            $frequency,
            $this->settings->show_posts ? $this->posts($recipient, $since, $until) : null,
            $this->settings->show_new_members ? $this->newMembers($recipient, $since) : null,
            $this->settings->show_groups ? $this->groups($recipient, $since, $until) : null,
        );
    }

    /**
     * The most talked about posts by people in the member's Circle or friends. The order uses
     * how much each post was answered, but that is never passed on.
     *
     * @return list<array{author: string, excerpt: string}>
     */
    private function posts(Profile $recipient, CarbonImmutable $since, CarbonImmutable $until): array
    {
        $recipientId = (string) $recipient->getKey();
        $people = array_values(array_unique([...$this->closeness->circleMemberIds($recipientId), ...$this->closeness->friendIds($recipientId)]));
        $answers = DB::table('social_engagements')->selectRaw('count(*)')
            ->where('target_type', 'publication')->whereColumn('target_id', 'social_publications.id');

        return $this->posts->anywhere($recipient)
            ->whereIn('author_profile_id', $people)
            ->whereNotIn('author_profile_id', $this->mutes->profileIds($recipient))
            ->whereBetween('published_at', [$since, $until])
            ->orderByDesc($answers)
            ->orderByDesc('published_at')
            ->limit((int) config('bu.digest.posts'))
            ->with('author.user')
            ->get()
            ->map(fn ($post): array => [
                'author' => (string) ($post->author->user?->getAttribute('name') ?: $post->author->handle),
                'excerpt' => Str::limit($this->markup->plain((string) $post->body), (int) config('bu.digest.excerpt_length'), '…'),
            ])->all();
    }

    /** @return list<string> */
    private function newMembers(Profile $recipient, CarbonImmutable $since): array
    {
        return $this->directory->newMembers($recipient, $since, (int) config('bu.digest.new_members'))
            ->map(fn (Profile $profile): string => (string) ($profile->user?->getAttribute('name') ?: $profile->handle))->all();
    }

    /**
     * Groups the member is in, other than ones they muted, where someone they can see started a conversation.
     *
     * @return list<string>
     */
    private function groups(Profile $recipient, CarbonImmutable $since, CarbonImmutable $until): array
    {
        $joined = StarterGroupAccess::memberships($recipient)->where('status', 'active')->select('community_id');
        $groups = StarterGroupAccess::groups()->whereIn('id', $joined)->whereNotIn('id', $this->mutes->groupIds($recipient));
        $active = StarterGroupAccess::visibleAuthors(GroupDiscussion::query(), $recipient)
            ->whereBetween('created_at', [$since, $until])
            ->whereNotIn('profile_id', $this->mutes->profileIds($recipient))
            ->select('community_id');

        return $groups->whereIn('id', $active)->orderBy('name')->limit((int) config('bu.digest.groups'))
            ->pluck('name')->map(fn (mixed $name): string => (string) $name)->all();
    }
}
