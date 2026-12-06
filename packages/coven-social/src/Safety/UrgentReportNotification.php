<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

/**
 * Sent to moderators when someone reports that they are worried about another member.
 * It names no one in the subject line, since email previews are often seen by others.
 */
final class UrgentReportNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Report $report) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $brand = (string) config('coven.brand.name');
        $where = match ($this->report->target_type) {
            'post' => __('a post'),
            'discussion' => __('a group discussion'),
            'reply' => __('a group reply'),
            'profile' => __('a profile'),
            default => __('a message'),
        };

        $mail = (new MailMessage())
            ->subject(__(':brand: someone is worried about a member', ['brand' => $brand]))
            ->greeting(__('A member is worried about someone'))
            ->line(__('Someone on :brand reported :where because they are worried about the person who wrote it. Please look as soon as you reasonably can.', ['brand' => $brand, 'where' => $where]));

        if (filled($this->report->details)) {
            $mail->line(__('They added: “:details”', ['details' => (string) $this->report->details]));
        }

        if (Route::has('coven.safety.reports')) {
            $mail->action(__('Open the report'), route('coven.safety.reports', ['report' => $this->report->getKey()]));
        }

        return $mail->line(__('If you believe someone is in immediate danger, contact local emergency services.'));
    }
}
