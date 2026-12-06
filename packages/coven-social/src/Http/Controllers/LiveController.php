<?php

declare(strict_types=1);

namespace Coven\Social\Http\Controllers;

use Coven\Social\Live\Nudger;
use Coven\Social\Live\Preferences;
use Coven\Social\Support\Navigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** The small endpoints the live-updates script talks to. */
final class LiveController
{
    /** The nav counts, for the badge. Cheap enough to poll. */
    public function counts(): JsonResponse
    {
        return response()->json(Navigation::liveCounts())->header('Cache-Control', 'no-store');
    }

    /** The member's "Live updates" switch. */
    public function preference(Request $request, Preferences $preferences): JsonResponse
    {
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $preferences->setLiveUpdates((string) $this->viewer()->getKey(), (bool) $enabled);

        return response()->json(['enabled' => (bool) $enabled]);
    }

    /**
     * Signs a websocket subscription. Only the member's own channel is ever allowed, and the
     * channel is defined here rather than at boot so ordinary requests never build a client.
     */
    public function auth(Request $request): mixed
    {
        abort_unless(Nudger::websocketConfigured(), 404);

        $broadcaster = Broadcast::connection(Nudger::CONNECTION);
        $broadcaster->channel(Nudger::channel('{profile}'), static fn (object $user, string $profile): bool => Profile::query()
            ->whereKey($profile)->where('user_id', $user->getAuthIdentifier())->exists());

        // Throws AccessDeniedHttpException (403) for anyone else's channel.
        return $broadcaster->auth($request);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
