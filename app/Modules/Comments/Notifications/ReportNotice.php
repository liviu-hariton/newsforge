<?php

declare(strict_types=1);

namespace App\Modules\Comments\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To whoever reported a comment: the receipt (DSA Art. 16(4)), then the decision and how to contest it (Art. 16(5)). */
final class ReportNotice extends Notification
{
    use Queueable;

    /** @param 'received'|'actioned'|'dismissed' $kind */
    public function __construct(public readonly string $kind, public readonly int $reportId, public readonly string $language, public readonly ?string $note = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = fn (string $key): string => (string) __('comments.notice.'.$this->kind.'.'.$key, ['reference' => (string) $this->reportId], $this->language);
        $mail = new MailMessage()->subject($t('subject'))->line($t('text'));

        if ($this->note !== null && $this->note !== '') {
            $mail->line(__('comments.notice.note', [], $this->language).' '.$this->note);
        }

        return $this->kind === 'received' ? $mail : $mail->line((string) __('comments.notice.redress', ['reference' => (string) $this->reportId], $this->language));
    }
}
