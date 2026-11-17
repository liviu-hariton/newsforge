<?php

declare(strict_types=1);

namespace App\Modules\Platform\Currency\Bnr;

use RuntimeException;

/** The BNR document could not be read: not XML, a different schema, or no rates. */
final class InvalidFeed extends RuntimeException {}
