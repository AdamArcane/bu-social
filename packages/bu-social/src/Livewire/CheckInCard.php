<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\CheckIns;
use bu\Social\Encouragement\Feeling;
use bu\Social\Encouragement\MemberClock;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Level;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Component;

/**
 * The daily check-in on Home. Private, optional, and quiet once answered: skipping a day
 * says nothing, and there are no streaks to keep.
 */
final class CheckInCard extends Component
{
    private const SKIPPED = 'bu.check-in.skipped';

    public ?string $feeling = null;

    public string $note = '';

    public bool $changing = false;

    /** Who "ask for company" reaches: a Level value from Level::forSettings(). */
    public string $companyAudience = '';

    public function mount(Circle $circle): void
    {
        // The gentlest reach that reaches someone: the Circle when there is one, else Friends.
        $this->companyAudience = ($circle->count($this->viewer()) > 0 ? Level::Circle : Level::Friends)->value;
    }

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

    public function declineCompany(CheckIns $checkIns): void
    {
        $today = $checkIns->today($this->viewer()) ?? abort(404);
        abort_unless($today->feeling->mightWantCompany() && $today->shared_publication_id === null, 422);

        $today->forceFill(['company_declined' => true])->save();
    }

    public function askForCompany(CheckIns $checkIns): void
    {
        $viewer = $this->viewer();
        $today = $checkIns->today($viewer) ?? abort(404);
        abort_unless($today->feeling->mightWantCompany(), 422);

        $level = Level::tryFrom($this->companyAudience);
        if ($level === null || ! in_array($level, Level::forSettings(), true)) {
            throw ValidationException::withMessages(['companyAudience' => __('Choose who to ask.')]);
        }

        if ($level === Level::Circle && app(Circle::class)->count($viewer) === 0) {
            throw ValidationException::withMessages(['companyAudience' => __('Your Circle is empty. Choose your people first, or ask your friends.')]);
        }

        $checkIns->askForCompany($viewer, $today, $level);
        $this->dispatch('bu-post-published');
    }

    public function render(CheckIns $checkIns): View
    {
        $viewer = $this->viewer();
        $hidden = ! CheckIns::settings($viewer)->check_in_card
            || session(self::SKIPPED) === MemberClock::today()->toDateString();
        $today = $hidden ? null : $checkIns->today($viewer);

        $shared = $today?->shared_publication_id === null ? null
            : Publication::query()->whereKey($today->shared_publication_id)->value('audience');

        return view('bu::livewire.check-in-card', [
            'hidden' => $hidden,
            'companyLevels' => Level::forSettings(),
            'circleCount' => $today?->feeling->mightWantCompany() ? app(Circle::class)->count($viewer) : 0,
            'sharedLevel' => $shared === null ? null : Level::read($shared),
            'privacyUrl' => Route::has('bu.privacy') ? route('bu.privacy') : null,
            'today' => $today,
            'feelings' => Feeling::cases(),
            'supportUrl' => Route::has('bu.support') ? route('bu.support') : null,
        ]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
