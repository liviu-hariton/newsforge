<?php

declare(strict_types=1);

namespace App\Modules\Platform\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "You have an account in the newsroom's admin: choose your password." The link
 * is a password-reset link, valid as long as one (auth.passwords.users.expire).
 */
final class StaffInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $newsroom = config()->string('app.name');
        $minutes = config()->integer('auth.passwords.users.expire');

        return new MailMessage()
            ->subject((string) __('platform.invitation.subject', ['newsroom' => $newsroom]))
            ->greeting((string) __('platform.invitation.greeting', ['name' => $notifiable->name]))
            ->line((string) __('platform.invitation.intro', ['newsroom' => $newsroom]))
            ->action((string) __('platform.invitation.action'), route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line((string) __('platform.invitation.expiry', ['minutes' => $minutes]))
            ->line((string) __('platform.invitation.two_factor'))
            ->salutation((string) __('platform.invitation.salutation', ['newsroom' => $newsroom]));
    }
}
