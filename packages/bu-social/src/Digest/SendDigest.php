<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** One member's digest, sent from the queue so a slow mail server never holds up the others. */
final class SendDigest implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Profile $recipient, public readonly CarbonImmutable $until) {}

    public function handle(DigestSender $sender): void
    {
        $sender->send($this->recipient, $this->until);
    }
}
