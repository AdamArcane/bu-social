<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use bu\Social\Encouragement\MemberClock;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Runs every hour. Queues the digest for each member whose own clock reads 9 AM on the send day,
 * once per period: the period is recorded the moment it is queued, so another run never repeats it.
 * Does nothing while an admin has the digest switched off.
 */
final class SendDigests extends Command
{
    protected $signature = 'bu:send-digests';

    protected $description = 'Queue the digest for members whose local time is 9 AM on a send day';

    public function handle(DigestSettings $settings, DigestSender $sender, DigestPreferences $preferences): int
    {
        if (! $settings->enabled) {
            return self::SUCCESS;
        }

        $sender->assertConfigured();
        $frequency = $settings->cadence();

        Profile::query()
            ->where('lifecycle_state', 'active')
            ->whereHas('user', fn (Builder $users) => $users->whereNotNull('onboarding_completed_at'))
            ->with('user')
            ->each(function (Profile $profile) use ($frequency, $preferences): void {
                $local = MemberClock::now($profile->user);

                if ($frequency->isDue($local) && $preferences->wants((string) $profile->getKey()) && $preferences->claim((string) $profile->getKey(), $frequency->period($local))) {
                    SendDigest::dispatch($profile, $local);
                }
            });

        return self::SUCCESS;
    }
}
