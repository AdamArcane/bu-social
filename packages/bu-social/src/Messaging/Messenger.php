<?php

declare(strict_types=1);

namespace bu\Social\Messaging;

use bu\Social\Live\Nudger;
use bu\Social\Privacy\Directory;
use bu\Social\Safety\Reports;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Liberu\SocialNetwork\Messaging\Actions\CreateConversation;
use Liberu\SocialNetwork\Messaging\Actions\DeleteMessage;
use Liberu\SocialNetwork\Messaging\Actions\MarkConversationRead;
use Liberu\SocialNetwork\Messaging\Actions\SendMessage;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\BlockProfile;

/**
 * bu's rules for direct messages, on top of the messaging module's actions: blocks close the
 * door both ways, each member decides who reaches them directly, as a request or not at all,
 * sending is paced, and message text is encrypted at rest.
 */
final readonly class Messenger
{
    /** Reasons a member can give when reporting a message, keyed by what is stored. */
    public const REPORT_REASONS = ['unkind', 'spam', 'worried', 'other'];

    public function __construct(
        private Blocks $blocks,
        private Reachability $reachability,
        private ConversationSettings $settings,
        private CreateConversation $createConversation,
        private SendMessage $sendMessage,
        private MarkConversationRead $markRead,
        private DeleteMessage $deleteMessage,
        private BlockProfile $blockProfile,
        private Reports $reports,
        private Nudger $nudger,
    ) {}

    /** Whether the viewer may start a conversation with this person at all. */
    public function canMessage(Profile $viewer, Profile $other): bool
    {
        return ! $viewer->is($other)
            && app(Directory::class)->findable($viewer)->whereKey($other->getKey())->exists()
            && $this->reachability->allows((string) $viewer->getKey(), (string) $other->getKey(), $this->existingWith($viewer, $other));
    }

    /** The one-to-one conversation the two already share, if any. */
    public function existingWith(Profile $viewer, Profile $other): ?string
    {
        $me = (string) $viewer->getKey();
        $them = (string) $other->getKey();

        $id = DB::table('social_conversation_members as mine')
            ->join('social_conversation_members as theirs', 'theirs.conversation_id', '=', 'mine.conversation_id')
            ->where('mine.profile_id', $me)
            ->where('theirs.profile_id', $them)
            ->whereNotExists(fn ($query) => $query->from('social_conversation_members as anyone')
                ->whereColumn('anyone.conversation_id', 'mine.conversation_id')
                ->whereNotIn('anyone.profile_id', [$me, $them]))
            ->orderBy('mine.created_at')
            ->value('mine.conversation_id');

        return $id === null ? null : (string) $id;
    }

    /** Send the first message to someone, reusing your conversation with them if there is one. */
    public function startWith(Profile $viewer, Profile $other, string $body): Message
    {
        if (! $this->canMessage($viewer, $other)) {
            throw new MessagingRefused(__('You can’t message this person.'));
        }

        if ($existing = $this->existingWith($viewer, $other)) {
            return $this->send($viewer, $existing, $body);
        }

        $body = $this->validBody($body);
        $me = (string) $viewer->getKey();
        $isRequest = $this->reachability->arrivesAsRequest($me, (string) $other->getKey());

        $this->pace("start:{$me}", (int) config('bu.messages.new_conversations_per_day', 20), 86400,
            __('You have started a lot of conversations today. Take a breath, and try again tomorrow.'));

        if ($isRequest) {
            $this->pace("request:{$me}", (int) config('bu.messages.requests_per_day', 5), 86400,
                __('You have sent several message requests today. Try again tomorrow, or reach people through your groups.'));
        }

        $this->paceMessages($me);

        return DB::transaction(function () use ($viewer, $other, $body, $me): Message {
            $conversation = $this->createConversation->handle($viewer, null, [(string) $other->getKey()]);
            $this->settings->accept((string) $conversation->getKey(), $me);

            return $this->deliver($viewer, (string) $conversation->getKey(), $body);
        });
    }

    public function send(Profile $viewer, string $conversationId, string $body): Message
    {
        $body = $this->validBody($body);
        $me = (string) $viewer->getKey();
        $this->guardConversation($me, $conversationId);
        $this->paceMessages($me);

        // Replying is accepting: a request becomes an ordinary conversation.
        $this->settings->accept($conversationId, $me);

        return $this->deliver($viewer, $conversationId, $body);
    }

    public function accept(Profile $viewer, string $conversationId): void
    {
        $this->guardConversation((string) $viewer->getKey(), $conversationId);
        $this->settings->accept($conversationId, (string) $viewer->getKey());
    }

    /** Set a request aside. The sender is not told. */
    public function ignore(Profile $viewer, string $conversationId): void
    {
        $this->guardMember((string) $viewer->getKey(), $conversationId);
        $this->settings->ignore($conversationId, (string) $viewer->getKey());
    }

    public function mute(Profile $viewer, string $conversationId, bool $muted): void
    {
        $this->guardMember((string) $viewer->getKey(), $conversationId);
        $this->settings->mute($conversationId, (string) $viewer->getKey(), $muted);
    }

    public function markRead(Profile $viewer, string $conversationId): void
    {
        $this->markRead->handle($viewer, $conversationId);
    }

    public function delete(Profile $viewer, string $conversationId, string $messageId): void
    {
        $message = Message::query()->where('conversation_id', $conversationId)->findOrFail($messageId);

        $this->deleteMessage->handle($viewer, $conversationId, $message);
    }

    public function block(Profile $viewer, Profile $other): void
    {
        $this->blockProfile->handle($viewer, $other);
    }

    /** Report someone else's message to the moderators. Returns false if it was already reported. */
    public function report(Profile $viewer, string $conversationId, string $messageId, string $reason): bool
    {
        abort_unless(in_array($reason, self::REPORT_REASONS, true), 422);
        $this->guardMember((string) $viewer->getKey(), $conversationId);

        $message = Message::query()->where('conversation_id', $conversationId)->findOrFail($messageId);
        abort_if((string) $message->sender_profile_id === (string) $viewer->getKey(), 403);

        // The message stays encrypted at rest: the report keeps where it is, not a copy of it.
        return $this->reports->file($viewer, 'message', (string) $message->getKey(), (string) $message->sender_profile_id, $reason, null, [
            'conversation' => $conversationId,
        ]) !== null;
    }

    /** Sends, then marks the conversation read for the sender: replying means you have read it. */
    private function deliver(Profile $viewer, string $conversationId, string $body): Message
    {
        try {
            $message = $this->sendMessage->handle($viewer, $conversationId, $body, [], (bool) config('bu.messages.encrypt', true));
        } catch (InvalidArgumentException) {
            throw new MessagingRefused(__('That message could not be sent. Please check it and try again.'));
        }

        $this->markRead->handle($viewer, $conversationId);
        $this->nudgeOthers($viewer, $conversationId);

        return $message;
    }

    /** The other person's open conversation, inbox and badge catch up. Nothing about the message travels. */
    private function nudgeOthers(Profile $viewer, string $conversationId): void
    {
        if (! Nudger::websocketConfigured()) {
            return;
        }

        $this->nudger->send(
            DB::table('social_conversation_members')->where('conversation_id', $conversationId)
                ->where('profile_id', '!=', $viewer->getKey())->pluck('profile_id'),
            Nudger::CONVERSATION,
            $conversationId,
        );
    }

    private function guardMember(string $me, string $conversationId): void
    {
        abort_unless(DB::table('social_conversation_members')->where(['conversation_id' => $conversationId, 'profile_id' => $me])->exists(), 404);
    }

    /** Members only, and never across a block. */
    private function guardConversation(string $me, string $conversationId): void
    {
        $this->guardMember($me, $conversationId);

        $others = DB::table('social_conversation_members')->where('conversation_id', $conversationId)
            ->where('profile_id', '!=', $me)->pluck('profile_id')->map(fn (mixed $id): string => (string) $id)->all();

        if (array_intersect($others, $this->blocks->involving($me)) !== []) {
            throw new MessagingRefused(__('You can’t message this person.'));
        }

        if (Profile::query()->whereKey($others)->where('lifecycle_state', 'active')->doesntExist()) {
            throw new MessagingRefused(__('You can’t message this person.'));
        }

        foreach ($others as $other) {
            if (! $this->reachability->allows($me, $other, $conversationId)) {
                throw new MessagingRefused(__('They aren’t taking messages from new people right now.'));
            }
        }
    }

    private function validBody(string $body): string
    {
        $body = trim($body);

        if ($body === '') {
            throw new MessagingRefused(__('Write something first.'));
        }

        if (mb_strlen($body) > (int) config('bu.messages.max_length', 4000)) {
            throw new MessagingRefused(__('That message is a little long. Try splitting it into two.'));
        }

        return $body;
    }

    private function paceMessages(string $me): void
    {
        $this->pace("send:{$me}", (int) config('bu.messages.per_minute', 30), 60,
            __('You are sending messages very quickly. Wait a moment, then try again.'));
    }

    private function pace(string $key, int $max, int $seconds, string $message): void
    {
        $key = 'bu:messages:'.$key;

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw new MessagingRefused($message);
        }

        RateLimiter::hit($key, $seconds);
    }
}
