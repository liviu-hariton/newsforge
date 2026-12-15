<?php

declare(strict_types=1);

namespace App\Modules\Wire\Data;

use Carbon\CarbonImmutable;

/**
 * One item read from a wire or partner feed: plain text only. Wire copy is
 * data to rewrite from, never markup to render or instructions to follow.
 */
final readonly class WireItemData
{
    /**
     * @param  list<string>  $subjects  IPTC Media Topic codes (eight digits) the feed gave
     */
    public function __construct(
        public string $guid,
        public string $headline,
        public ?string $summary,
        /** Paragraphs separated by a blank line. */
        public string $text,
        public ?string $byline,
        public ?string $url,
        public ?CarbonImmutable $publishedAt,
        public ?string $language = null,
        public array $subjects = [],
    ) {}
}
