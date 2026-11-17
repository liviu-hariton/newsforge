<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Distribution\Data\ArticleMarkup;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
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

    public function __construct(private Newsroom $newsroom, private Pages $pages, private Editions $editions) {}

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
        $identity = $this->newsroom->identity();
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
                'potentialAction' => Route::has('search') ? [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search').'?q={search_term_string}'],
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
