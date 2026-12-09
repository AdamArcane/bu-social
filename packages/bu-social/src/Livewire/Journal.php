<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\CheckIns;
use bu\Social\Encouragement\MemberClock;
use bu\Social\Encouragement\Models\CheckIn;
use bu\Social\Encouragement\Models\Reflection;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Your check-ins and weekly reflections, and whether Home offers them. Only you can see
 * this page, and it shows words, not charts: nothing to score, nothing to keep up.
 */
final class Journal extends Component
{
    public bool $checkInCard = true;

    public bool $weeklyReflection = false;

    public bool $calendarView = false;

    #[Locked]
    public string $calendarMonth = '';

    #[Locked]
    public ?int $selectedCheckIn = null;

    public function mount(): void
    {
        $settings = CheckIns::settings($this->viewer());
        $this->checkInCard = $settings->check_in_card;
        $this->weeklyReflection = $settings->weekly_reflection;
        $this->calendarMonth = MemberClock::today()->startOfMonth()->toDateString();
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
        if ($this->selectedCheckIn === $checkIn) {
            $this->selectedCheckIn = null;
        }
    }

    public function previousMonth(): void
    {
        $this->calendarMonth = CarbonImmutable::parse($this->calendarMonth)->subMonth()->toDateString();
        $this->selectedCheckIn = null;
    }

    public function nextMonth(): void
    {
        $this->calendarMonth = CarbonImmutable::parse($this->calendarMonth)->addMonth()->toDateString();
        $this->selectedCheckIn = null;
    }

    public function selectCheckIn(int $checkIn): void
    {
        $month = CarbonImmutable::parse($this->calendarMonth);
        $exists = CheckIn::query()->where('profile_id', $this->viewer()->getKey())
            ->whereKey($checkIn)
            ->where('checked_in_on', '>=', $month->toDateString())
            ->where('checked_in_on', '<', $month->addMonth()->toDateString())
            ->exists();
        abort_unless($exists, 404);

        $this->selectedCheckIn = $checkIn;
    }

    public function forgetReflection(int $reflection): void
    {
        Reflection::query()->where('profile_id', $this->viewer()->getKey())->whereKey($reflection)->delete();
    }

    public function render(): View
    {
        $viewer = $this->viewer();
        $month = CarbonImmutable::parse($this->calendarMonth)->locale(app()->getLocale());
        $checkIns = CheckIn::query()->where('profile_id', $viewer->getKey());
        $days = [];
        $weekdays = [];
        $calendarEntries = collect();

        if ($this->calendarView) {
            $calendarEntries = $checkIns
                ->where('checked_in_on', '>=', $month->toDateString())
                ->where('checked_in_on', '<', $month->addMonth()->toDateString())
                ->get()->keyBy(fn (CheckIn $checkIn): string => $checkIn->checked_in_on->toDateString());
            $gridStart = $month->startOfWeek();
            $gridEnd = $month->endOfMonth()->endOfWeek();

            for ($day = $gridStart; $day->lessThanOrEqualTo($gridEnd); $day = $day->addDay()) {
                $days[] = $day;
            }

            for ($i = 0; $i < 7; $i++) {
                $weekdays[] = $gridStart->addDays($i);
            }

            $checkIns = $calendarEntries->filter(fn (CheckIn $checkIn): bool => $checkIn->getKey() === $this->selectedCheckIn);
        } else {
            $checkIns = $checkIns->latest('checked_in_on')->limit(90)->get();
        }

        return view('bu::livewire.journal', [
            'checkIns' => $checkIns,
            'calendarMonthDate' => $month,
            'calendarEntries' => $calendarEntries,
            'calendarDays' => $days,
            'calendarWeekdays' => $weekdays,
            'reflections' => Reflection::query()->where('profile_id', $viewer->getKey())->latest('week_of')->limit(52)->get(),
        ])->layout('bu::layouts.app', ['title' => __('Check-ins and reflections')]);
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
