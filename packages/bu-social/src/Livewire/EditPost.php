<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The page for changing one of your own posts. The writing itself is the composer, in edit mode. */
final class EditPost extends Component
{
    #[Locked]
    public string $post;

    public function mount(string $post, GetProfile $profiles): void
    {
        abort_unless(Str::isUuid($post), 404);

        // Only the author gets this far; the composer looks the post up among their own again.
        Publication::query()->where('kind', 'post')->where('author_profile_id', $profiles->forUser((int) auth()->id())->getKey())->findOrFail($post);
        $this->post = $post;
    }

    public function render(): View
    {
        return view('bu::livewire.edit-post')->layout('bu::layouts.app', ['title' => __('Edit post')]);
    }
}
