<?php

declare(strict_types=1);

namespace App\Modules\Push\Contracts;

use App\Modules\Push\Data\PushMessage;
use App\Modules\Push\Data\PushTarget;

/** A Push driver: delivers one message to many browsers and says which of them are gone for good. */
interface PushSender
{
    /**
     * @param  list<PushTarget>  $targets
     * @return list<int> ids of the subscriptions the push service says no longer exist
     */
    public function send(array $targets, PushMessage $message): array;
}
