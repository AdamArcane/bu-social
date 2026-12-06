<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberProfileAccess;
use Coven\Social\Encouragement\KindWords as KindWordsBox;
use Coven\Social\Encouragement\Models\KindWord;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/** The thank-you notes people have sent you, kept for you alone. */
final class KindWords extends Component
{
    /** Letting go of a note deletes it for good. Only its recipient can. */
    public function letGo(int $note): void
    {
        KindWord::query()->where('recipient_profile_id', $this->viewer()->getKey())->whereKey($note)->delete();
    }

    public function render(KindWordsBox $kindWords): View
    {
        $viewer = $this->viewer();
        $notes = $kindWords->keptFor($viewer)->with('sender.user')->limit(200)->get();

        // Marked read after loading, so this visit still shows which ones are new.
        $new = $notes->whereNull('read_at')->modelKeys();
        if ($new !== []) {
            KindWord::query()->whereKey($new)->update(['read_at' => now()]);
        }

        return view('coven::livewire.kind-words', [
            'notes' => $notes,
            'new' => array_flip($new),
            'viewableSenders' => $notes->isEmpty() ? collect() : MemberProfileAccess::visibleProfiles($viewer)
                ->whereKey($notes->pluck('sender_profile_id')->unique()->all())->pluck('id', 'id'),
        ])->layout('coven::layouts.app', ['title' => __('Kind words')]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
