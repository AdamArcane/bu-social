<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Coven\Social\Support\Avatar;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** Turns messaging models into the plain arrays the views render. */
final class Presenter
{
    /** @return array{id: string, name: string, handle: string, avatar: ?string, url: string} */
    public static function person(Profile $profile): array
    {
        $user = $profile->getRelation('user');

        return [
            'id' => (string) $profile->getKey(),
            'name' => $user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'avatar' => Avatar::url($profile, $user),
            'url' => route('coven.profile', ['handle' => $profile->handle]),
        ];
    }

    /** @return array{id: string, url: string, name: string, avatar: ?string, preview: string, fromYou: bool, when: string, whenIso: string, unread: int, muted: bool} */
    public static function summary(ConversationSummary $summary): array
    {
        $people = array_map(self::person(...), $summary->others);
        $message = $summary->lastMessage;

        return [
            'id' => $summary->id,
            'url' => route('coven.messages.show', ['conversation' => $summary->id]),
            'name' => collect($people)->pluck('name')->join(', ', ' & '),
            'avatar' => $people[0]['avatar'],
            'preview' => $message->trashed()
                ? __('Message removed')
                : Str::limit(Str::squish((string) $message->displayBody()), 110),
            'fromYou' => $summary->lastFromViewer,
            'when' => self::shortTime($summary->lastAt()),
            'whenIso' => $summary->lastAt()->toAtomString(),
            'unread' => $summary->unread,
            'muted' => $summary->muted,
        ];
    }

    /** @return array{id: string, mine: bool, sender: string, body: ?HtmlString, removed: bool, time: string, iso: string, day: string} */
    public static function message(Message $message, string $viewerId): array
    {
        $at = Carbon::parse($message->created_at);

        return [
            'id' => (string) $message->getKey(),
            'mine' => (string) $message->sender_profile_id === $viewerId,
            'sender' => (string) $message->sender_profile_id,
            'body' => $message->trashed() ? null : self::linkify((string) $message->displayBody()),
            'removed' => $message->trashed(),
            'time' => $at->translatedFormat('g:i A'),
            'iso' => $at->toAtomString(),
            'day' => self::day($at),
        ];
    }

    /** "3:41 PM" today, "Tue" this week, "Dec 2" this year, "Dec 2, 2025" before. */
    public static function shortTime(Carbon $at): string
    {
        $at = $at->copy()->setTimezone(config('app.timezone'));

        return match (true) {
            $at->isToday() => $at->translatedFormat('g:i A'),
            $at->greaterThan(now()->subDays(6)->startOfDay()) => $at->translatedFormat('D'),
            $at->isCurrentYear() => $at->translatedFormat('M j'),
            default => $at->translatedFormat('M j, Y'),
        };
    }

    public static function day(Carbon $at): string
    {
        return match (true) {
            $at->isToday() => __('Today'),
            $at->isYesterday() => __('Yesterday'),
            $at->greaterThan(now()->subDays(6)->startOfDay()) => $at->translatedFormat('l'),
            $at->isCurrentYear() => $at->translatedFormat('l, F j'),
            default => $at->translatedFormat('F j, Y'),
        };
    }

    /** Escapes the text, then turns web addresses into links that open in a new tab. */
    public static function linkify(string $text): HtmlString
    {
        $escaped = e($text);

        $linked = preg_replace_callback(
            '~\bhttps?://(?:(?!&quot;|&#039;|&lt;|&gt;)\S)+~i',
            function (array $match): string {
                $url = rtrim($match[0], '.,;:!?)]');
                $rest = substr($match[0], strlen($url));

                return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer nofollow ugc" class="underline decoration-1 underline-offset-2">'.$url.'</a>'.$rest;
            },
            $escaped,
        );

        return new HtmlString($linked ?? $escaped);
    }
}
