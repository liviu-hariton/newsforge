<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Esp;

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\SendResult;
use App\Modules\Platform\Data\DriverConfig;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Laravel's mailer as configured in .env (SMTP, Amazon SES, Postmark…): the default. */
final readonly class LaravelMailEsp implements EmailServiceProvider
{
    public function __construct(public ?DriverConfig $config = null) {}

    public function send(array $emails): array
    {
        $results = [];

        foreach ($emails as $email) {
            try {
                $sent = Mail::html($email->html, static function (Message $message) use ($email): void {
                    $message->to($email->to)->subject($email->subject)->text($email->text);
                    $message->from(config()->string('mail.from.address'), $email->fromName);

                    foreach ($email->headers as $name => $value) {
                        $message->getHeaders()->addTextHeader($name, $value);
                    }
                });
                $results[] = new SendResult(true, $sent?->getMessageId());
            } catch (Throwable $e) {
                report($e);
                $results[] = new SendResult(false, null, mb_substr($e->getMessage(), 0, 300));
            }
        }

        return $results;
    }
}
