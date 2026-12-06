<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\StarterGroupActions;
use Coven\Social\Support\GroupStyle;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** A discussion in a group, its replies, and the author's edit and delete. */
final class Discussion extends Component
{
    #[Locked]
    public string $group;

    #[Locked]
    public string $discussion;

    public string $reply = '';

    public string $draftTitle = '';

    public string $draftBody = '';

    public bool $editing = false;

    public function mount(string $group, string $discussion, StarterGroupActions $groups): void
    {
        $this->group = $groups->group($group)->slug;
        $this->discussion = $discussion;
        $this->ensureMember($groups);
    }

    public function postReply(StarterGroupActions $groups): void
    {
        $this->reply = trim($this->reply);
        $data = $this->validate(['reply' => ['required', 'string', 'max:2000']]);

        $groups->reply($this->viewer(), $this->group, $this->discussion, $data['reply']);

        $this->reset('reply');
    }

    public function edit(StarterGroupActions $groups): void
    {
        $post = $groups->ownedDiscussion($this->viewer(), $this->group, $this->discussion);
        $this->draftTitle = $post->title;
        $this->draftBody = $post->body;
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->reset('editing', 'draftTitle', 'draftBody');
        $this->resetValidation(['draftTitle', 'draftBody']);
    }

    public function save(StarterGroupActions $groups): void
    {
        $this->draftTitle = trim($this->draftTitle);
        $this->draftBody = trim($this->draftBody);
        $data = $this->validate([
            'draftTitle' => ['required', 'string', 'max:120'],
            'draftBody' => ['required', 'string', 'max:5000'],
        ], [], ['draftTitle' => 'title', 'draftBody' => 'post']);

        $groups->updateDiscussion($this->viewer(), $this->group, $this->discussion, ['title' => $data['draftTitle'], 'body' => $data['draftBody']]);

        $this->cancelEdit();
    }

    public function delete(StarterGroupActions $groups): void
    {
        $groups->deleteDiscussion($this->viewer(), $this->group, $this->discussion);

        $this->redirectRoute('coven.groups.show', ['group' => $this->group], navigate: true);
    }

    /** After blocking its author the discussion is hidden from you; go back to the group. */
    #[On('coven-safety-changed')]
    public function safetyChanged(StarterGroupActions $groups): void
    {
        try {
            $groups->findDiscussion($this->ensureMember($groups), $this->viewer(), $this->discussion);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->redirectRoute('coven.groups.show', ['group' => $this->group], navigate: true);
        }
    }

    public function render(StarterGroupActions $groups): View
    {
        $viewer = $this->viewer();
        $group = $this->ensureMember($groups);
        $post = $groups->findDiscussion($group, $viewer, $this->discussion);
        $replies = $groups->replies($viewer, $group, $post);

        return view('coven::livewire.discussion', [
            'model' => $group,
            'style' => GroupStyle::for($group->slug),
            'post' => $post,
            'ownsPost' => $post->profile_id === $viewer->getKey(),
            'replies' => $replies,
            'viewableAuthors' => $groups->viewableAuthors($viewer, $replies->pluck('profile_id')->push($post->profile_id)),
            'viewerId' => $viewer->getKey(),
        ])->layout('coven::layouts.app', ['title' => $post->title]);
    }

    private function ensureMember(StarterGroupActions $groups): Community
    {
        $group = $groups->group($this->group);
        abort_unless($groups->membership($this->viewer(), $group)?->status === 'active', 404);

        return $group;
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
