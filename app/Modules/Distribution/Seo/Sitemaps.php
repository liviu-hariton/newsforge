<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Listings\Contracts\Listings;
use App\Modules\Listings\Data\ListingLink;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Podcasts\Contracts\PodcastPages;
use App\Modules\Podcasts\Data\PodcastPage;
use App\Modules\Storylines\Contracts\StorylinePages;
use App\Modules\Storylines\Data\StorylinePage;
use App\Modules\Taxonomy\Contracts\Terms;
use Carbon\CarbonImmutable;

/**
 * Sitemaps (PLAN › Distribution): an index, then per-edition files for
 * stories (with their lead images), sections (categories, tags, topics),
 * standing pages, published listings (events, classifieds, jobs), podcasts and storylines, plus
 * the Google News sitemap of the last 48 hours.
 * Embargoed and unpublished stories never appear: only live ones are read.
 */
final readonly class Sitemaps
{
    public const int PER_FILE = 10000;

    public function __construct(
        private Articles $articles,
        private Terms $terms,
        private Pages $pages,
        private MediaLibrary $media,
        private Editions $editions,
        private Newsroom $newsroom,
        private Listings $listings,
        private PodcastPages $podcasts,
        private StorylinePages $storylines,
    ) {}

    /** @return list<string> the files the index lists, e.g. "articles-ro-1.xml" */
    public function files(): array
    {
        $files = [];

        foreach ($this->editions->enabled() as $locale) {
            $pages = (int) ceil($this->articles->count(new ArticleQuery(locale: $locale, limit: 1)) / self::PER_FILE);

            for ($page = 1; $page <= $pages; $page++) {
                $files[] = 'articles-'.$locale.'-'.$page.'.xml';
            }

            $files[] = 'sections-'.$locale.'-1.xml';
            $files[] = 'pages-'.$locale.'-1.xml';
            $files[] = 'listings-'.$locale.'-1.xml';
            $files[] = 'podcasts-'.$locale.'-1.xml';
            $files[] = 'storylines-'.$locale.'-1.xml';
        }

        return $files;
    }

    public function index(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($this->files() as $file) {
            $xml .= '  <sitemap><loc>'.e(url('sitemaps/'.$file)).'</loc></sitemap>'."\n";
        }

        return $xml.'</sitemapindex>'."\n";
    }

    public function file(string $kind, string $locale, int $page): ?string
    {
        $entries = match ($kind) {
            'articles' => $this->articleEntries($locale, $page),
            'sections' => $this->sectionEntries($locale),
            'pages' => array_map(static fn (array $entry): array => ['loc' => $entry['url'], 'lastmod' => $entry['lastmod'], 'images' => []], $this->pages->standingUrls($locale)),
            'listings' => $page === 1 ? array_map(static fn (ListingLink $link): array => ['loc' => $link->url, 'lastmod' => $link->modifiedAt, 'images' => $link->images], $this->listings->published($locale)) : null,
            'podcasts' => $page === 1 ? array_map(static fn (PodcastPage $link): array => ['loc' => $link->url, 'lastmod' => $link->modifiedAt, 'images' => $link->images], $this->podcasts->published($locale)) : null,
            'storylines' => $page === 1 ? array_map(static fn (StorylinePage $link): array => ['loc' => $link->url, 'lastmod' => $link->modifiedAt, 'images' => []], $this->storylines->published($locale)) : null,
            default => null,
        };

        if ($entries === null) {
            return null;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";

        foreach ($entries as $entry) {
            $xml .= '  <url><loc>'.e($entry['loc']).'</loc>';

            if ($entry['lastmod'] instanceof CarbonImmutable) {
                $xml .= '<lastmod>'.$entry['lastmod']->toAtomString().'</lastmod>';
            }

            foreach ($entry['images'] as $image) {
                $xml .= '<image:image><image:loc>'.e($image).'</image:loc></image:image>';
            }

            $xml .= '</url>'."\n";
        }

        return $xml.'</urlset>'."\n";
    }

    /**
     * Google News: stories published in the last 48 hours, every edition.
     */
    public function news(): string
    {
        $name = $this->newsroom->identity()->name;
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">'."\n";
        $since = CarbonImmutable::now()->subHours(48);

        foreach ($this->editions->enabled() as $locale) {
            foreach ($this->articles->query(new ArticleQuery(locale: $locale, limit: 1000)) as $story) {
                if ($story->publishedAt->lessThan($since)) {
                    break;
                }

                $xml .= '  <url><loc>'.e($story->url).'</loc><news:news><news:publication><news:name>'.e($name).'</news:name><news:language>'.e($locale).'</news:language></news:publication>'
                    .'<news:publication_date>'.$story->publishedAt->toAtomString().'</news:publication_date><news:title>'.e($story->headline).'</news:title></news:news></url>'."\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }

    /** @return list<array{loc: string, lastmod: CarbonImmutable|null, images: list<string>}> */
    private function articleEntries(string $locale, int $page): array
    {
        $stories = $this->articles->query(new ArticleQuery(locale: $locale, limit: self::PER_FILE, offset: ($page - 1) * self::PER_FILE));
        $media = $this->media->many(array_values(array_filter(array_map(static fn (ArticleSummary $s): ?int => $s->leadMediaId, $stories))), $locale);
        $entries = [];

        foreach ($stories as $story) {
            $image = $story->leadMediaId === null ? null : ($media[$story->leadMediaId]->fallbacks['wide'] ?? null);
            $entries[] = ['loc' => $story->url, 'lastmod' => $story->modifiedAt ?? $story->publishedAt, 'images' => $image === null ? [] : [$image]];
        }

        return $entries;
    }

    /** @return list<array{loc: string, lastmod: CarbonImmutable|null, images: list<string>}> */
    private function sectionEntries(string $locale): array
    {
        $entries = [];

        foreach ([Terms::CATEGORY, Terms::TOPIC, Terms::TAG] as $type) {
            foreach ($this->terms->all($type, $locale) as $term) {
                $entries[] = ['loc' => (string) $term->url, 'lastmod' => null, 'images' => []];
            }
        }

        return $entries;
    }
}
