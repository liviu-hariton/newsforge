<?php

declare(strict_types=1);

namespace App\Modules\Platform\Preflight;

enum CheckLevel: string
{
    /** Stops a production deploy. */
    case Fail = 'fail';

    /** Printed; fails only with --strict. */
    case Warn = 'warn';
}
