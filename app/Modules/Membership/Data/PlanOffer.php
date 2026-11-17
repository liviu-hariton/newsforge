<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** A plan as the paywall offers it, in one language and currency. */
final readonly class PlanOffer
{
    /** @param list<string> $benefits */
    public function __construct(
        public int $id,
        public string $name,
        /** "29 lei" */
        public string $price,
        /** "lună", "an" */
        public string $every,
        public array $benefits,
        public bool $featured,
    ) {}
}
