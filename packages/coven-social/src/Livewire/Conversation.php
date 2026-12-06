<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Live\ClientConfig;
use Coven\Social\Messaging\ConversationRepair;
use Coven\Social\Messaging\ConversationSummary;
use Coven\Social\Messaging\Inbox;
use Coven\Social\Messaging\MessagingRefused;
use Coven\Social\Messaging\Messenger;
use Coven\Social\Messaging\Presenter;
use Coven\Social\Privacy\Directory;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One conversation, at /messages/{id}; or a first message to someone, at /messages/new/{handle},
 * which becomes a conversation when it is sent. Nothing here tells the other person when you read.
 */
final class Conversation extends Component
{
    private const PAGE_SIZE = 30;

    #[Locked]
    public ?string $conversationId = null;

    /** Set only while writing a first message, before a conversation exists. */
    #[Locked]
    public ?string $recipientId = null;

    public string $body = '';

    public int $limit = self::PAGE_SIZE;

    public string $notice = '';

    /** The newest message on screen, so a check can tell when someone else has replied. */
    #[Locked]
    public ?string $latestMessageId = null;

    public function mount(Messenger $messenger, ?string $conversation = null, ?string $handle = null): void
    {
        $viewer = $this->viewer();

        if ($handle !== null) {
            $other = app(Directory::class)->findable($viewer)->whereRaw('lower(handle) = ?', [mb_strtolower($handle)])->first();
            abort_if($other === null || ! $messenger->canMessage($viewer, $other), 404);

            if ($existing = $messenger->existingWith($viewer, $other)) {
                $this->redirectRoute('coven.messages.show', ['conversation' => $existing], navigate: true);
                $this->skipRender();

                return;
            }

            $this->recipientId = (string) $other->getKey();

            return;
        }

        $this->conversationId = (string) $conversation;
        abort_if($this->summary() === null, 404);
        $messenger->markRead($viewer, $this->conversationId);
        $this->latestMessageId = $this->newestMessageId();
    }

    public function send(Messenger $messenger): void
    {
        $this->notice = '';
        $this->resetErrorBag();

        try {
            if ($this->conversationId === null) {
                $message = $messenger->startWith($this->viewer(), $this->recipient(), $this->body);
                $this->redirectRoute('coven.messages.show', ['conversation' => $message->conversation_id], navigate: true);
                $this->skipRender();

                return;
            }

            $messenger->send($this->viewer(), $this->conversationId, $this->body);
        } catch (MessagingRefused $refused) {
            $this->addError('body', $refused->getMessage());

            return;
        }

        $this->body = '';
        $this->latestMessageId = $this->newestMessageId();
        $this->dispatch('coven-message-sent');
    }

    /**
     * Called by the live-updates script when the other person replies, and every so often while
     * the page is visible, so replies appear without a reload. The page decides whether to follow
     * the reply down or offer a "New reply" button, so nobody is pulled away from what they read.
     */
    public function poll(Messenger $messenger): void
    {
        if ($this->conversationId === null || $this->summary() === null) {
            return;
        }

        $messenger->markRead($this->viewer(), $this->conversationId);
        $latest = $this->newestMessageId();

        if ($latest !== $this->latestMessageId) {
            $this->latestMessageId = $latest;
            $this->dispatch('coven-conversation-new');
        }
    }

    private function newestMessageId(): ?string
    {
        if ($this->conversationId === null) {
            return null;
        }

        $id = Message::query()->where('conversation_id', $this->conversationId)
            ->latest('created_at')->latest('id')->value('id');

        return $id === null ? null : (string) $id;
    }

