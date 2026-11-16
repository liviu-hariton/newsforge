<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** One step of a connection test (storage, search, …). A warning still lets the settings be saved. */
final readonly class CheckStep
{
    public const string PASSED = 'passed';

    public const string WARNING = 'warning';

    public const string FAILED = 'failed';

    public function __construct(
        public string $step,
        public string $result,
        public ?string $detail = null,
    ) {}
}
