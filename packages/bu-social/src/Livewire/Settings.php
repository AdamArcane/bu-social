<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Support\Navigation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Settings, inside the shell at /settings: one list that leads to every setting that is about
 * the account rather than the profile. Edit profile has its own page.
 */
final class Settings extends Component
{
    public function render(): View
    {
        return view('bu::livewire.settings', [
            'accountUrl' => Navigation::accountUrl(),
        ])->layout('bu::layouts.app', ['title' => __('Settings')]);
    }
}
