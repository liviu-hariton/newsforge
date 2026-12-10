<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Feeds;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Taxonomy\Data\TermData;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RSS 2.0 for an edition and for every section, tag, topic and author
 * (PLAN › Distribution), at the page's address + "/feed". Items carry the
 * headline, link and standfirst only: no story text, so a premium story's
 * text never leaves through a feed.
 */
final readonly class FeedPage implements SlugHandler
{
    public function __construct(
        private Articles $articles,
        private Terms $terms,
        private SlugRegistry $slugs,
        private Newsroom $newsroom,
        private Editions $editions,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $locale = $match->locale;
        $name = $this->newsroom->identity()->name;
        $home = url($this->editions->prefix($locale) ?: '/');
        [$title, $link, $query] = match ($match->type) {
            SlugHandlers::HOME => [$name, $home, new ArticleQuery(locale: $locale, limit: 30)],
            Terms::CATEGORY => $this->term($match, new ArticleQuery(locale: $locale, categoryIds: $this->terms->categoryWithDescendants($match->id), limit: 30)),
            Terms::TAG => $this->term($match, new ArticleQuery(locale: $locale, tagId: $match->id, limit: 30)),
            Terms::TOPIC => $this->term($match, new ArticleQuery(locale: $locale, topicId: $match->id, limit: 30)),
            'author' => [null, $this->slugs->url('author', $match->id, $locale), new ArticleQuery(locale: $locale, authorId: $match->id, limit: 30)],
            default => abort(404),
        };

        $stories = $this->articles->query($query);

        $title ??= $stories[0]->authors[0]['name'] ?? $name;

        $self = rtrim((string) $link, '/').'/feed';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">'."\n"
            .'<channel><title>'.e($title === $name ? $name : $title.' · '.$name).'</title><link>'.e((string) $link).'</link>'
            .'<atom:link href="'.e($self).'" rel="self" type="application/rss+xml"/>'
            .'<description>'.e($this->newsroom->identity($locale)->tagline ?? $name).'</description><language>'.e($locale).'</language>';

        if ($stories !== []) {
            $xml .= '<lastBuildDate>'.$stories[0]->publishedAt->toRssString().'</lastBuildDate>';
        }

        foreach ($stories as $story) {
            $xml .= "\n".'<item><title>'.e($story->headline).'</title><link>'.e($story->url).'</link><guid isPermaLink="true">'.e($story->url).'</guid>'
                .'<pubDate>'.$story->publishedAt->toRssString().'</pubDate>';

            foreach ($story->authors as $author) {
                $xml .= '<dc:creator>'.e($author['name']).'</dc:creator>';
            }

            if ($story->standfirst) {
                $xml .= '<description>'.e($story->standfirst).'</description>';
            }

            $xml .= '</item>';
        }

        return response($xml."\n</channel></rss>\n", 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }

    /** @return array{0: string|null, 1: string|null, 2: ArticleQuery} */
    private function term(SlugMatch $match, ArticleQuery $query): array
    {
        $term = $this->terms->find($match->type, $match->id, $match->locale);
        abort_if(! $term instanceof TermData, 404);

        return [$term->name, $term->url, $query];
    }
}
