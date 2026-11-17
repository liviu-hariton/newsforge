<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;
use Carbon\CarbonImmutable;

/**
 * An invoice to issue, built from a payment: always in
 * Romanian. The seller is the shop's account at the invoicing service. A
 * foreign-currency invoice shows VAT in RON at the BNR rate of `issuedOn`
 * (the driver asks Currency for it).
 */
final readonly class InvoiceDraft
{
    /** @param list<InvoiceLine> $lines together equal to `total` */
    public function __construct(
        /** Ours, for the service's log and its payment record (a membership number). */
        public string $reference,
        /** The line the invoice mentions what it is for, e.g. "Abonament M-000012". */
        public string $mention,
        public CarbonImmutable $issuedOn,
        public string $currency,
        public InvoiceParty $buyer,
        public array $lines,
        public Money $total,
        /** How it is paid, e.g. "Ramburs", for the invoice's payment line. */
        public string $paymentMethod,
        /** Paid already (card, transfer received): the service can mark it collected. */
        public bool $paid,
        /** cod | transfer | card, for the service's payment record. */
        public string $paymentKind = 'cod',
    ) {}
}
