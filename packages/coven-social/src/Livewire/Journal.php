<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Encouragement\CheckIns;
use Coven\Social\Encouragement\Models\CheckIn;
use Coven\Social\Encouragement\Models\Reflection;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * Your check-ins and weekly reflections, and whether Home offers them. Only you can see
 * this page, and it shows words, not charts: nothing to score, nothing to keep up.
 */
final class Journal extends Component
{
    public bool $checkInCard = true;

    public bool $weeklyReflection = false;

    public function mount(): void
    {
        $settings = CheckIns::settings($this->viewer());
        $this->checkInCard = $settings->check_in_card;
        $this->weeklyReflection = $settings->weekly_reflection;
    }

    public function updatedCheckInCard(): void
    {
        $this->saveSettings();
    }

    public function updatedWeeklyReflection(): void
    {
        $this->saveSettings();
    }

    public function forgetCheckIn(int $checkIn): void
    {
        CheckIn::query()->where('profile_id', $this->viewer()->getKey())->whereKey($checkIn)->delete();
    }

    public function forgetReflection(int $reflection): void
    {
        Reflection::query()->where('profile_id', $this->viewer()->getKey())->whereKey($reflection)->delete();
    }

    public function render(): View
    {
        $viewer = $this->viewer();

        return view('coven::livewire.journal', [
            'checkIns' => CheckIn::query()->where('profile_id', $viewer->getKey())->latest('checked_in_on')->limit(90)->get(),
            'reflections' => Reflection::query()->where('profile_id', $viewer->getKey())->latest('week_of')->limit(52)->get(),
        ])->layout('coven::layouts.app', ['title' => __('Check-ins and reflections')]);
    }

    private function saveSettings(): void
    {
        $settings = CheckIns::settings($this->viewer());
        $settings->fill(['check_in_card' => $this->checkInCard, 'weekly_reflection' => $this->weeklyReflection])->save();
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
