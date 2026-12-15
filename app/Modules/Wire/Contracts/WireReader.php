<?php

declare(strict_types=1);

namespace App\Modules\Wire\Contracts;

use App\Modules\Wire\Data\WireItemData;
use App\Modules\Wire\Readers\UnreadableFeed;

/**
 * Reads one feed format (PLAN › Wire and feed ingest). A reader parses what
 * was fetched; it never fetches and never runs what it reads.
 */
interface WireReader
{
    /**
     * @return list<WireItemData>
     *
     * @throws UnreadableFeed when the body is not this format, or not safe to read
     */
    public function read(string $body): array;
}
