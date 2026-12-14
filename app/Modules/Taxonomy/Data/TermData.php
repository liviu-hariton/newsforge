<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Data;

/**
 * A category, tag or topic in one edition, as other modules see it.
 */
final readonly class TermData
{
    public function __construct(
        public string $type,
        public int $id,
        public string $name,
        public ?string $url,
        public ?string $description = null,
        public ?string $seoTitle = null,
        public ?string $seoDescription = null,
        /** Categories: the parent's id. */
        public ?int $parentId = null,
        /** Topics: a series runs in order. */
        public bool $isSeries = false,
        /** Categories: the IPTC Media Topic code. */
        public ?string $mediaTopic = null,
    ) {}
}
