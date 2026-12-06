<?php

declare(strict_types=1);

namespace Coven\Social\Live;

use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sends nudges after the response, and never lets a missing or unreachable websocket server get
 * in the way of posting or sending: members then simply get the polling behaviour.
 */
final class Nudger
{
    /** Coven's own broadcasting connection, so upstream modules' broadcasts stay on the default. */
    public const CONNECTION = 'coven';

    public const NOTIFICATIONS = 'notifications';

    public const FEED = 'feed';

    public const CONVERSATION = 'conversation';

    /** Channels per broadcast, the websocket server's own limit. */
    private const CHUNK = 100;

    public static function channel(string $profileId): string
    {
        return 'coven.live.'.$profileId;
    }

    public static function websocketConfigured(): bool
    {
        return (bool) config('coven.live.enabled', true)
            && filled(config('broadcasting.connections.'.self::CONNECTION.'.key'))
            && filled(config('broadcasting.connections.'.self::CONNECTION.'.secret'))
            && filled(config('broadcasting.connections.'.self::CONNECTION.'.app_id'));
    }

    /** @param  iterable<mixed>  $profileIds */
    public function send(iterable $profileIds, string $type, ?string $subject = null): void
    {
        if (! self::websocketConfigured()) {
            return;
        }

        $ids = collect($profileIds)->map(fn (mixed $id): string => (string) $id)->filter()->unique()->values()->all();

        if ($ids === []) {
            return;
        }

        defer(function () use ($ids, $type, $subject): void {
            foreach (array_chunk($ids, self::CHUNK) as $chunk) {
                try {
                    event(new Nudge($chunk, $type, $subject));
                } catch (Throwable $exception) {
                    Log::warning('Live update not sent; members will see it on their next check.', ['type' => $type, 'error' => $exception->getMessage()]);

                    return;
                }
            }
        });
    }
}
