<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Http\Controllers;

use App\Modules\Distribution\Models\SyndicationPartner;
use App\Modules\Distribution\Syndication\Ninjs;
use App\Modules\Distribution\Syndication\PartnerFeed;
use App\Modules\Distribution\Syndication\SyndicatedStory;
use App\Modules\Media\Data\MediaData;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Partner feeds (PLAN › Syndication out): /syndication/ninjs (a JSON array of
 * ninjs 3.2 objects) and /syndication/rss (RSS 2.0 with the text in
 * content:encoded). The partner's key comes as a bearer token or ?key= (for
 * feed readers that cannot send headers). ?locale= picks the edition,
 * ?since= (ISO 8601) only what changed after it, ?limit= up to 50.
 */
final readonly class SyndicationController
{
    public function __construct(private PartnerFeed $feed, private Editions $editions, private Newsroom $newsroom) {}

    public function ninjs(Request $request): JsonResponse
    {
        [$partner, $locale, $since, $limit] = $this->resolve($request);
        $items = array_map(Ninjs::item(...), $this->feed->stories($partner, $locale, $since, $limit));

        return response()->json($items, 200, ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function rss(Request $request): Response
    {
        [$partner, $locale, $since, $limit] = $this->resolve($request);
        $identity = $this->newsroom->identity($locale);
        $home = url($this->editions->prefix($locale) ?: '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/">'."\n"
            .'<channel><title>'.e($identity->name).'</title><link>'.e($home).'</link>'
            .'<description>'.e($identity->tagline ?? $identity->name).'</description><language>'.e($locale).'</language>';

        foreach ($this->feed->stories($partner, $locale, $since, $limit) as $item) {
            $xml .= "\n".$this->item($item);
        }

        return response($xml."\n</channel></rss>\n", 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store']);
    }

    private function item(SyndicatedStory $item): string
    {
        $story = $item->story;
        $xml = '<item><title>'.e($story->headline).'</title><link>'.e($story->url).'</link><guid isPermaLink="true">'.e($story->url).'</guid>'
            .'<pubDate>'.$story->publishedAt->toRssString().'</pubDate>';

        foreach ($story->authors as $author) {
            $xml .= '<dc:creator>'.e($author['name']).'</dc:creator>';
        }

        if ($item->section !== null) {
            $xml .= '<category>'.e($item->section).'</category>';
        }

        foreach ($item->subjects as $topic) {
            $xml .= '<category domain="'.MediaTopics::SCHEME.'">'.e($topic->qcode()).'</category>';
        }

        if ($story->standfirst !== null) {
            $xml .= '<description>'.e($story->standfirst).'</description>';
        }

        if ($item->image instanceof MediaData && ($url = $item->image->fallbacks['wide'] ?? array_first($item->image->fallbacks) ?? null) !== null) {
            $xml .= '<enclosure url="'.e($url).'" length="0" type="image/webp"/>';
        }

        return $xml.'<content:encoded><![CDATA['.str_replace(']]>', ']]]]><![CDATA[>', $item->text->html).']]></content:encoded></item>';
    }

    /** @return array{0: SyndicationPartner, 1: string, 2: CarbonImmutable|null, 3: int} */
    private function resolve(Request $request): array
    {
        $partner = $request->attributes->get('syndication_partner');
        abort_unless($partner instanceof SyndicationPartner, 401);

        $locale = $request->string('locale', $this->editions->default())->value();
        abort_unless(in_array($locale, $this->editions->enabled(), true), 404);

        $since = null;

        if ($request->filled('since')) {
            try {
                $since = CarbonImmutable::parse($request->string('since')->value());
            } catch (Throwable) {
                abort(422, 'since must be an ISO 8601 date and time');
            }
        }

        return [$partner, $locale, $since, max(1, min(PartnerFeed::LIMIT, $request->integer('limit', PartnerFeed::LIMIT)))];
    }
}
