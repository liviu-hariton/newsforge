<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** What an invoice for something other than a membership is for, and who pays it. */
final readonly class InvoiceSubject
{
    public function __construct(
        /** Ours, e.g. "L-12" for a listing. */
        public string $reference,
        /** What the invoice mentions it is for, e.g. "Anunț L-12". */
        public string $mention,
        /** The invoice line, in Romanian, e.g. "Publicare anunț: Casă cu ponton". */
        public string $line,
        /** A company or a person; null: the reader by name. */
        public ?InvoiceParty $buyer = null,
    ) {}
}
