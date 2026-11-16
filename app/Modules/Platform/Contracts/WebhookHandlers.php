<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\DriverFamily;

/** Which module handles each family's webhooks (/webhooks/{family}/{driver}). */
interface WebhookHandlers
{
    /** @param class-string<WebhookHandler> $handler */
    public function register(DriverFamily $family, string $handler): void;

    public function for(DriverFamily $family): ?WebhookHandler;
}
