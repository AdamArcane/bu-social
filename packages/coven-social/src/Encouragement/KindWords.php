<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Coven\Social\Encouragement\Models\KindWord;
use Coven\Social\Privacy\Blocks;
use Coven\Social\Privacy\Directory;
use Coven\Social\Safety\Mutes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Thank-you notes. One way only: the recipient keeps them in their Kind words, and the
 * sender only ever knows it was sent.
 */
final readonly class KindWords
{
    public function __construct(
        private GentleNotifications $notifications,
        private Blocks $blocks,
        private Directory $directory,
        private Mutes $mutes,
    ) {}

    public function send(Profile $sender, Profile $recipient, string $body): KindWord
    {
        $body = trim($body);
        $max = $this->maxLength();

        if ($sender->is($recipient)) {
            throw new InvalidArgumentException(__('You cannot send a kind word to yourself, though you deserve one.'));
        }
        if ($body === '') {
            throw new InvalidArgumentException(__('Write a few words first.'));
        }
        if (mb_strlen($body) > $max) {
            throw new InvalidArgumentException(__('Kind words are short notes. Try keeping it under :max characters.', ['max' => $max]));
        }
        // Whoever can see their profile in full, under its privacy level, and never across a block.
        if ($this->blocks->between((string) $sender->getKey(), (string) $recipient->getKey()) || ! $this->directory->canSeeDetails($sender, $recipient)) {
            throw new InvalidArgumentException(__('This person cannot receive kind words right now.'));
        }

        $key = 'coven-kind-words:'.$sender->getKey();
        if (RateLimiter::tooManyAttempts($key, max(1, (int) config('coven.encouragement.kind_words_per_day', 10)))) {
            throw new InvalidArgumentException(__('You have sent a lot of kind words today. Save some for tomorrow.'));
        }
        RateLimiter::hit($key, 86400);

        return DB::transaction(function () use ($sender, $recipient, $body): KindWord {
            $note = KindWord::query()->create([
                'sender_profile_id' => $sender->getKey(),
                'recipient_profile_id' => $recipient->getKey(),
                'body' => $body,
            ]);

            $this->notifications->gather($recipient, GentleNotifications::KIND_WORD, $sender);

            return $note;
        });
    }

    /**
     * Notes kept for the recipient, newest first. A sender they have since blocked or muted,
     * or who blocked them, drops out (and comes back if they unmute).
     *
     * @return Builder<KindWord>
     */
    public function keptFor(Profile $recipient): Builder
    {
        return KindWord::query()->where('recipient_profile_id', $recipient->getKey())
            ->whereNotIn('sender_profile_id', [...$this->blocks->involving((string) $recipient->getKey()), ...$this->mutes->profileIds($recipient)])
            ->latest()->latest('id');
    }

    public function unreadCount(Profile $recipient): int
    {
        return $this->keptFor($recipient)->whereNull('read_at')->count();
    }

    public function maxLength(): int
    {
        return max(1, (int) config('coven.encouragement.kind_word_max_length', 500));
    }
}
