<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** The buyer as the invoice names them: a person, or a company with its CUI. */
final readonly class InvoiceParty
{
    public function __construct(
        public string $name,
        public ?string $company,
        public ?string $taxId,
        public ?string $registration,
        public string $street,
        public string $locality,
        public string $county,
        public ?string $postalCode,
        public string $country = 'RO',
        public ?string $email = null,
        public ?string $phone = null,
    ) {}

    public function isCompany(): bool
    {
        return $this->company !== null && $this->taxId !== null;
    }
}
