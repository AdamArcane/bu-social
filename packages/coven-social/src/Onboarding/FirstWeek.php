<?php

declare(strict_types=1);

namespace Coven\Social\Onboarding;

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Support\StarterGroupAccess;
use Coven\Social\Support\Navigation;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * The "first week" card on Home: three small things that help a new member feel at home.
 * It shows for a short while after the welcome flow, until every step is done or the
 * member dismisses it.
 */
final class FirstWeek
{
    /**
     * @return list<array{key: string, label: string, hint: string, done: bool, url: ?string, compose: bool}>|null
     */
    public function for(Authenticatable $user, Profile $profile): ?array
    {
        $completed = $user->getAttribute('onboarding_completed_at');

        if (! $completed instanceof Carbon || $completed->lt(now()->subDays((int) config('coven.onboarding.first_week_days', 14)))) {
            return null;
        }

        $state = MemberOnboarding::query()->where('user_id', $user->getAuthIdentifier())->first();

        if ($state?->first_week_dismissed_at !== null) {
            return null;
        }

        $steps = [];
        $introductions = StarterGroupAccess::groups()->where('slug', (string) config('coven.onboarding.introductions_group'))->first();

        if ($introductions !== null) {
            $steps[] = [
                'key' => 'hello',
                'label' => __('Say hello in :group', ['group' => $introductions->name]),
                'hint' => __('One line is plenty. People here love a new face.'),
                'done' => $this->hasSpokenIn($profile, (string) $introductions->getKey()),
                'url' => route('coven.groups.show', ['group' => $introductions->slug]),
                'compose' => false,
            ];
        }

        $steps[] = [
            'key' => 'bio',
            'label' => __('Add a line about you'),
            'hint' => __('It helps people know who they are talking to.'),
            'done' => is_string($profile->bio) && trim($profile->bio) !== '',
            'url' => Navigation::settingsUrl() ?? Navigation::ownProfileUrl(),
            'compose' => false,
        ];

        $steps[] = [
            'key' => 'post',
            'label' => __('Share your first post'),
            'hint' => __('How your week is going, or something that helped.'),
            'done' => Publication::query()->where('author_profile_id', $profile->getKey())->where('state', 'published')->exists(),
            'url' => null,
            'compose' => true,
        ];

        if (collect($steps)->every(fn (array $step): bool => $step['done'])) {
            return null;
        }

        return $steps;
    }

    public function dismiss(Authenticatable $user): void
    {
        MemberOnboarding::for((int) $user->getAuthIdentifier())->update(['first_week_dismissed_at' => now()]);
    }

    private function hasSpokenIn(Profile $profile, string $communityId): bool
    {
        return StarterGroupReply::query()->where('community_id', $communityId)->where('profile_id', $profile->getKey())->exists()
            || GroupDiscussion::query()->where('community_id', $communityId)->where('profile_id', $profile->getKey())->exists();
    }
}
