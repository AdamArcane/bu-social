<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\Reflections;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * The weekly reflection on Home, for members who turned it on. Offered on the weekend,
 * private, and never chased: skip a week and it simply returns the next.
 */
final class ReflectionCard extends Component
{
    private const SKIPPED = 'bu.reflection.skipped';

    public string $body = '';

    public function save(): void
    {
        $this->body = trim($this->body);
        $this->validate(['body' => ['required', 'string', 'max:2000']], [
            'body.required' => __('Write a line or two, or skip this week.'),
        ]);

        Reflections::save($this->viewer(), $this->body);
        $this->reset('body');
    }

    public function skipThisWeek(): void
    {
        session()->put(self::SKIPPED, Reflections::weekOf()->toDateString());
    }

    public function render(): View
    {
        $viewer = $this->viewer();
        $offered = Reflections::isOffered($viewer) && session(self::SKIPPED) !== Reflections::weekOf()->toDateString();

        return view('bu::livewire.reflection-card', [
            'offered' => $offered,
            'saved' => $offered ? Reflections::thisWeek($viewer) : null,
            'prompt' => Reflections::prompt(),
        ]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
