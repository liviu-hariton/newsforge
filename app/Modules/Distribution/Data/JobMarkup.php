<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Data;

use Brick\Money\Money;
use Carbon\CarbonImmutable;

/** What the structured data builder needs about a job listing (JobPosting). Only real values. */
final readonly class JobMarkup
{
    /** @param list<array{name: string, url: string|null}> $trail breadcrumbs, root first */
    public function __construct(
        public string $title,
        public string $url,
        /** HTML: paragraphs and line breaks only. */
        public string $descriptionHtml,
        public CarbonImmutable $posted,
        public ?CarbonImmutable $validThrough,
        public string $employer,
        public ?string $employerUrl,
        public ?string $employerLogo,
        /** schema.org employmentType: FULL_TIME, PART_TIME, CONTRACTOR, TEMPORARY, INTERN, VOLUNTEER */
        public ?string $employmentType,
        public bool $remote,
        public ?PostalAddress $address,
        public ?Money $salaryMin,
        public ?Money $salaryMax,
        /** HOUR, MONTH, YEAR */
        public ?string $salaryUnit,
        /** Applications through the site's own form. */
        public bool $directApply,
        public string $identifier,
        public array $trail = [],
    ) {}
}
