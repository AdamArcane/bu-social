<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Directory;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacyRefused;
use bu\Social\Privacy\PrivacySettings;
use bu\Social\Support\Avatar;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * One place for who sees what: the Circle, who sees your profile, who can find you in search,
 * and where new posts start.
 * Choices save as soon as they are made.
 */
final class Privacy extends Component
{
    public string $profileLevel = '';

    public string $postDefault = '';

    public string $searchLevel = '';

    public string $find = '';

    public ?string $saved = null;

    public ?string $notice = null;

    public function mount(PrivacySettings $settings): void
    {
        $viewer = $this->viewer();
        $this->profileLevel = $settings->profileLevel($viewer)->value;
        $this->postDefault = $settings->postDefault($viewer)->value;
        $this->searchLevel = $settings->searchLevel($viewer)->value;
    }

    public function updatedProfileLevel(PrivacySettings $settings): void
    {
        $level = $this->choice($this->profileLevel, Level::forSettings());
        $settings->setProfileLevel($this->viewer(), $level);
        $this->profileLevel = $level->value;
        $this->saved = 'profile';
    }

    public function updatedPostDefault(PrivacySettings $settings): void
    {
        $level = $this->choice($this->postDefault, Level::forPosts());
        $settings->setPostDefault($this->viewer(), $level);
        $this->postDefault = $level->value;
        $this->saved = 'posts';
    }

    public function updatedSearchLevel(PrivacySettings $settings): void
    {
        $level = $this->choice($this->searchLevel, Level::forSearch());
        $settings->setSearchLevel($this->viewer(), $level);
        $this->searchLevel = $level->value;
        $this->saved = 'search';
    }

    public function addToCircle(string $profileId, Circle $circle): void
    {
        $this->notice = null;

        try {
            $circle->add($this->viewer(), $this->person($profileId));
            $this->find = '';
        } catch (PrivacyRefused $refused) {
            $this->notice = $refused->getMessage();
        }
    }

    public function removeFromCircle(string $profileId, Circle $circle): void
    {
        $this->notice = null;

        // By id alone, so someone who has since blocked you can still be taken out.
        $member = Str::isUuid($profileId) ? Profile::query()->find($profileId) : null;
        abort_if($member === null, 404);

        $circle->remove($this->viewer(), $member);
    }

    public function render(Closeness $closeness, Directory $directory): View
    {
        $viewer = $this->viewer();
        $viewerId = (string) $viewer->getKey();
        $members = $closeness->circleMemberIds($viewerId);
        $friends = $closeness->friendIds($viewerId);

        $circle = Profile::query()->with('user')->whereKey($members)->orderBy('handle')->get();
        $results = Str::length(trim($this->find)) < 1 ? collect() : collect($directory->search($viewer, $this->find, 6)?->items() ?? [])
            ->reject(fn (Profile $profile): bool => $profile->is($viewer) || in_array((string) $profile->getKey(), $members, true));

        // Before anything is typed, offer friends who are not in the Circle yet.
        $suggestions = trim($this->find) !== '' ? collect() : Profile::query()->with('user')
            ->whereKey(array_values(array_diff($friends, $members, $closeness->blockedIds($viewerId))))
            ->where('lifecycle_state', 'active')->orderBy('handle')->limit(6)->get();

        return view('bu::livewire.privacy', [
            'circle' => $circle->map(fn (Profile $profile): array => $this->personCard($profile)),
            'results' => $results->map(fn (Profile $profile): array => $this->personCard($profile))->values(),
            'suggestions' => $suggestions->map(fn (Profile $profile): array => $this->personCard($profile)),
            'limit' => Circle::limit(),
            'full' => count($members) >= Circle::limit(),
            'counts' => [
                Level::Circle->value => count($members),
                Level::Friends->value => count(array_unique([...$members, ...$friends])),
            ],
            'profileLevels' => Level::forSettings(),
            'searchLevels' => Level::forSearch(),
            'postLevels' => Level::forPosts(),
        ])->layout('bu::layouts.app', ['title' => __('Privacy')]);
    }

    /** @param list<Level> $allowed */
    private function choice(string $value, array $allowed): Level
    {
        $level = Level::tryFrom($value);
        abort_unless($level !== null && in_array($level, $allowed, true), 422);

        return $level;
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }

    private function person(string $profileId): Profile
    {
        $profile = Str::isUuid($profileId) ? app(Directory::class)->findable($this->viewer())->find($profileId) : null;
        abort_if($profile === null, 404);

        return $profile;
    }

    /** @return array{id: string, name: string, handle: string, avatar: ?string, url: string} */
    private function personCard(Profile $profile): array
    {
        $user = $profile->getRelation('user');

        return [
            'id' => (string) $profile->getKey(),
            'name' => (string) ($user?->getAttribute('name') ?: $profile->handle),
            'handle' => (string) $profile->handle,
            'avatar' => Avatar::url($profile, $user),
            'url' => route('bu.profile', ['handle' => $profile->handle]),
        ];
    }
}
