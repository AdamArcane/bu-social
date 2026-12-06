<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberDirectory;
use Coven\Social\Support\Avatar;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Find people by name or handle. The search itself is the member directory the
 * community pages already use, so both apply the same visibility and block rules.
 */
final class People extends Component
{
    private const PAGE_SIZE = 15;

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

    public function render(): View
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        $results = MemberDirectory::search($viewer, $this->query, $this->limit);

        return view('coven::livewire.people', [
            'searched' => $results !== null,
            'tooLong' => MemberDirectory::isTooLong($this->query),
            'people' => collect($results?->items() ?? [])->map(fn (Profile $profile): array => $this->card($profile, $viewer)),
            'hasMore' => $results?->hasMorePages() ?? false,
        ])->layout('coven::layouts.app', ['title' => __('People')]);
    }

    /** @return array{id: string, name: string, handle: string, bio: ?string, avatar: ?string, url: ?string, isSelf: bool} */
    private function card(Profile $profile, Profile $viewer): array
    {
        $user = $profile->getRelation('user');
        $bio = is_string($profile->bio) ? trim($profile->bio) : '';

        return [
            'id' => (string) $profile->getKey(),
            'name' => $user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'bio' => $bio !== '' ? Str::limit($bio, 140) : null,
            'avatar' => Avatar::url($profile, $user),
            'url' => Route::has('filament.app.pages.member-profile')
                ? route('filament.app.pages.member-profile', ['profileId' => $profile->getKey()])
                : null,
            'isSelf' => $profile->is($viewer),
        ];
    }
}
