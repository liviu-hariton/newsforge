<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use App\Modules\Wire\Contracts\WireReader;
use App\Modules\Wire\Data\WireItemData;
use SimpleXMLElement;

/** RSS 2.0 and Atom 1.0, with content:encoded and dc:creator where present. */
final class FeedReader implements WireReader
{
    private const string CONTENT = 'http://purl.org/rss/1.0/modules/content/';

    private const string DC = 'http://purl.org/dc/elements/1.1/';

    private const string ATOM = 'http://www.w3.org/2005/Atom';

    public function read(string $body): array
    {
        $xml = Text::xml($body);

        return match ($xml->getName()) {
            'rss' => $this->rss($xml),
            'feed' => $this->atom($xml),
            default => throw new UnreadableFeed('not_a_feed'),
        };
    }

    /** @return list<WireItemData> */
    private function rss(SimpleXMLElement $xml): array
    {
        $language = Text::line((string) $xml->channel->language, 10);
        $items = [];

        foreach ($xml->channel->item as $item) {
            $content = $item->children(self::CONTENT);
            $dc = $item->children(self::DC);
            $link = Text::url((string) $item->link);
            $guid = Text::line((string) $item->guid, 500) ?? $link;
            $headline = Text::line((string) $item->title);

            if ($guid === null || $headline === null) {
                continue;
            }

            $description = (string) $item->description;
            $full = (string) $content->encoded;
            $categories = [];

            foreach ($item->category as $category) {
                $categories[] = (string) $category;
                $categories[] = $category['domain'].$category;
            }

            $items[] = new WireItemData(
                guid: $guid,
                headline: $headline,
                summary: Text::line($description, 1000),
                text: Text::paragraphs($full !== '' ? $full : $description),
                byline: Text::line((string) $dc->creator ?: (string) $item->author, 200),
                url: $link,
                publishedAt: Text::date((string) $item->pubDate ?: (string) $dc->date),
                language: $language === null ? null : substr($language, 0, 2),
                subjects: Text::mediaTopics($categories),
            );

            if (count($items) >= Text::MAX_ITEMS) {
                break;
            }
        }

        return $items;
    }

    /** @return list<WireItemData> */
    private function atom(SimpleXMLElement $xml): array
    {
        $atom = $xml->children(self::ATOM);
        $language = Text::line((string) $xml->attributes('xml', true)['lang'], 10);
        $items = [];

        foreach ($atom->entry as $entry) {
            $link = null;

            foreach ($entry->link as $candidate) {
                $rel = (string) $candidate->attributes()->rel;

                if ($rel === '' || $rel === 'alternate') {
                    $link = Text::url((string) $candidate->attributes()->href);

                    break;
                }
            }

            $guid = Text::line((string) $entry->id, 500) ?? $link;
            $headline = Text::line((string) $entry->title);

            if ($guid === null || $headline === null) {
                continue;
            }

            $authors = [];

            foreach ($entry->author as $author) {
                $authors[] = (string) $author->name;
            }

            $categories = [];

            foreach ($entry->category as $category) {
                $categories[] = $category->attributes()->scheme.$category->attributes()->term;
                $categories[] = (string) $category->attributes()->term;
            }

            $summary = (string) $entry->summary;
            $content = (string) $entry->content;

            $items[] = new WireItemData(
                guid: $guid,
                headline: $headline,
                summary: Text::line($summary, 1000),
                text: Text::paragraphs($content !== '' ? $content : $summary),
                byline: Text::line(implode(', ', array_filter($authors)), 200),
                url: $link,
                publishedAt: Text::date((string) $entry->published ?: (string) $entry->updated),
                language: $language === null ? null : substr($language, 0, 2),
                subjects: Text::mediaTopics($categories),
            );

            if (count($items) >= Text::MAX_ITEMS) {
                break;
            }
        }

        return $items;
    }
}
