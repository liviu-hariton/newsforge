<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Carbon\CarbonImmutable;

/** What the invoicing service issued: series, number, date, its id, and the PDF when it returns it at once. */
final readonly class IssuedInvoice
{
    public function __construct(
        public string $series,
        public string $number,
        public CarbonImmutable $issuedOn,
        public ?string $externalId = null,
        public ?string $pdf = null,
        /** e-Factura (SPV) state as the service reports it, when it does. */
        public ?string $eFacturaStatus = null,
        /** The e-Factura XML sent to ANAF (native route), kept with the invoice. */
        public ?string $xml = null,
        /** ANAF's upload id (native route). */
        public ?string $eFacturaIndex = null,
    ) {}

    public function reference(): InvoiceReference
    {
        return new InvoiceReference($this->series, $this->number, $this->externalId);
    }
}
