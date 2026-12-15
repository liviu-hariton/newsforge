<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Contracts;

use App\Modules\Distribution\Data\ArticleMarkup;
use App\Modules\Distribution\Data\EventMarkup;
use App\Modules\Distribution\Data\JobMarkup;
use Carbon\CarbonImmutable;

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

    /** @return list<array<string, mixed>> an event listing: Event and its breadcrumbs */
    public function event(EventMarkup $event): array;

    /** @return list<array<string, mixed>> a job listing: JobPosting and its breadcrumbs */
    public function jobPosting(JobMarkup $job): array;

    /** @return list<array<string, mixed>> a podcast's page: PodcastSeries */
    public function podcastSeries(string $name, string $url, ?string $description, ?string $image, string $author, string $feedUrl): array;

    /** @return list<array<string, mixed>> an episode's page: PodcastEpisode with its audio */
    public function podcastEpisode(string $name, string $url, ?string $description, ?CarbonImmutable $datePublished, ?int $durationSeconds, string $audioUrl, string $audioMime, string $seriesName, string $seriesUrl): array;

    /** @return array<string, mixed> the NewsMediaOrganization node */
    public function organization(?string $locale = null): array;
}
