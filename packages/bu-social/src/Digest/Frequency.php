<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use Carbon\CarbonImmutable;

/** How often the digest goes out, always on a Monday at 9 AM where the member is. */
enum Frequency: string
{
    case Monthly = 'monthly';
    case Weekly = 'weekly';

    public const SEND_HOUR = 9;

    public function label(): string
    {
        return __('bu::digest.frequency.'.$this->value.'.label');
    }

    /** The word the email uses for the stretch it covers: "month" or "week". */
    public function word(): string
    {
        return __('bu::digest.frequency.'.$this->value.'.word');
    }

    /** Whether this local moment is when the digest goes out: weekly on every Monday, monthly on the first. */
    public function isDue(CarbonImmutable $local): bool
    {
        return $local->hour === self::SEND_HOUR && $local->isMonday() && ($this === self::Weekly || $local->day <= 7);
    }

    /** The period a send belongs to, so it is never sent twice. */
    public function period(CarbonImmutable $local): string
    {
        return match ($this) {
            self::Monthly => $local->format('Y-m'),
            self::Weekly => $local->format('o-\WW'),
        };
    }

    /** Where the digest's content starts. */
    public function since(CarbonImmutable $until): CarbonImmutable
    {
        return match ($this) {
            self::Monthly => $until->subMonth(),
            self::Weekly => $until->subWeek(),
        };
    }
}
