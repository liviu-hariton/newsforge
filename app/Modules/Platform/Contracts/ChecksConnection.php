<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\CheckReport;

/** A driver that can prove its stored credentials work before an order depends on them. */
interface ChecksConnection
{
    public function checkConnection(): CheckReport;
}
