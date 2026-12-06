<?php

declare(strict_types=1);

namespace Coven\Social\Live;

use Illuminate\Contracts\Auth\Authenticatable;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Throwable;

/** What the browser needs to keep a member's pages current, read from a meta tag. */
final readonly class ClientConfig
{
    public function __construct(private Preferences $preferences) {}

    /**
     * Null when live updates are off for everyone or nobody is signed in.
     *
     * @return array{enabled: bool, countsUrl: string, preferenceUrl: string, poll: array<string, int>, socket: array{key: string, channel: string, authUrl: string, path: string}|null}|null
     */
    public function for(?Authenticatable $user): ?array
    {
        if ($user === null || ! config('coven.live.enabled', true)) {
            return null;
        }

        try {
            $profileId = (string) app(GetProfile::class)->forUser((int) $user->getAuthIdentifier())->getKey();
        } catch (Throwable) {
            return null;
        }

        return [
            'enabled' => $this->preferences->liveUpdates($profileId),
            'countsUrl' => route('coven.live.counts'),
            'preferenceUrl' => route('coven.live.preference'),
            'poll' => array_map(intval(...), (array) config('coven.live.poll', [])),
            'socket' => Nudger::websocketConfigured() ? [
                'key' => (string) config('broadcasting.connections.'.Nudger::CONNECTION.'.key'),
                'channel' => Nudger::channel($profileId),
                'authUrl' => route('coven.live.auth'),
                'path' => (string) config('coven.live.socket_path', '/coven-live'),
            ] : null,
        ];
    }

    public static function pollSeconds(string $surface): int
    {
        return max(5, (int) config('coven.live.poll.'.$surface, 60));
    }
}
