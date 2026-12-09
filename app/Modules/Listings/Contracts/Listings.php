<?php

declare(strict_types=1);

namespace App\Modules\Listings\Contracts;

use App\Modules\Listings\Data\EventSummary;
use App\Modules\Listings\Data\ListingLink;
use Carbon\CarbonImmutable;

/**
 * Listings for other modules: events for the planning desk to link coverage
 * to, published listings for the sitemaps, the moderation figures for the
 * transparency report.
 */
interface Listings
{
    /**
     * The sections the newsroom shows, with their addresses in an edition: kind => URL.
     *
     * @return array<'event'|'classified'|'job', string>
     */
    public function sections(string $locale): array;

    /**
     * Events that have not ended, soonest first; those whose title matches when searching.
     *
     * @return list<EventSummary>
     */
    public function upcomingEvents(?string $search = null, int $limit = 50): array;

    /** An event, whatever its state (staff pickers show what is linked). */
    public function event(int $id): ?EventSummary;

    /**
     * Published listings of an edition, for its sitemap.
     *
     * @return list<ListingLink>
     */
    public function published(string $locale): array;

    /**
     * Notices and decisions about listings in a period (DSA Art. 15 and 24).
     *
     * @return array<string, int|float|array<string, int>|null>
     */
    public function moderationFigures(CarbonImmutable $from, CarbonImmutable $to): array;
}
