<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Install;

use App\Modules\Platform\Contracts\Newsroom;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Message;
use Throwable;

/**
 * A short message through the configured mailer, so the person installing
 * sees mail arrive before readers depend on it. Returns the error, if any.
 */
final readonly class SendTestMail
{
    public function __construct(private Mailer $mailer, private Newsroom $newsroom) {}

    public function handle(string $to): ?string
    {
        $name = $this->newsroom->identity()->name;

        try {
            $this->mailer->raw(__('platform.install.mail.test_body', ['name' => $name, 'url' => url('/')]), static function (Message $message) use ($to, $name): void {
                $message->to($to)->subject(__('platform.install.mail.test_subject', ['name' => $name]));
            });
        } catch (Throwable $throwable) {
            return $throwable->getMessage();
        }

        return null;
    }
}
