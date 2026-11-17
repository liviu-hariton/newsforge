<?php

declare(strict_types=1);

namespace App\Modules\Trust\Data;

use Carbon\CarbonImmutable;

/**
 * Everything EMFA Art. 6(1) asks a news media service to publish: legal
 * name and contact (from the newsroom's identity), owners able to exercise
 * influence, directly or indirectly, beneficial owners, and the yearly
 * public advertising income.
 */
final readonly class OwnershipDisclosure
{
    /**
     * @param  list<OwnerEntry>  $direct
     * @param  list<OwnerEntry>  $indirect
     * @param  list<OwnerEntry>  $beneficial
     * @param  list<FundingYear>  $funding  newest year first
     */
    public function __construct(
        public array $direct,
        public array $indirect,
        public array $beneficial,
        public array $funding,
        public ?string $registrationNumber,
        public ?string $taxId,
        public ?string $registryUrl,
        public ?CarbonImmutable $reviewedOn,
        public ?CarbonImmutable $updatedAt,
    ) {}

    public function isEmpty(): bool
    {
        return $this->direct === [] && $this->indirect === [] && $this->beneficial === [] && $this->funding === [];
    }
}
