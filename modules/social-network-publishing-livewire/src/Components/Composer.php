<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Publishing\Livewire\Components;

use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Livewire\Component;

class Composer extends Component
{
    public string $title = '';

    public string $body = '';

    public string $kind = 'post';

    public string $audience = 'public';

    public string $message = '';

    public function save(GetProfile $get, CreatePublication $create): void
    {
        $this->validatePublication();
        $create->handle($get->forUser($this->userId()), $this->attributes());
        $this->reset('title', 'body', 'kind', 'audience');
        $this->message = 'Draft saved.';
        $this->dispatch('publication-saved');
    }

    public function publish(GetProfile $get, CreatePublication $create, PublishPublication $publish): void
    {
        $this->validatePublication();
        $author = $get->forUser($this->userId());
        $publication = $create->handle($author, $this->attributes());
        $publish->handle($author, $publication);
        $this->reset('title', 'body', 'kind', 'audience');
        $this->message = 'Post published.';
        $this->dispatch('publication-saved');
    }

    public function render(): mixed
    {
        return view('social-network-publishing-livewire::livewire.composer');
    }

    private function validatePublication(): void
    {
        $this->validate([
            'kind' => ['required', 'in:post,article'],
            'audience' => ['required', 'in:public,followers,private'],
            'title' => ['nullable', 'max:240'],
            'body' => ['required_without:title', 'nullable', 'max:100000'],
        ]);
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return ['kind' => $this->kind, 'audience' => $this->audience, 'title' => $this->title, 'body' => $this->body];
    }

    private function userId(): int|string
    {
        abort_unless(auth()->check(), 401);

        return auth()->id();
    }
}
