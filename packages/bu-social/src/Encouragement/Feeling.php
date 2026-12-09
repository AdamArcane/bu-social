<?php

declare(strict_types=1);

namespace bu\Social\Encouragement;

/**
 * The words a member can pick in a private check-in. No scores and no "good" or "bad"
 * ordering: each is simply a way a day can feel.
 */
enum Feeling: string
{
    case Joyful = 'joyful';
    case Peaceful = 'peaceful';
    case Hopeful = 'hopeful';
    case Grateful = 'grateful';
    case Tired = 'tired';
    case Anxious = 'anxious';
    case Frustrated = 'frustrated';
    case Heavy = 'heavy';

    public function label(): string
    {
        return match ($this) {
            self::Joyful => __('Joyful'),
            self::Peaceful => __('Peaceful'),
            self::Hopeful => __('Hopeful'),
            self::Grateful => __('Grateful'),
            self::Tired => __('Tired'),
            self::Anxious => __('Anxious'),
            self::Frustrated => __('Frustrated'),
            self::Heavy => __('Heavy'),
        };
    }

    /** What the card says back once you have checked in. */
    public function response(): string
    {
        return match ($this) {
            self::Joyful => __('That is a gift. Hold on to it.'),
            self::Peaceful => __('Peace is worth noticing. Stay there awhile.'),
            self::Hopeful => __('Hold on to that. It is yours.'),
            self::Grateful => __('That is worth noticing. Maybe someone would like to hear it.'),
            self::Tired => __('Rest counts. Nothing here needs you to keep up.'),
            self::Anxious => __('That is a lot to carry. Go gently with yourself today.'),
            self::Frustrated => __('That is hard. Be patient with yourself.'),
            self::Heavy => __('Thank you for being honest with yourself. You do not have to carry it alone.'),
        };
    }

    /** Days when company might help: the card offers to ask for it, never pushes. */
    public function mightWantCompany(): bool
    {
        return in_array($this, [self::Tired, self::Anxious, self::Frustrated, self::Heavy], true);
    }

    public function tint(): string
    {
        return match ($this) {
            self::Joyful => 'bg-joyful text-joyful-text',
            self::Peaceful => 'bg-peaceful text-peaceful-text',
            self::Hopeful => 'bg-hopeful text-hopeful-text',
            self::Grateful => 'bg-grateful text-grateful-text',
            self::Tired => 'bg-tired text-tired-text',
            self::Anxious => 'bg-anxious text-anxious-text',
            self::Frustrated => 'bg-frustrated text-frustrated-text',
            self::Heavy => 'bg-heavy text-heavy-text',
        };
    }
}
