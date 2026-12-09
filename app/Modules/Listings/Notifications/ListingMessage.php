<?php

declare(strict_types=1);

namespace App\Modules\Listings\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message to a listing's author through the site (PLAN › Listings: the
 * seller's e-mail stays hidden): an answer to a classified, a question about
 * an event, an application for a job with an optional CV. Replies go
 * straight to the sender. Nothing of it is kept.
 */
final class ListingMessage extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $url,
        public readonly string $senderName,
        public readonly string $senderEmail,
        public readonly ?string $senderPhone,
        public readonly string $body,
        public readonly string $site,
        public readonly string $language,
        /** @var array{name: string, mime: string, data: string}|null */
        public readonly ?array $attachment = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = fn (string $key): string => (string) __('listings.message.'.$key, ['title' => $this->title, 'site' => $this->site, 'name' => $this->senderName], $this->language);
        $mail = new MailMessage()
            ->subject($t($this->kind.'_subject'))
            ->replyTo($this->senderEmail, $this->senderName)
            ->line($t($this->kind.'_intro'))
            ->line($this->body)
            ->line($t('from').' '.$this->senderName.' <'.$this->senderEmail.'>'.($this->senderPhone !== null ? ' · '.$this->senderPhone : ''))
            ->action($t('open'), $this->url)
            ->line($t('relay'));

        if ($this->attachment !== null) {
            $mail->attachData($this->attachment['data'], $this->attachment['name'], ['mime' => $this->attachment['mime']]);
        }

        return $mail;
    }
}
