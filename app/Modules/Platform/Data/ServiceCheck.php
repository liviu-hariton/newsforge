<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** One service's test result (see Contracts\ServiceChecks). */
final readonly class ServiceCheck
{
    public function __construct(
        public string $key,
        public string $label,
        public CheckReport $report,
    ) {}
}
