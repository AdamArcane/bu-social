<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberDirectory;
use App\Support\MemberProfileAccess;
use Coven\Social\Messaging\Messenger;
use Coven\Social\Messaging\SuggestedContacts;
use Coven\Social\Messaging\Presenter;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Choose who to write to: people you know first, or search by name or @handle. Only people you can write to appear. */
final class NewMessage extends Component
{
    private const SUGGESTIONS = 12;

    #[Url(as: 'q', except: '')]
    public string $query = '';

    public function render(SuggestedContacts $suggested, Messenger $messenger): View
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        $results = MemberDirectory::search($viewer, $this->query, 15);

        $people = $results !== null
            ? collect($results->items())
            : MemberProfileAccess::visibleProfiles($viewer)->with('user')
                ->whereIn('id', $suggested->members((string) $viewer->getKey()))
                ->orderBy('handle')->limit(self::SUGGESTIONS)->get();

        return view('coven::livewire.new-message', [
            'searched' => $results !== null,
            'tooLong' => MemberDirectory::isTooLong($this->query),
            'people' => $people
                // Leaves out people who only take messages from their own circle.
                ->filter(fn (Profile $profile): bool => $messenger->canMessage($viewer, $profile))
                ->map(fn (Profile $profile): array => [
                    ...Presenter::person($profile),
                    'writeUrl' => route('coven.messages.new.to', ['handle' => $profile->handle]),
                ])->values(),
        ])->layout('coven::layouts.app', ['title' => __('New message')]);
    }
}
