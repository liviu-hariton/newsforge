<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** How the invoicing service knows an invoice: series and number, and its own id when it has one. */
final readonly class InvoiceReference
{
    public function __construct(
        public string $series,
        public string $number,
        public ?string $externalId = null,
    ) {}
}
