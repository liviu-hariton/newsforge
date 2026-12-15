<?php

declare(strict_types=1);

namespace App\Modules\Push\Data;

/** One browser's subscription, as the push service needs it. */
final readonly class PushTarget
{
    public function __construct(
        public int $id,
        public string $endpoint,
        public string $p256dh,
        public string $auth,
    ) {}
}
