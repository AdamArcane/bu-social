<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Privacy\Directory;
use bu\Social\Search\GroupSearch;
use bu\Social\Support\Avatar;
use bu\Social\Support\GroupStyle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The shell's search: people and groups, a few of each. People come from the same directory as
 * the People page, so blocks and suspensions apply; groups from GroupSearch, so private groups
 * stay hidden. Nothing is counted, ranked by behaviour, or remembered.
 */
final class Search extends Component
{
    public const MIN_LENGTH = 2;

    private const LIMIT = 5;

    /** rail (desktop sidebar, results float) or sheet (inside More, results flow) */
    #[Locked]
    public string $variant = 'rail';

    public string $query = '';

    public function render(Directory $directory, GroupSearch $groups): View
    {
        $term = ltrim(trim($this->query), '@');
        $searched = Str::length($term) >= self::MIN_LENGTH && ! Directory::isTooLong($this->query);
        $people = collect();
        $morePeople = false;
        $found = collect();

        if ($searched) {
            $viewer = app(GetProfile::class)->forUser((int) auth()->id());
            $results = $directory->search($viewer, $this->query, self::LIMIT);
            $people = collect($results?->items() ?? [])->map(fn (Profile $profile): array => $this->person($profile));
            $morePeople = $results?->hasMorePages() ?? false;

            // A leading "@" means a handle, which no group has.
            if (! str_starts_with(trim($this->query), '@')) {
                $found = $groups->find($viewer, auth()->user(), $term, self::LIMIT)->map(fn (Community $group): array => $this->group($group));
            }
        }

        return view('bu::livewire.search', [
            'searched' => $searched,
            'people' => $people,
            'morePeople' => $morePeople,
            'groups' => $found,
        ]);
    }

    /** @return array{name: string, handle: string, avatar: ?string, url: string} */
    private function person(Profile $profile): array
    {
        $user = $profile->getRelation('user');

        return [
            'name' => $user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'avatar' => Avatar::url($profile, $user),
            'url' => route('bu.profile', ['handle' => $profile->handle]),
        ];
    }

    /** @return array{name: string, private: bool, style: array<string, mixed>, url: string} */
    private function group(Community $group): array
    {
        return [
            'name' => $group->name,
            'private' => $group->visibility !== 'public',
            'style' => GroupStyle::for($group->slug, $group->getAttribute('icon_path')),
            'url' => route('bu.groups.show', ['group' => $group->slug]),
        ];
    }
}
