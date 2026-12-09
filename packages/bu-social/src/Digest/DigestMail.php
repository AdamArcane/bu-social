<?php

declare(strict_types=1);

namespace bu\Social\Digest;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** The digest itself. Sent straight through the digest mailer by SendDigest, never queued on its own. */
final class DigestMail extends Mailable
{
    public function __construct(
        public readonly Profile $recipient,
        public readonly Digest $digest,
        private readonly DigestSettings $settings,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) $this->settings->from_address, (string) $this->settings->from_name),
            subject: __('bu::digest.subject', ['brand' => config('bu.brand.name'), 'period' => $this->digest->frequency->word()]),
        );
    }

    public function headers(): Headers
    {
        $url = $this->unsubscribeUrl();

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$url.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        $user = $this->recipient->user;
        $escape = fn (string $text): string => addcslashes($text, '\\`*_[]<>#|');

        return new Content(markdown: 'bu::mail.digest', with: [
            'digest' => new Digest(
                $this->digest->frequency,
                $this->digest->posts === null ? null : array_map(fn (array $post): array => array_map($escape, $post), $this->digest->posts),
                $this->digest->newMembers === null ? null : array_map($escape, $this->digest->newMembers),
                $this->digest->groups === null ? null : array_map($escape, $this->digest->groups),
            ),
            'name' => $escape(strtok((string) ($user?->getAttribute('name') ?: $this->recipient->handle), ' ')),
            'period' => $this->digest->frequency->word(),
            'brand' => config('bu.brand.name'),
            'homeUrl' => route('bu.home'),
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }

    /** Signed, so it works without signing in and cannot be made up for someone else. */
    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('bu.digest.unsubscribe', ['profile' => (string) $this->recipient->getKey()]);
    }
}
