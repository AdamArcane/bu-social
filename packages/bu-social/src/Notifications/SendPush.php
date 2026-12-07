<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use RuntimeException;

/**
 * Pushes one notification to every device the member turned push on for. What goes over the wire
 * is the site name, one generic sentence for the kind and a link: no names, no post text.
 */
final class SendPush implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly string $profileId, public readonly Alert $alert) {}

    public function handle(WebPush $push, PushSubscriptions $subscriptions): void
    {
        $payload = json_encode([
            'title' => config('bu.brand.name'),
            'body' => $this->alert->kind->pushBody(),
            'url' => $this->alert->url,
            'tag' => $this->alert->kind->value,
        ], JSON_THROW_ON_ERROR);

        foreach ($subscriptions->for($this->profileId) as $device) {
            $push->queueNotification(Subscription::create([
                'endpoint' => $device->endpoint,
                'publicKey' => $device->public_key,
                'authToken' => $device->auth_token,
                'contentEncoding' => 'aes128gcm',
            ]), $payload);
        }

        $failures = [];

        foreach ($push->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                $subscriptions->forgetExpired($report->getEndpoint());
            } elseif (! $report->isSuccess()) {
                $failures[] = $report->getReason();
            }
        }

        if ($failures !== []) {
            throw new RuntimeException('Web push failed: '.implode('; ', $failures));
        }
    }
}
