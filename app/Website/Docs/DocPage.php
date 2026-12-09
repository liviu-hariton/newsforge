<?php

declare(strict_types=1);

namespace App\Website\Docs;

/** One page of the documentation: its path under /docs, title, summary, source and HTML. */
final readonly class DocPage
{
    public function __construct(
        public string $path,
        public string $title,
        public ?string $summary,
        public string $markdown,
        public string $html,
    ) {}
}
