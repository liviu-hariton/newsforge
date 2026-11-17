<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

/**
 * Which module renders which kind of public path. Special types: "home" (an
 * edition's front page) and "feed" (the RSS of any page, at its address +
 * "/feed"; the match is the page's own). A path ending in ".md" asks for the
 * Markdown version: handlers read the request attribute MARKDOWN.
 */
interface SlugHandlers
{
    public const string HOME = 'home';

    public const string FEED = 'feed';

    public const string MARKDOWN = 'nf.markdown';

    /** @param class-string<SlugHandler> $handler */
    public function register(string $type, string $handler): void;

    public function for(string $type): ?SlugHandler;
}
