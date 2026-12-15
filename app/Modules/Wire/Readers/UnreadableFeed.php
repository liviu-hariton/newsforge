<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use RuntimeException;

/** The feed is not in the expected format, or not safe to read (a DOCTYPE or entity declaration). */
final class UnreadableFeed extends RuntimeException {}
