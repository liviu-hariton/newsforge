<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Esp;

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Newsletters\Data\SendResult;
use App\Modules\Platform\Data\DriverConfig;

/** For the demo newsroom: every e-mail counts as sent, none leaves. */
final readonly class DemoEsp implements EmailServiceProvider
{
    public function __construct(public ?DriverConfig $config = null) {}

    public function send(array $emails): array
    {
        return array_map(static fn (OutgoingEmail $email): SendResult => new SendResult(true, 'demo-'.hash('xxh128', $email->to.$email->subject)), $emails);
    }
}
