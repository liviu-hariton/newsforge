<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the reader who asked: the story that answers the question. Sent once,
 * then the address is erased. The question itself is not quoted: anyone can
 * type any address into the form, so the mail carries only the newsroom's
 * own words and story, never text a stranger wrote.
 */
final class QuestionAnswered extends Notification
{
    use Queueable;

    public function __construct(public readonly string $askedOn, public readonly string $headline, public readonly string $url, public readonly string $language) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return new MailMessage()
            ->subject((string) __('engagement.questions.mail.subject', [], $this->language))
            ->line((string) __('engagement.questions.mail.text', ['date' => $this->askedOn], $this->language))
            ->action($this->headline, $this->url)
            ->line((string) __('engagement.questions.mail.erased', [], $this->language));
    }
}
