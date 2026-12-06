<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

/**
 * The words a member can pick in a private check-in. No scores and no "good" or "bad"
 * ordering: each is simply a way a day can feel.
 */
enum Feeling: string
{
    case Steady = 'steady';
    case Hopeful = 'hopeful';
    case Grateful = 'grateful';
    case Tired = 'tired';
    case Anxious = 'anxious';
    case Heavy = 'heavy';

    public function label(): string
    {
        return match ($this) {
            self::Steady => __('Steady'),
            self::Hopeful => __('Hopeful'),
            self::Grateful => __('Grateful'),
            self::Tired => __('Tired'),
            self::Anxious => __('Anxious'),
            self::Heavy => __('Heavy'),
        };
    }

    /** What the card says back once you have checked in. */
    public function response(): string
    {
        return match ($this) {
            self::Steady => __('Steady is good. Thank you for checking in with yourself.'),
            self::Hopeful => __('Hold on to that. It is yours.'),
            self::Grateful => __('That is worth noticing. Maybe someone would like to hear it.'),
            self::Tired => __('Rest counts. Nothing here needs you to keep up.'),
            self::Anxious => __('That is a lot to carry. Go gently with yourself today.'),
            self::Heavy => __('Thank you for being honest with yourself. You do not have to carry it alone.'),
        };
    }

    /** Days when company might help: the card offers to ask for it, never pushes. */
    public function mightWantCompany(): bool
    {
        return in_array($this, [self::Tired, self::Anxious, self::Heavy], true);
    }

    public function tint(): string
    {
        return $this->mightWantCompany() ? 'bg-warm-soft/70 text-warm-text' : 'bg-calm-soft/70 text-calm-text';
    }
}
