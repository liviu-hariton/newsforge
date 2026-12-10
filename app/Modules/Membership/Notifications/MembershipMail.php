<?php

declare(strict_types=1);

namespace App\Modules\Membership\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** What a member is told by e-mail: welcome, a renewal that did not go through. In their language. */
final class MembershipMail extends Notification
{
    use Queueable;

    /**
     * @param  'started'|'renewal_failed'|'donated'|'donated_monthly'|'donation_link'|'donation_stopped'  $kind
     * @param  array<string, string>  $replace
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $url,
        public readonly string $language,
        public readonly array $replace = [],
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return new MailMessage()
            ->subject($this->text('subject'))
            ->line($this->text('text'))
            ->action($this->text('action'), $this->url)
            ->line($this->text('footer'));
    }

    private function text(string $part): string
    {
        $text = __('membership.mail.'.$this->kind.'.'.$part, $this->replace, $this->language);

        return is_string($text) ? $text : '';
    }
}
