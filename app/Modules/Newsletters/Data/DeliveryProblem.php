<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Data;

/** A provider's report that an address refused mail for good (hard bounce) or marked it as spam (complaint). */
final readonly class DeliveryProblem
{
    public function __construct(public string $email, public string $kind) {}
}