    public function loadEarlier(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    public function accept(Messenger $messenger): void
    {
        $messenger->accept($this->viewer(), $this->existingConversation());
    }

    public function ignore(Messenger $messenger): void
    {
        $messenger->ignore($this->viewer(), $this->existingConversation());
        session()->flash('coven.status', __('Request removed. They won’t be told.'));
        $this->redirectRoute('coven.messages', ['box' => 'requests'], navigate: true);
        $this->skipRender();
    }

    public function toggleMute(Messenger $messenger): void
    {
        $summary = $this->requireSummary();
        $messenger->mute($this->viewer(), $summary->id, ! $summary->muted);
        $this->notice = $summary->muted ? __('Conversation unmuted.') : __('Muted. New messages won’t add to your count.');
    }

    public function startRepair(ConversationRepair $repairs): void
    {
        try {
            $repairs->start($this->viewer(), $this->existingConversation());
        } catch (MessagingRefused $refused) {
            $this->notice = $refused->getMessage();
        }
    }

    public function closeRepair(ConversationRepair $repairs): void
    {
        $repairs->close($this->viewer(), $this->existingConversation());
    }

    public function block(Messenger $messenger): void
    {
        $summary = $this->requireSummary();
        $messenger->block($this->viewer(), $summary->other());
        session()->flash('coven.status', __('Blocked. You won’t see each other’s messages, and they won’t be told.'));
        $this->redirectRoute('coven.messages', navigate: true);
        $this->skipRender();
    }

    public function deleteMessage(Messenger $messenger, string $messageId): void
    {
        $messenger->delete($this->viewer(), $this->existingConversation(), $messageId);
    }

    public function report(Messenger $messenger, string $messageId, string $reason): void
    {
        $reported = $messenger->report($this->viewer(), $this->existingConversation(), $messageId, $reason);

        $this->notice = $reported
            ? __('Thank you for telling us. A moderator will look at this message.')
            : __('You have already reported this message. A moderator will look at it.');
    }

    public function render(Inbox $inbox): View
    {
        $viewer = $this->viewer();
        $summary = $this->conversationId === null ? null : $this->summary();
        $other = $summary?->other() ?? $this->recipient();
        $person = Presenter::person($other->loadMissing('user'));

        $messages = $summary === null ? collect() : Message::withTrashed()
            ->where('conversation_id', $summary->id)
            ->latest()->latest('id')
            ->limit($this->limit + 1)
            ->get();

        return view('coven::livewire.conversation', [
            'person' => $person,
            'viewerId' => (string) $viewer->getKey(),
            'summary' => $summary,
            'repair' => $summary === null || $summary->isRequest ? null : app(ConversationRepair::class)->active($summary->id),
            'isNew' => $summary === null,
            'hasEarlier' => $messages->count() > $this->limit,
            'days' => $messages->take($this->limit)->reverse()
                ->map(fn (Message $message): array => Presenter::message($message, (string) $viewer->getKey()))
                ->groupBy('day'),
            'pollSeconds' => ClientConfig::pollSeconds('conversation'),
            'reasons' => [
                'unkind' => __('It’s unkind, hurtful or harassing'),
                'spam' => __('It’s spam or a scam'),
                'worried' => __('I’m worried about this person'),
                'other' => __('Something else'),
            ],
            'maxLength' => (int) config('coven.messages.max_length', 4000),
            'others' => $inbox->for($viewer)
                ->reject(fn (ConversationSummary $other): bool => $other->id === $this->conversationId || $other->isRequest)
                ->take(8)->map(Presenter::summary(...))->values(),
        ])->layout('coven::layouts.app', ['title' => $person['name']]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }

    private function summary(): ?ConversationSummary
    {
        return $this->conversationId === null ? null : app(Inbox::class)->find($this->viewer(), $this->conversationId);
    }

    private function requireSummary(): ConversationSummary
    {
        $summary = $this->summary();
        abort_if($summary === null, 404);

        return $summary;
    }

    private function existingConversation(): string
    {
        return $this->requireSummary()->id;
    }

    private function recipient(): Profile
    {
        $recipient = $this->recipientId === null ? null : Profile::query()->with('user')->find($this->recipientId);
        abort_if($recipient === null, 404);

        return $recipient;
    }
}
