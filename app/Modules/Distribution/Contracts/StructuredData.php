<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Contracts;

use App\Modules\Distribution\Data\ArticleMarkup;

/**
 * The only source of JSON-LD (CLAUDE.md › SEO): each method returns the
 * graphs for one page type, with real values only.
 */
interface StructuredData
{
    /** @return list<array<string, mixed>> */
    public function article(ArticleMarkup $article): array;

    /** @return list<array<string, mixed>> the home page: WebSite and the newsroom */
    public function home(string $locale): array;

    /**
     * @param  list<array{name: string, url: string|null}>  $trail
     * @return list<array<string, mixed>> a section, tag or topic page
     */
    public function collection(string $name, string $url, ?string $description, array $trail = []): array;

    /**
     * @param  list<string>  $sameAs
     * @return list<array<string, mixed>> an author's page
     */
    public function person(string $name, string $url, ?string $jobTitle, ?string $description, ?string $image, array $sameAs, ?string $email): array;

    /** @return array<string, mixed> the NewsMediaOrganization node */
    public function organization(?string $locale = null): array;
}
