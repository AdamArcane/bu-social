<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberProfileAccess;
use App\Support\StarterGroupAccess;
use Coven\Social\Safety\Mute;
use Coven\Social\Safety\Mutes;
use Coven\Social\Safety\Reports;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\BlockProfile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * One sheet, mounted once in the shell, for every "report", "mute" and "block" in the app.
 * The "..." menus on posts, discussions, replies, profiles and groups ask it to open.
 *
 * Muting happens at once with an Undo; blocking asks first, because it also ends follows;
 * reporting asks what is wrong, then offers to mute or block as well.
 */
final class SafetySheet extends Component
{
    public bool $open = false;

    /** report | reported | already | block | blocked */
    #[Locked]
    public string $view = 'report';

    #[Locked]
    public string $targetType = '';

    #[Locked]
    public string $targetId = '';

    #[Locked]
    public string $handle = '';

    #[Locked]
    public string $name = '';

    public string $reason = '';

    public string $details = '';

    /** @var array{message: string, undo: ?array{type: string, id: string}}|null */
    #[Locked]
    public ?array $toast = null;

    #[On('coven-safety')]
    public function start(string $action, string $type = '', string $id = '', string $handle = '', string $name = ''): void
    {
        $this->resetErrorBag();
        $this->reset('reason', 'details', 'toast');
        $this->targetType = $type;
        $this->targetId = $id;
        $this->handle = ltrim($handle, '@');
        $this->name = $name !== '' ? $name : '@'.$this->handle;

        match ($action) {
            'report' => $this->openAs('report'),
            'block' => $this->openAs('block'),
            'mute' => $this->muteProfile(),
            'mute-group' => $this->muteGroup(),
            'unmute-group' => $this->unmuteGroup(),
            default => abort(404),
        };
    }

    public function submitReport(Reports $reports): void
    {
        $this->validate([
            'reason' => ['required', 'in:'.implode(',', Reports::REASONS)],
            'details' => ['nullable', 'string', 'max:2000', 'required_if:reason,other'],
        ], [
            'reason.required' => __('Please choose what is wrong.'),
            'details.required_if' => __('A few words help us understand.'),
        ]);

        $report = $reports->report($this->viewer(), $this->targetType, $this->targetId, $this->reason, $this->details);
        $this->view = $report === null ? 'already' : 'reported';
    }

    public function confirmBlock(BlockProfile $block): void
    {
        $block->handle($this->viewer(), $this->target());
        $this->view = 'blocked';
        $this->dispatch('coven-safety-changed', handle: $this->handle, blocked: true);
    }

    public function muteAfterReport(Mutes $mutes): void
    {
        $mutes->muteProfile($this->viewer(), $this->target());
        $this->open = false;
        $this->toast = ['message' => __('Muted :name. Their posts will not appear in your feed.', ['name' => $this->name]), 'undo' => ['type' => Mute::PROFILE, 'id' => (string) $this->target()->getKey()]];
        $this->dispatch('coven-safety-changed', handle: $this->handle);
    }

    public function blockAfterReport(): void
    {
        $this->view = 'block';
    }

    public function undo(Mutes $mutes): void
    {
        $undo = $this->toast['undo'] ?? null;

        if ($undo !== null) {
            $mutes->unmute($this->viewer(), $undo['type'], $undo['id']);
            $this->dispatch('coven-safety-changed');
        }

        $this->toast = null;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function dismissToast(): void
    {
        $this->toast = null;
    }

    public function render(): View
    {
        return view('coven::livewire.safety-sheet', [
            'reasons' => Reports::reasons(),
            'isProfile' => $this->targetType === 'profile',
            'brand' => config('coven.brand.name'),
        ]);
    }

    private function openAs(string $view): void
    {
        $this->target();
        $this->view = $view;
        $this->open = true;
    }

    private function muteProfile(): void
    {
        $target = $this->target();
        app(Mutes::class)->muteProfile($this->viewer(), $target);
        $this->toast = ['message' => __('Muted :name. Their posts will not appear in your feed.', ['name' => $this->name]), 'undo' => ['type' => Mute::PROFILE, 'id' => (string) $target->getKey()]];
        $this->dispatch('coven-safety-changed', handle: $this->handle);
    }

    private function muteGroup(): void
    {
        abort_unless(StarterGroupAccess::groups()->whereKey($this->targetId)->exists(), 404);
        app(Mutes::class)->muteGroup($this->viewer(), $this->targetId);
        $this->toast = ['message' => __(':name is muted. You are still a member; its talk just stays out of your feed.', ['name' => $this->name]), 'undo' => ['type' => Mute::GROUP, 'id' => $this->targetId]];
        $this->dispatch('coven-safety-changed');
    }

    private function unmuteGroup(): void
    {
        app(Mutes::class)->unmute($this->viewer(), Mute::GROUP, $this->targetId);
        $this->toast = ['message' => __(':name is back in your feed.', ['name' => $this->name]), 'undo' => null];
        $this->dispatch('coven-safety-changed');
    }

    /** The person the action is about: someone the viewer can see, and never themselves. */
    private function target(): Profile
    {
        $viewer = $this->viewer();
        $profile = MemberProfileAccess::visibleProfiles($viewer)
            ->whereRaw('lower(handle) = ?', [mb_strtolower($this->handle)])
            ->first();

        abort_if($profile === null || $profile->is($viewer), 404);

        return $profile;
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
