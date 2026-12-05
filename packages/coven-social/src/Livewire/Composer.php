<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Livewire\Component;

/**
 * Coven's post composer. Drives the upstream publishing actions; it replaces the
 * module composer rather than editing it.
 */
final class Composer extends Component
{
    public string $body = '';

    public string $audience = 'public';

    public function publish(GetProfile $profiles, CreatePublication $create, PublishPublication $publish): void
    {
        $this->body = trim($this->body);

        $this->validate([
            'body' => ['required', 'string', 'max:'.$this->maxLength()],
            'audience' => ['required', 'in:'.implode(',', array_keys(self::audiences()))],
        ], [
            'body.required' => __('Write something first.'),
            'body.max' => __('That is a little long. Try trimming it to :max characters.', ['max' => number_format($this->maxLength())]),
        ]);

        $author = $profiles->forUser((int) auth()->id());
        $publish->handle($author, $create->handle($author, [
            'kind' => 'post',
            'audience' => $this->audience,
            'body' => $this->body,
        ]));

        $this->reset('body');
        $this->dispatch('coven-post-published');
    }

    public function render(): View
    {
        return view('coven::livewire.composer', [
            'audiences' => self::audiences(),
            'maxLength' => $this->maxLength(),
        ]);
    }

    /** @return array<string, array{label: string, hint: string, icon: string}> */
    public static function audiences(): array
    {
        return [
            'public' => ['label' => __('Everyone'), 'hint' => __('Anyone here can read it'), 'icon' => 'globe'],
            'followers' => ['label' => __('Followers'), 'hint' => __('Only people who follow you'), 'icon' => 'users'],
            'private' => ['label' => __('Just me'), 'hint' => __('A private note to yourself'), 'icon' => 'lock'],
        ];
    }

    private function maxLength(): int
    {
        return max(1, (int) config('coven.compose.max_length', 5000));
    }
}
