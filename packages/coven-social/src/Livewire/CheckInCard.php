<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Encouragement\CheckIns;
use Coven\Social\Encouragement\Feeling;
use Coven\Social\Encouragement\MemberClock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * The daily check-in on Home. Private, optional, and quiet once answered: skipping a day
 * says nothing, and there are no streaks to keep.
 */
final class CheckInCard extends Component
{
    private const SKIPPED = 'coven.check-in.skipped';

    public ?string $feeling = null;

    public string $note = '';

    public bool $changing = false;

    public function choose(string $feeling): void
    {
        $this->feeling = Feeling::tryFrom($feeling)?->value;
    }

    public function save(CheckIns $checkIns): void
    {
        $this->note = trim($this->note);
        $data = $this->validate([
            'feeling' => ['required', Rule::enum(Feeling::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ], ['feeling.required' => __('Pick the word that fits best, or skip today.')]);

        $checkIns->record($this->viewer(), Feeling::from($data['feeling']), $data['note'] ?? null);
        $this->changing = false;
    }

    public function change(CheckIns $checkIns): void
    {
        $today = $checkIns->today($this->viewer());
        $this->feeling = $today?->feeling->value;
        $this->note = (string) $today?->note;
        $this->changing = true;
    }

    public function notToday(): void
    {
        session()->put(self::SKIPPED, MemberClock::today()->toDateString());
    }

    /** Turns the card off for good; it can come back from the reflections page. */
    public function hideCheckIns(): void
    {
        $settings = CheckIns::settings($this->viewer());
        $settings->check_in_card = false;
        $settings->save();
    }

    public function askForCompany(CheckIns $checkIns): void
    {
        $viewer = $this->viewer();
        $today = $checkIns->today($viewer) ?? abort(404);
        abort_unless($today->feeling->mightWantCompany(), 422);

        $checkIns->askForCompany($viewer, $today);
        $this->dispatch('coven-post-published');
    }

    public function render(CheckIns $checkIns): View
    {
        $viewer = $this->viewer();
        $hidden = ! CheckIns::settings($viewer)->check_in_card
            || session(self::SKIPPED) === MemberClock::today()->toDateString();
        $today = $hidden ? null : $checkIns->today($viewer);

        return view('coven::livewire.check-in-card', [
            'hidden' => $hidden,
            'today' => $today,
            'feelings' => Feeling::cases(),
            'supportUrl' => Route::has('coven.support') ? route('coven.support') : null,
        ]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
