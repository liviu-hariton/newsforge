<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\DriverFamily;

/**
 * The conversation with outside services, for support: what was sent and
 * received, with credentials and card data redacted. A failed write never
 * breaks the call it records.
 */
interface IntegrationLog
{
    /**
     * @param  array<array-key, mixed>|null  $request
     * @param  array<array-key, mixed>|null  $response
     */
    public function record(
        DriverFamily $family,
        string $driver,
        string $operation,
        ?string $reference = null,
        ?array $request = null,
        ?array $response = null,
        ?int $status = null,
        ?int $durationMs = null,
        ?string $error = null,
    ): void;
}
