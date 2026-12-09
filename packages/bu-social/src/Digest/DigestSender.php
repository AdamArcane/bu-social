<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Sends the digest, and only the digest, through its own Postmark mailer. Ordinary notification
 * email keeps using the app's default mailer; the token and stream here are never shared with it.
 */
final readonly class DigestSender
{
    public const MAILER = 'digest';

    public function __construct(private DigestSettings $settings, private DigestBuilder $builder) {}

    /** Throws when Postmark is not fully set up. Called before anything is sent, or even prepared. */
    public function assertConfigured(): void
    {
        foreach (['postmark_token', 'from_address', 'message_stream'] as $required) {
            if (blank($this->settings->{$required})) {
                throw DigestNotConfigured::incomplete();
            }
        }
    }

    /** Builds and sends the member's digest. False, and nothing sent, when it has nothing to say and $always is off. */
    public function send(Profile $recipient, CarbonImmutable $until, bool $always = false): bool
    {
        $this->assertConfigured();

        $digest = $this->builder->for($recipient, $until);

        if (! $always && $digest->isEmpty()) {
            return false;
        }

        $this->mailer()->to($recipient->user)->send(new DigestMail($recipient, $digest, $this->settings));

        return true;
    }

    /** Named for the token and stream, so changing either builds a fresh mailer even in a worker that has run for days. */
    public function mailerName(): string
    {
        return self::MAILER.'-'.substr(sha1($this->settings->postmark_token.'|'.$this->settings->message_stream), 0, 12);
    }

    private function mailer(): Mailer
    {
        config(['mail.mailers.'.$this->mailerName() => [
            'transport' => 'postmark',
            'token' => $this->settings->postmark_token,
            'message_stream_id' => $this->settings->message_stream,
        ]]);

        return Mail::mailer($this->mailerName());
    }
}
