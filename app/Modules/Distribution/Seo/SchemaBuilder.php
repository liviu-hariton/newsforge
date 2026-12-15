<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Distribution\Data\ArticleMarkup;
use App\Modules\Distribution\Data\EventMarkup;
use App\Modules\Distribution\Data\JobMarkup;
use App\Modules\Distribution\Data\PostalAddress;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Search\Contracts\SearchPages;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;

/**
 * schema.org markup (PLAN › SEO & AI discoverability): NewsArticle and its
 * genre types, NewsMediaOrganization with the Trust Project properties,
 * Person, BreadcrumbList, WebSite. A property is written only when it has a
 * real value; premium stories get isAccessibleForFree + hasPart.
 */
final readonly class SchemaBuilder implements StructuredData
{
    /** NewsMediaOrganization properties filled from pages with a trust role. */
    private const array TRUST = [
        'ethics_policy' => 'ethicsPolicy',
        'corrections_policy' => 'correctionsPolicy',
        'diversity_policy' => 'diversityPolicy',
        'feedback_policy' => 'actionableFeedbackPolicy',
        'ownership' => 'ownershipFundingInfo',
        'masthead' => 'masthead',
        'about' => 'publishingPrinciples',
    ];

    public function __construct(private Newsroom $newsroom, private Pages $pages, private Editions $editions, private SearchPages $search) {}

    public function article(ArticleMarkup $article): array
    {
        $node = self::filter([
            '@context' => 'https://schema.org',
            '@type' => $article->schemaType,
            '@id' => $article->url.'#article',
            'mainEntityOfPage' => $article->url,
            'url' => $article->url,
            'headline' => mb_substr($article->headline, 0, 110),
            'description' => $article->description,
            'inLanguage' => $article->locale,
            'datePublished' => $article->published->toIso8601String(),
            'dateModified' => ($article->modified ?? $article->published)->toIso8601String(),
            'image' => $article->images === [] ? null : $article->images,
            'author' => array_map(static fn (array $author): array => self::filter([
                '@type' => 'Person',
                'name' => $author['name'],
                'url' => $author['url'],
                'jobTitle' => $author['jobTitle'] ?? null,
            ]), $article->authors),
            'publisher' => ['@id' => $this->organizationId()],
            'articleSection' => $article->section,
            'keywords' => $article->keywords === [] ? null : implode(', ', $article->keywords),
            'wordCount' => $article->wordCount > 0 ? $article->wordCount : null,
            'sponsor' => $article->sponsor === null ? null : ['@type' => 'Organization', 'name' => $article->sponsor],
            // IPTC Media Topics, by their concept URIs.
            'about' => $article->subjects === [] ? null : array_map(static fn (array $subject): array => ['@type' => 'Thing', 'name' => $subject['name'], 'sameAs' => $subject['uri']], $article->subjects),
        ]);

        if ($article->live !== null) {
            $node = [...$node, ...self::filter([
                'coverageStartTime' => $article->live['start']?->toIso8601String(),
                'coverageEndTime' => $article->live['end']?->toIso8601String(),
                'liveBlogUpdate' => array_map(static fn (array $update): array => self::filter([
                    '@type' => 'BlogPosting',
                    '@id' => $article->url.'#post-'.$update['id'],
                    'url' => $article->url.'#post-'.$update['id'],
                    'headline' => $update['headline'] ?? mb_substr($update['body'], 0, 110),
                    'articleBody' => $update['body'],
                    'datePublished' => $update['published']->toIso8601String(),
                ]), $article->live['updates']),
            ])];
        }

        if ($article->isPremium) {
            $node['isAccessibleForFree'] = false;
            $node['hasPart'] = ['@type' => 'WebPageElement', 'isAccessibleForFree' => false, 'cssSelector' => $article->gatedSelector ?? '.nf-article__body'];
        }

        return array_values(array_filter([
            $node,
            $this->organization($article->locale),
            $this->breadcrumbs($article->trail, $article->headline, $article->url),
        ]));
    }

    public function home(string $locale): array
    {
        $identity = $this->newsroom->identity($locale);
        $home = rtrim(url($this->editions->prefix($locale) ?: '/'), '/').'/';

        return [
            self::filter([
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'url' => $home,
                'name' => $identity->name,
                'description' => $identity->tagline,
                'inLanguage' => $locale,
                'publisher' => ['@id' => $this->organizationId()],
                // The edition's own search page: /search on an English home, /cautare on a Romanian one.
                'potentialAction' => Route::has('search') ? [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $this->search->url($locale).'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ] : null,
            ]),
            $this->organization($locale),
        ];
    }

    public function collection(string $name, string $url, ?string $description, array $trail = []): array
    {
        return array_values(array_filter([
            self::filter([
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => $url.'#page',
                'url' => $url,
                'name' => $name,
                'description' => $description,
                'isPartOf' => ['@id' => rtrim(url('/'), '/').'/#website'],
            ]),
            $this->breadcrumbs($trail, $name, $url),
        ]));
    }

    public function podcastSeries(string $name, string $url, ?string $description, ?string $image, string $author, string $feedUrl): array
    {
        return [self::filter([
            '@context' => 'https://schema.org',
            '@type' => 'PodcastSeries',
            '@id' => $url.'#series',
            'name' => $name,
            'url' => $url,
            'description' => $description,
            'image' => $image,
            'author' => ['@type' => 'Organization', 'name' => $author],
            'publisher' => ['@id' => $this->organizationId()],
            'webFeed' => $feedUrl,
        ])];
    }

    public function podcastEpisode(string $name, string $url, ?string $description, ?CarbonImmutable $datePublished, ?int $durationSeconds, string $audioUrl, string $audioMime, string $seriesName, string $seriesUrl): array
    {
        return [self::filter([
            '@context' => 'https://schema.org',
            '@type' => 'PodcastEpisode',
            '@id' => $url.'#episode',
            'name' => $name,
            'url' => $url,
            'description' => $description,
            'datePublished' => $datePublished?->toAtomString(),
            'timeRequired' => $durationSeconds === null ? null : 'PT'.$durationSeconds.'S',
            'associatedMedia' => ['@type' => 'MediaObject', 'contentUrl' => $audioUrl, 'encodingFormat' => $audioMime],
            'partOfSeries' => ['@type' => 'PodcastSeries', '@id' => $seriesUrl.'#series', 'name' => $seriesName, 'url' => $seriesUrl],
            'publisher' => ['@id' => $this->organizationId()],
        ])];
    }

    public function person(string $name, string $url, ?string $jobTitle, ?string $description, ?string $image, array $sameAs, ?string $email): array
    {
        return [self::filter([
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            '@id' => $url.'#page',
            'url' => $url,
            'mainEntity' => self::filter([
                '@type' => 'Person',
                '@id' => $url.'#person',
                'name' => $name,
                'url' => $url,
                'jobTitle' => $jobTitle,
                'description' => $description,
                'image' => $image,
                'email' => $email,
                'sameAs' => $sameAs === [] ? null : $sameAs,
                'worksFor' => ['@id' => $this->organizationId()],
            ]),
        ])];
    }

    public function event(EventMarkup $event): array
    {
        $place = $event->online ? null : self::filter([
            '@type' => 'Place',
            'name' => $event->venue ?? $event->address?->locality,
            'address' => $this->address($event->address),
            'geo' => $event->latitude === null || $event->longitude === null ? null : ['@type' => 'GeoCoordinates', 'latitude' => $event->latitude, 'longitude' => $event->longitude],
        ]);
        $date = static fn (CarbonImmutable $time): string => $event->allDay ? $time->toDateString() : $time->toIso8601String();

        return array_values(array_filter([
            self::filter([
                '@context' => 'https://schema.org',
                '@type' => 'Event',
                '@id' => $event->url.'#event',
                'url' => $event->url,
                'name' => $event->name,
                'description' => mb_strimwidth($event->description, 0, 500, '…'),
                'startDate' => $date($event->start),
                'endDate' => $event->end instanceof CarbonImmutable ? $date($event->end) : null,
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => $event->online ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode',
                'location' => $event->online ? self::filter(['@type' => 'VirtualLocation', 'url' => $event->onlineUrl]) : $place,
                'image' => $event->images === [] ? null : $event->images,
                'organizer' => $event->organiser === null ? null : self::filter(['@type' => 'Organization', 'name' => $event->organiser, 'url' => $event->organiserUrl]),
                'isAccessibleForFree' => $event->price instanceof Money && $event->price->isZero() ? true : null,
                'offers' => $event->price instanceof Money || $event->ticketUrl !== null ? self::filter([
                    '@type' => 'Offer',
                    'price' => $event->price?->getAmount()->__toString(),
                    'priceCurrency' => $event->price?->getCurrency()->getCurrencyCode(),
                    'url' => $event->ticketUrl ?? $event->url,
                ]) : null,
                'eventSchedule' => $event->repeatFrequency === null ? null : self::filter([
                    '@type' => 'Schedule',
                    'repeatFrequency' => $event->repeatFrequency,
                    'startDate' => $event->start->toDateString(),
                    'endDate' => $event->repeatUntil?->toDateString(),
                    'startTime' => $event->allDay ? null : $event->start->format('H:i'),
                    'scheduleTimezone' => config()->string('app.timezone'),
                ]),
            ]),
            $this->breadcrumbs($event->trail, $event->name, $event->url),
        ]));
    }

    public function jobPosting(JobMarkup $job): array
    {
        $salary = $job->salaryMin instanceof Money ? self::filter([
            '@type' => 'MonetaryAmount',
            'currency' => $job->salaryMin->getCurrency()->getCurrencyCode(),
            'value' => self::filter([
                '@type' => 'QuantitativeValue',
                'minValue' => (float) $job->salaryMin->getAmount()->__toString(),
                'maxValue' => $job->salaryMax instanceof Money ? (float) $job->salaryMax->getAmount()->__toString() : null,
                'unitText' => $job->salaryUnit,
            ]),
        ]) : null;

        return array_values(array_filter([
            self::filter([
                '@context' => 'https://schema.org',
                '@type' => 'JobPosting',
                '@id' => $job->url.'#job',
                'url' => $job->url,
                'title' => $job->title,
                'description' => $job->descriptionHtml,
                'identifier' => ['@type' => 'PropertyValue', 'name' => $this->newsroom->identity()->name, 'value' => $job->identifier],
                'datePosted' => $job->posted->toIso8601String(),
                'validThrough' => $job->validThrough?->toIso8601String(),
                'employmentType' => $job->employmentType,
                'hiringOrganization' => self::filter(['@type' => 'Organization', 'name' => $job->employer, 'sameAs' => $job->employerUrl, 'logo' => $job->employerLogo]),
                'jobLocation' => $job->address instanceof PostalAddress && ($job->address->locality !== null || $job->address->street !== null) ? ['@type' => 'Place', 'address' => $this->address($job->address)] : null,
                'jobLocationType' => $job->remote ? 'TELECOMMUTE' : null,
                'applicantLocationRequirements' => $job->remote && $job->address?->country !== null ? ['@type' => 'Country', 'name' => $job->address->country] : null,
                'baseSalary' => $salary,
                'directApply' => $job->directApply,
            ]),
            $this->breadcrumbs($job->trail, $job->title, $job->url),
        ]));
    }

    public function organization(?string $locale = null): array
    {
        $identity = $this->newsroom->identity();
        $locale ??= $this->editions->current();
        $node = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsMediaOrganization',
            '@id' => $this->organizationId(),
            'name' => $identity->name,
            'legalName' => $identity->legalName,
            'url' => url('/'),
            'logo' => $identity->logoUrl === null ? null : ['@type' => 'ImageObject', 'url' => $identity->logoUrl],
            'email' => $identity->email,
            'telephone' => $identity->phone,
            'address' => $identity->address,
            'foundingDate' => $identity->foundingYear === null ? null : (string) $identity->foundingYear,
            'sameAs' => $identity->profiles === [] ? null : $identity->profiles,
        ];

        foreach ($this->pages->trustLinks($locale) as $role => $link) {
            if (isset(self::TRUST[$role])) {
                $node[self::TRUST[$role]] = $link['url'];
            }
        }

        $node['correctionsPolicy'] ??= $this->pages->correctionsUrl($locale);

        return self::filter($node);
    }

    private function organizationId(): string
    {
        return rtrim(url('/'), '/').'/#organization';
    }

    /**
     * @param  list<array{name: string, url: string|null}>  $trail
     * @return array<string, mixed>|null
     */
    private function breadcrumbs(array $trail, string $current, string $url): ?array
    {
        if ($trail === []) {
            return null;
        }

        $items = [];

        foreach ([...$trail, ['name' => $current, 'url' => $url]] as $position => $crumb) {
            $items[] = self::filter(['@type' => 'ListItem', 'position' => $position + 1, 'name' => $crumb['name'], 'item' => $crumb['url']]);
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** @return array<string, mixed>|null */
    private function address(?PostalAddress $address): ?array
    {
        if (! $address instanceof PostalAddress) {
            return null;
        }

        $node = self::filter(['@type' => 'PostalAddress', 'streetAddress' => $address->street, 'addressLocality' => $address->locality, 'addressRegion' => $address->region, 'addressCountry' => $address->country]);

        return count($node) > 1 ? $node : null;
    }

    /**
     * Drops empty values: a property appears only with a real value.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private static function filter(array $node): array
    {
        return array_filter($node, static fn (mixed $value): bool => ! in_array($value, [null, '', []], true));
    }
}
