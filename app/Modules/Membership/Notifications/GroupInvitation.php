<?php

declare(strict_types=1);

namespace App\Modules\Membership\Notifications;

use App\Modules\Membership\Models\GroupInvite;
use App\Modules\Platform\Contracts\Newsroom;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The link to take a seat on a group plan. */
final class GroupInvitation extends Notification
{
    use Queueable;

    public function __construct(public readonly string $group, public readonly string $token, public readonly string $language) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function url(): string
    {
        return url(($this->language === 'ro' ? 'acces-grup' : 'group-access').'/'.$this->token);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $newsroom = resolve(Newsroom::class)->identity($this->language)->name;

        return new MailMessage()
            ->subject((string) __('membership.groups.mail.subject', ['newsroom' => $newsroom], $this->language))
            ->line((string) __('membership.groups.mail.text', ['group' => $this->group, 'newsroom' => $newsroom], $this->language))
            ->action((string) __('membership.groups.mail.action', [], $this->language), $this->url())
            ->line((string) __('membership.groups.mail.expires', ['days' => GroupInvite::DAYS], $this->language));
    }
}
