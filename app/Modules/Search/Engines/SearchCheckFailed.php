<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use App\Modules\Platform\Data\CheckReport;
use RuntimeException;

/** Typesense did not pass the connection test, so Settings → Search was not saved. */
final class SearchCheckFailed extends RuntimeException
{
    public function __construct(public readonly CheckReport $report)
    {
        parent::__construct('The search connection test failed.');
    }
}
