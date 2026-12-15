<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use App\Modules\Wire\Contracts\WireReader;
use App\Modules\Wire\Data\WireItemData;
use SimpleXMLElement;

/** IPTC NewsML-G2: a newsMessage of newsItems, or a single newsItem; text items only. */
final class NewsmlReader implements WireReader
{
    private const string G2 = 'http://iptc.org/std/nar/2006-10-01/';

    private const string XHTML = 'http://www.w3.org/1999/xhtml';

    public function read(string $body): array
    {
        $xml = Text::xml($body);
        $xml->registerXPathNamespace('g', self::G2);
        $nodes = $xml->xpath('//g:newsItem') ?: [];

        if ($nodes === [] && ! in_array($xml->getName(), ['newsMessage', 'newsItem'], true)) {
            throw new UnreadableFeed('not_newsml');
        }

        $items = [];

        foreach (array_slice($nodes, 0, Text::MAX_ITEMS) as $node) {
            if (($item = $this->item($node)) instanceof WireItemData) {
                $items[] = $item;
            }
        }

        return $items;
    }

    private function item(SimpleXMLElement $node): ?WireItemData
    {
        $node->registerXPathNamespace('g', self::G2);
        $node->registerXPathNamespace('h', self::XHTML);
        $value = static function (string $path) use ($node): ?string {
            $found = $node->xpath($path) ?: [];

            return isset($found[0]) ? (string) $found[0] : null;
        };

        $guid = Text::line((string) $node['guid'], 500);
        $headline = Text::line($value('g:contentMeta/g:headline'));

        if ($guid === null || $headline === null) {
            return null;
        }

        $html = '';

        foreach ($node->xpath('g:contentSet/g:inlineXML//h:body') ?: [] as $bodyNode) {
            $html .= (string) $bodyNode->asXML();
        }

        if ($html === '') {
            $html = (string) $value('g:contentSet/g:inlineData');
        }

        $subjects = [];

        foreach ($node->xpath('g:contentMeta/g:subject') ?: [] as $subject) {
            $subjects[] = (string) $subject['qcode'];
            $subjects[] = (string) $subject['uri'];
        }

        $languages = $node->xpath('g:contentMeta/g:language') ?: [];
        $language = Text::line(isset($languages[0]) ? (string) $languages[0]['tag'] : null, 10)
            ?? Text::line((string) $node->attributes('xml', true)['lang'], 10);

        return new WireItemData(
            guid: $guid,
            headline: $headline,
            summary: Text::line($value('g:contentMeta/g:description'), 1000),
            text: Text::paragraphs($html),
            byline: Text::line($value('g:contentMeta/g:by'), 200),
            url: null,
            publishedAt: Text::date($value('g:contentMeta/g:contentCreated') ?? $value('g:itemMeta/g:firstCreated') ?? $value('g:itemMeta/g:versionCreated')),
            language: $language === null ? null : substr($language, 0, 2),
            subjects: Text::mediaTopics($subjects),
        );
    }
}
