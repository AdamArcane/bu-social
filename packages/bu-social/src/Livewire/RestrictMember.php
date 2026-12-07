<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Accounts\AccountRestrictions;
use bu\Social\Accounts\Restriction;
use bu\Social\Accounts\RestrictionTerms;
use bu\Social\Safety\Moderation;
use bu\Social\Safety\Moderators;
use bu\Social\Safety\Report;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The one form for pausing or closing an account, shown inside a report in the queue and on a member's
 * profile. From a report it settles that report (and every other open one about the same thing); from a
 * profile it just acts. Only administrators ever see it, and it says so when it is done.
 */
final class RestrictMember extends Component
{
    #[Locked]
    public string $profileId;

    #[Locked]
    public ?string $reportId = null;

    public string $kind = Restriction::SUSPENSION;

    public string $endsOn = '';

    public string $privateReason = '';

    public string $memberReason = '';

    public function mount(): void
    {
        abort_unless(Moderators::allows(auth()->user()), 403);
        $this->endsOn = now()->addDays(7)->toDateString();
    }

    public function restrict(AccountRestrictions $accounts, Moderation $moderation): void
    {
        $moderator = auth()->user();
        abort_unless(Moderators::allows($moderator), 403);

        $terms = RestrictionTerms::fromForm([
            'kind' => $this->kind,
            'endsOn' => $this->endsOn,
            'privateReason' => $this->privateReason,
            'memberReason' => $this->memberReason,
        ]);

        if ($this->reportId === null) {
            $accounts->restrict($moderator, Profile::query()->findOrFail($this->profileId), $terms);
        } else {
            $moderation->decide($moderator, Report::query()->findOrFail($this->reportId), $terms->kind === Restriction::BAN ? 'ban' : 'suspend', $terms->privateReason, null, $terms);
        }

        $this->reset('privateReason', 'memberReason');
        $this->dispatch('bu-member-restricted');
    }

    public function render(): View
    {
        return view('bu::livewire.restrict-member', ['minDate' => now()->addDay()->toDateString()]);
    }
}
