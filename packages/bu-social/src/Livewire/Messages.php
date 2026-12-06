<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Messaging\ConversationSummary;
use bu\Social\Messaging\Inbox;
use bu\Social\Messaging\Presenter;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Your conversations, newest first, with requests from outside your circle kept to one side. */
final class Messages extends Component
{
    #[Url(as: 'box', except: 'inbox')]
    public string $box = 'inbox';

    public function show(string $box): void
    {
        $this->box = $box === 'requests' ? 'requests' : 'inbox';
    }

    public function render(Inbox $inbox): View
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        [$requests, $conversations] = $inbox->for($viewer)->partition(fn (ConversationSummary $summary): bool => $summary->isRequest);

        if ($requests->isEmpty()) {
            $this->box = 'inbox';
        }

        $shown = $this->box === 'requests' ? $requests : $conversations;

        return view('bu::livewire.messages', [
            'conversations' => $shown->map(Presenter::summary(...))->values(),
            'requestCount' => $requests->count(),
            'unreadRequests' => $requests->filter(fn (ConversationSummary $summary): bool => $summary->unread > 0)->count(),
        ])->layout('bu::layouts.app', ['title' => __('Messages')]);
    }
}
