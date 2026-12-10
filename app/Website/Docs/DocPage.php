<?php

declare(strict_types=1);

namespace App\Website\Docs;

/** One page of the documentation: its path under /docs, title, summary, source, HTML and section headings. */
final readonly class DocPage
{
    public function __construct(
        public string $path,
        public string $title,
        public ?string $summary,
        public string $markdown,
        public string $html,
        /** @var list<array{id: string, title: string}> the page's "##" sections, in order ("On this page") */
        public array $headings = [],
    ) {}
}
