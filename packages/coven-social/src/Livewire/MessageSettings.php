<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Messaging\Closeness;
use Coven\Social\Messaging\MessagePreferences;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * Each member chooses, for each privacy level, how a first message reaches them: straight to
 * their inbox, as a request, or not at all. Saved as soon as it changes.
 */
final class MessageSettings extends Component
{
    /** @var array<string, string> */
    public array $choices = MessagePreferences::DEFAULTS;

    public string $saved = '';

    public function mount(MessagePreferences $preferences): void
    {
        $this->choices = $preferences->for((string) $this->viewer()->getKey());
    }

    public function choose(MessagePreferences $preferences, string $tier, string $choice): void
    {
        $preferences->set((string) $this->viewer()->getKey(), $tier, $choice);
        $this->choices[$tier] = $choice;
        $this->saved = $tier;
    }

    public function render(): View
    {
        return view('coven::livewire.message-settings', [
            'tiers' => [
                Closeness::FRIENDS => [__('Friends'), __('You follow each other, or you are friends.')],
                Closeness::CIRCLE => [__('Your circle'), __('People you follow, and people in groups you have joined.')],
                Closeness::FRIENDS_OF_FRIENDS => [__('Friends of friends'), __('Someone who is friends with one of your friends.')],
                Closeness::OTHERS => [__('Everyone else'), __('Anyone else who can see your profile.')],
            ],
            'options' => [
                MessagePreferences::DIRECT => __('Inbox'),
                MessagePreferences::REQUEST => __('Request'),
                MessagePreferences::OFF => __('Off'),
            ],
        ])->layout('coven::layouts.app', ['title' => __('Who can message you')]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
