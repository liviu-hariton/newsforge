<?php

declare(strict_types=1);

namespace App\Modules\Comments\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The statement of reasons for a removed comment (DSA Art. 17): what was
 * decided, the facts, the ground (the community rules, or the law), that a
 * person decided, and how to contest it.
 */
final class StatementOfReasons extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $decisionId,
        public readonly string $comment,
        public readonly string $ground,
        public readonly string $category,
        public readonly ?string $explanation,
        public readonly string $language,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = fn (string $key, string $category = ''): string => (string) __('comments.statement.'.$key, ['category' => $category], $this->language);

        $mail = new MailMessage()
            ->subject($t('subject'))
            ->line($t('decision'))
            ->line($t('your_comment').' „'.mb_strimwidth($this->comment, 0, 300, '…').'”')
            ->line($t('ground_'.$this->ground, (string) __('comments.categories.'.$this->category, [], $this->language)));

        if ($this->explanation !== null && $this->explanation !== '') {
            $mail->line($t('facts').' '.$this->explanation);
        }

        return $mail->line($t('human'))->line((string) __('comments.statement.redress', ['reference' => (string) $this->decisionId], $this->language));
    }
}
