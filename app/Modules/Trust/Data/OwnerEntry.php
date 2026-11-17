<?php

declare(strict_types=1);

namespace App\Modules\Trust\Data;

final readonly class OwnerEntry
{
    public function __construct(
        public string $name,
        /** person, company, public_body, other */
        public string $entity,
        public ?string $country,
        /** Percent of the shares or votes, when it applies. */
        public ?float $share,
        /** For an indirect owner: the company it owns through. */
        public ?string $through,
        /** For a beneficial owner: the nature of control; for others a role. */
        public ?string $note,
    ) {}
}
