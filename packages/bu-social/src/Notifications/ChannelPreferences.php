<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A member's own choice, per kind of notification and per channel. Only choices they made are
 * stored; anything else is the kind's default.
 */
final class ChannelPreferences
{
    private const TABLE = 'BU_notification_preferences';

    public function enabled(string $profileId, Kind $kind, Channel $channel): bool
    {
        if (! in_array($channel, $kind->channels(), true)) {
            return false;
        }

        $value = DB::table(self::TABLE)->where(['profile_id' => $profileId, 'kind' => $kind->value, 'channel' => $channel->value])->value('enabled');

        return $value === null ? $kind->defaultOn($channel) : (bool) $value;
    }

    public function set(string $profileId, Kind $kind, Channel $channel, bool $enabled): void
    {
        if (! in_array($channel, $kind->channels(), true)) {
            throw new InvalidArgumentException("{$kind->value} is never sent through {$channel->value}.");
        }

        $now = now();

        DB::table(self::TABLE)->upsert(
            [['profile_id' => $profileId, 'kind' => $kind->value, 'channel' => $channel->value, 'enabled' => $enabled, 'created_at' => $now, 'updated_at' => $now]],
            ['profile_id', 'kind', 'channel'],
            ['enabled', 'updated_at'],
        );
    }

    /** Turn a channel on for every kind that may use it. */
    public function enableEverywhere(string $profileId, Channel $channel): void
    {
        foreach (Kind::tunable() as $kind) {
            if (in_array($channel, $kind->channels(), true)) {
                $this->set($profileId, $kind, $channel, true);
            }
        }
    }

    /** @return array<string, array<string, bool>> kind => channel => on, for the channels each kind may use */
    public function all(string $profileId): array
    {
        $matrix = [];

        foreach (Kind::tunable() as $kind) {
            foreach ($kind->channels() as $channel) {
                $matrix[$kind->value][$channel->value] = $this->enabled($profileId, $kind, $channel);
            }
        }

        return $matrix;
    }
}
