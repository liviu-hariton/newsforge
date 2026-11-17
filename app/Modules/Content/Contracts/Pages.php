<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use Carbon\CarbonImmutable;

/** Standing pages for the site chrome and structured data. */
interface Pages
{
    /**
     * Published pages with a trust role, in the edition: role => [title, url].
     *
     * @return array<string, array{title: string, url: string}>
     */
    public function trustLinks(?string $locale = null): array;

    /**
     * Published standing pages and active authors' pages in the edition, for sitemaps.
     *
     * @return list<array{url: string, lastmod: CarbonImmutable|null}>
     */
    public function standingUrls(string $locale): array;

    /** The edition's corrections page ("/corecturi", "/en/corrections"). */
    public function correctionsUrl(string $locale): string;
}
