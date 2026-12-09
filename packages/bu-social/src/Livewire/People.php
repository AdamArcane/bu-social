<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Onboarding\PeopleSuggestions;
use bu\Social\Privacy\Directory;
use bu\Social\Privacy\Friendships;
use bu\Social\Privacy\PrivacyRefused;
use bu\Social\Support\Avatar;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Find people by name or handle. The search itself is the member directory the
 * community pages already use, so both apply the same visibility and block rules. With nothing
 * typed, the list is the people the member might like to follow, as if it were the default result.
 */
final class People extends Component
{
    private const PAGE_SIZE = 15;

    private const SUGGESTION_COUNT = 10;

    #[Url(as: 'q', except: '')]
    public string $query = '';

    public int $limit = self::PAGE_SIZE;

    public function updatedQuery(): void
    {
        $this->limit = self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    public function acceptFriend(string $profileId, Friendships $friendships): void
    {
        try {
            $friendships->accept($this->viewer(), $this->requester($profileId));
        } catch (PrivacyRefused) {
            // Already answered or withdrawn; re-rendering shows where things stand.
        }
    }

    public function declineFriend(string $profileId, Friendships $friendships): void
    {
        $friendships->decline($this->viewer(), $this->requester($profileId));
    }

    public function render(Directory $directory, Friendships $friendships, PeopleSuggestions $suggestions): View
    {
        $viewer = $this->viewer();
        $results = $directory->search($viewer, $this->query, $this->limit);
        $tooLong = Directory::isTooLong($this->query);
        $suggesting = $results === null && ! $tooLong;
        $profiles = $suggesting ? $suggestions->for($viewer, self::SUGGESTION_COUNT) : collect($results?->items() ?? []);

        return view('bu::livewire.people', [
            'requests' => $friendships->incoming($viewer)->map(fn (Profile $profile): array => $this->card($profile, $viewer, $directory)),
            'searched' => $results !== null,
            'tooLong' => $tooLong,
            'suggesting' => $suggesting,
            'people' => $profiles->map(fn (Profile $profile): array => $this->card($profile, $viewer, $directory)),
            'hasMore' => $results?->hasMorePages() ?? false,
        ])->layout('bu::layouts.app', ['title' => __('People')]);
    }

    /** @return array{id: string, name: string, handle: string, bio: ?string, avatar: ?string, url: ?string, isSelf: bool, isNew: bool} */
    private function card(Profile $profile, Profile $viewer, Directory $directory): array
    {
        $user = $profile->getRelation('user');
        $canSeeDetails = $directory->canSeeDetails($viewer, $profile);
        $bio = is_string($profile->bio) && $canSeeDetails ? trim($profile->bio) : '';

        return [
            'id' => (string) $profile->getKey(),
            'name' => $user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'bio' => $bio !== '' ? Str::limit($bio, 140) : null,
            'avatar' => Avatar::url($profile, $user),
            'url' => route('bu.profile', ['handle' => $profile->handle]),
            'isSelf' => $profile->is($viewer),
            'isNew' => ! $profile->is($viewer) && $canSeeDetails && $directory->isNew($profile, now()->subDays((int) config('bu.welcome.window_days'))),
        ];
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }

    private function requester(string $profileId): Profile
    {
        $profile = Str::isUuid($profileId) ? Profile::query()->find($profileId) : null;
        abort_if($profile === null, 404);

        return $profile;
    }
}
