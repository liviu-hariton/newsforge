<?php

declare(strict_types=1);

namespace App\Modules\Listings\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To whoever reported a listing (DSA Art. 16): the receipt, then the decision and how to contest it. */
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
        $t = fn (string $key): string => (string) __('listings.report_notice.'.$key, ['reference' => (string) $this->reportId], $this->language);
        $mail = new MailMessage()->subject($t($this->kind.'.subject'))->line($t($this->kind.'.text'));

        if ($this->note !== null && $this->note !== '') {
            $mail->line($t('note').' '.$this->note);
        }

        return $this->kind === 'received' ? $mail : $mail->line($t('redress'));
    }
}
