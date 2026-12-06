<?php

declare(strict_types=1);

namespace Coven\Social\Support;

/**
 * How a group looks: an icon and a soft tint from the palette, so each group is
 * recognisable at a glance. A group with an uploaded icon shows that image instead
 * of the glyph and keeps the tint for its page band.
 */
final class GroupStyle
{
    /** @return array{icon: string, tone: string, tint: string, band: string, image: ?string} */
    public static function for(string $slug, mixed $iconPath = null): array
    {
        $style = match ($slug) {
            'the-front-porch' => ['home', 'calm'],
            'small-wins' => ['sprout', 'warm'],
            'work-in-progress' => ['pen', 'sand'],
            'the-making-table' => ['hammer', 'warm'],
            'after-hours' => ['moon', 'deep'],
            'outside-for-a-minute' => ['sun', 'calm'],
            'pass-the-plate' => ['utensils', 'sand'],
            'good-company' => ['heart', 'calm'],
            default => ['users', 'sand'],
        };

        [$icon, $tone] = $style;

        return [
            'icon' => $icon,
            'tone' => $tone,
            'image' => GroupIcon::url($iconPath),
            'tint' => match ($tone) {
                'calm' => 'bg-calm-soft text-calm-text',
                'warm' => 'bg-warm-soft text-warm-text',
                'deep' => 'bg-ink text-on-ink',
                default => 'bg-surface-sunken text-ink-muted',
            },
            'band' => match ($tone) {
                'calm' => 'from-calm-soft to-canvas',
                'warm' => 'from-warm-soft to-canvas',
                'deep' => 'from-bu-ink to-bu-plum',
                default => 'from-surface-sunken to-canvas',
            },
        ];
    }
}
