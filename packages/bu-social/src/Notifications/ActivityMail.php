<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** One short, kind email: what happened, a way to look, and a way to change what we send. */
final class ActivityMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Alert $alert) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: rtrim($this->alert->line, '.'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'bu::mail.activity', with: [
            'line' => $this->alert->line,
            'url' => $this->alert->url,
            'detail' => $this->alert->detail,
            'cta' => $this->alert->cta ?? __('Take a look'),
            'mandatory' => $this->alert->kind->isMandatory(),
            'kind' => $this->alert->kind->label(),
            'settingsUrl' => route('bu.settings.notifications'),
            'brand' => config('bu.brand.name'),
        ]);
    }
}
