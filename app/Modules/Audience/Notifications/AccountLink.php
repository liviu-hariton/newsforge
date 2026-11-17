<?php

declare(strict_types=1);

namespace App\Modules\Audience\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The account e-mails: confirm the address, sign in with a link, choose a new
 * password. Sent in the reader's language; the link is the only action.
 */
final class AccountLink extends Notification
{
    use Queueable;

    /** @param 'verify'|'link'|'reset' $kind */
    public function __construct(
        public readonly string $kind,
        public readonly string $url,
        public readonly string $newsroom,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return new MailMessage()
            ->subject($this->text($this->kind.'_subject', ['newsroom' => $this->newsroom]))
            ->greeting($this->text('greeting'))
            ->line($this->text($this->kind.'_text', ['newsroom' => $this->newsroom, 'minutes' => 20]))
            ->action($this->text($this->kind.'_action'), $this->url)
            ->line($this->text('ignore'))
            ->salutation($this->newsroom);
    }

    /** @param array<string, string|int> $replace */
    private function text(string $key, array $replace = []): string
    {
        $text = __('audience.mail.'.$key, $replace);

        return is_string($text) ? $text : $key;
    }
}
