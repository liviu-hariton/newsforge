<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use App\Modules\Platform\Data\CheckReport;
use RuntimeException;

/** The bucket did not pass the connection test, so the settings were not saved. */
final class StorageCheckFailed extends RuntimeException
{
    public function __construct(public readonly CheckReport $report)
    {
        parent::__construct('The storage connection test failed.');
    }
}
