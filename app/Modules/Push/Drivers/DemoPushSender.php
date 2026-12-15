<?php

declare(strict_types=1);

namespace App\Modules\Push\Drivers;

use App\Modules\Push\Contracts\PushSender;
use App\Modules\Push\Data\PushMessage;

/** For the demo: browsers can subscribe, but no alert leaves the server. */
final readonly class DemoPushSender implements PushSender
{
    public const string KEY = 'demo';

    public function send(array $targets, PushMessage $message): array
    {
        return [];
    }
}
