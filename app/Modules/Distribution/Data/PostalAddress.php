<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Data;

final readonly class PostalAddress
{
    public function __construct(
        public ?string $street,
        public ?string $locality,
        public ?string $region,
        /** ISO 3166-1 alpha-2 */
        public ?string $country,
    ) {}
}
