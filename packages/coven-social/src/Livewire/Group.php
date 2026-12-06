<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\StarterGroupActions;
use Coven\Social\Encouragement\ReplyWish;
use Coven\Social\Encouragement\ReplyWishes;
use Coven\Social\Safety\Mute;
use Coven\Social\Safety\Mutes;
use Coven\Social\Support\GroupStyle;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** One group: its welcome thread and discussions, and starting a new one. */
final class Group extends Component
{
    private const PAGE_SIZE = 15;

    #[Locked]
    public string $group;

    public string $draftTitle = '';

    public string $draftBody = '';

    public ?string $draftWish = null;

    public string $reply = '';

    public int $limit = self::PAGE_SIZE;

    public function mount(string $group, StarterGroupActions $groups): void
    {
        $this->group = $groups->group($group)->slug;
    }

    public function join(StarterGroupActions $groups): void
    {
        $groups->join($this->viewer(), $this->group);
    }

    public function leave(StarterGroupActions $groups): void
    {
        $groups->leave($this->viewer(), $this->group);
    }

    public function startDiscussion(StarterGroupActions $groups, ReplyWishes $wishes): void
    {
        $this->draftTitle = trim($this->draftTitle);
        $this->draftBody = trim($this->draftBody);
        $data = $this->validate([
            'draftTitle' => ['required', 'string', 'max:120'],
            'draftBody' => ['required', 'string', 'max:5000'],
            'draftWish' => ['nullable', Rule::enum(ReplyWish::class)],
        ], [], ['draftTitle' => 'title', 'draftBody' => 'post']);

        $post = $groups->startDiscussion($this->viewer(), $this->group, ['title' => $data['draftTitle'], 'body' => $data['draftBody']]);
        $wishes->set(ReplyWishes::DISCUSSION, (string) $post->getKey(), ReplyWish::tryFromInput($data['draftWish'] ?? null));

        $this->redirectRoute('coven.groups.discussion', ['group' => $this->group, 'discussion' => $post->getKey()], navigate: true);
    }

    public function postReply(StarterGroupActions $groups): void
    {
        $this->reply = trim($this->reply);
        $data = $this->validate(['reply' => ['required', 'string', 'max:2000']]);

        $groups->reply($this->viewer(), $this->group, null, $data['reply']);

        $this->reset('reply');
    }

    public function loadMore(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    #[On('coven-safety-changed')]
    public function safetyChanged(): void
    {
        // Re-rendering re-reads mutes and blocks.
    }

    public function render(StarterGroupActions $groups, ReplyWishes $wishes): View
    {
        $viewer = $this->viewer();
        $group = $groups->group($this->group);
        $membership = $groups->membership($viewer, $group);
        $isMember = $membership?->status === 'active';

        $discussions = $isMember ? $groups->discussions($viewer, $group, $this->limit) : null;
        $replies = $isMember ? $groups->replies($viewer, $group, null) : collect();
        $authorIds = $replies->pluck('profile_id')->merge($discussions?->getCollection()->pluck('profile_id') ?? []);

        return view('coven::livewire.group', [
            'model' => $group,
            'style' => GroupStyle::for($group->slug),
            'isMember' => $isMember,
            'hasOtherStatus' => $membership !== null && ! $isMember,
            'canLeave' => $isMember && $membership->role !== 'owner',
            'welcome' => $groups->welcome($group),
            'discussions' => $discussions,
            'replies' => $replies,
            'viewableAuthors' => $groups->viewableAuthors($viewer, $authorIds),
            'viewerId' => $viewer->getKey(),
            'mutedInFeed' => app(Mutes::class)->isMuted($viewer, Mute::GROUP, (string) $group->getKey()),
            'wishes' => $discussions === null ? [] : $wishes->for(ReplyWishes::DISCUSSION, $discussions->getCollection()->modelKeys()),
        ])->layout('coven::layouts.app', ['title' => $group->name]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
