<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberDirectory;
use App\Support\MemberProfileAccess;
use Coven\Social\Messaging\Circle;
use Coven\Social\Messaging\Presenter;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Choose who to write to: your circle first, or search by name or @handle. */
final class NewMessage extends Component
{
    private const SUGGESTIONS = 12;

    #[Url(as: 'q', except: '')]
    public string $query = '';

    public function render(Circle $circle): View
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        $results = MemberDirectory::search($viewer, $this->query, 15);

        $people = $results !== null
            ? collect($results->items())
            : MemberProfileAccess::visibleProfiles($viewer)->with('user')
                ->whereIn('id', $circle->members((string) $viewer->getKey()))
                ->orderBy('handle')->limit(self::SUGGESTIONS)->get();

        return view('coven::livewire.new-message', [
            'searched' => $results !== null,
            'tooLong' => MemberDirectory::isTooLong($this->query),
            'people' => $people
                ->reject(fn (Profile $profile): bool => $profile->is($viewer))
                ->map(fn (Profile $profile): array => [
                    ...Presenter::person($profile),
                    'writeUrl' => route('coven.messages.new.to', ['handle' => $profile->handle]),
                ])->values(),
        ])->layout('coven::layouts.app', ['title' => __('New message')]);
    }
}
