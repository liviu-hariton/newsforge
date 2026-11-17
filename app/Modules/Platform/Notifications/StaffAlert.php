<?php

declare(strict_types=1);

namespace App\Modules\Platform\Notifications;

use App\Models\User;
use App\Modules\Platform\Data\AlertType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One staff notification: in the admin's bell always, by e-mail and in the
 * browser as the person chose. Queued, so a slow mail server never holds up
 * the action that caused it.
 */
final class StaffAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly AlertType $type,
        public readonly string $title,
        public readonly ?string $body,
        public readonly string $url,
        public readonly ?string $by,
    ) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->wantsAlert($this->type, 'mail')) {
            $channels[] = 'mail';
        }

        if ($notifiable->wantsAlert($this->type, 'browser') && config('broadcasting.default') !== 'null') {
            $channels[] = 'broadcast';
        }

        return $channels;
    }

    /** @return array{type: string, title: string, body: string|null, url: string, by: string|null} */
    public function toArray(User $notifiable): array
    {
        return ['type' => $this->type->value, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'by' => $this->by];
    }

    public function toBroadcast(User $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    public function toMail(User $notifiable): MailMessage
    {
        $subject = $this->type->label().': '.$this->title;

        return (new MailMessage)
            ->subject($subject)
            ->greeting(self::plain($this->title))
            ->line(self::plain($this->body ?? ''))
            ->action((string) __('platform.alerts.open'), $this->url)
            ->line((string) __('platform.alerts.mail_footer'));
    }

    /**
     * Headlines and notes are written by staff: in a Markdown e-mail they must
     * stay text, never become links, images or markup.
     */
    public static function plain(string $text): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+!<>|~])/', '\\\\$1', $text);
    }

    /** Broadcast as soon as possible, but after the database row exists. */
    public function broadcastType(): string
    {
        return 'staff.alert';
    }
}
