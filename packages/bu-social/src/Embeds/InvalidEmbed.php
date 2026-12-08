<?php

declare(strict_types=1);

namespace bu\Social\Embeds;

use InvalidArgumentException;

/** A link that is not a video from an allowed site. The message is fit to show to the member. */
final class InvalidEmbed extends InvalidArgumentException
{
    public static function link(): self
    {
        $names = array_column((array) config('bu.embeds'), 'name');
        $list = count($names) > 1 ? implode(', ', array_slice($names, 0, -1)).' '.__('or').' '.end($names) : (string) ($names[0] ?? '');

        return new self(__('That is not a link we can play. Paste the address of a video from :sites.', ['sites' => $list]));
    }
}
