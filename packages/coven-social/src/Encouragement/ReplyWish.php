<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

/**
 * How a writer would like people to respond. Optional, and only ever an invitation:
 * nothing is enforced and nothing is said when a post has none.
 */
enum ReplyWish: string
{
    case Listening = 'listening';
    case Advice = 'advice';
    case Celebrate = 'celebrate';

    public function label(): string
    {
        return match ($this) {
            self::Listening => __('Just listening'),
            self::Advice => __('Advice welcome'),
            self::Celebrate => __('Celebrate with me'),
        };
    }

    /** The line under the option in the composer. */
    public function hint(): string
    {
        return match ($this) {
            self::Listening => __('Kind words, no fixing needed'),
            self::Advice => __('Ideas and experience are welcome'),
            self::Celebrate => __('Share in something good'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Listening => 'ear',
            self::Advice => 'lightbulb',
            self::Celebrate => 'sparkles',
        };
    }

    /** Chip colours, from the palette's calm, neutral and warm tones. */
    public function tint(): string
    {
        return match ($this) {
            self::Listening => 'bg-calm-soft/70 text-calm-text',
            self::Advice => 'bg-surface-sunken text-ink-muted',
            self::Celebrate => 'bg-warm-soft/70 text-warm-text',
        };
    }

    /** A short note above the replies, so a reader knows what would help before they write. */
    public function readerNote(string $name): string
    {
        return match ($this) {
            self::Listening => __(':name would like to be heard, not fixed. A few kind words go a long way.', ['name' => $name]),
            self::Advice => __(':name is open to ideas. Share what helped you, gently.', ['name' => $name]),
            self::Celebrate => __(':name has something good to share. Celebrate with them.', ['name' => $name]),
        };
    }

    /** The reply box placeholder. */
    public function replyPrompt(): string
    {
        return match ($this) {
            self::Listening => __('No fixing needed. Let them know you heard them…'),
            self::Advice => __('What helped you, if anything? Offer it gently…'),
            self::Celebrate => __('Celebrate with them…'),
        };
    }

    public static function tryFromInput(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
