<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Support;

use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Podcasts\Models\Episode;
use App\Modules\Podcasts\Models\Podcast;
use XMLWriter;

/**
 * The show's RSS 2.0 feed, with the tags Apple Podcasts and Spotify require
 * (itunes:*) and the Podcasting 2.0 guid and lock. Only episodes whose time
 * has come; the audio addresses answer only for those.
 */
final readonly class PodcastFeed
{
    public const int LIMIT = 300;

    public function __construct(private Newsroom $newsroom) {}

    public function xml(Podcast $podcast): string
    {
        $x = new XMLWriter;
        $x->openMemory();
        $x->setIndent(true);
        $x->startDocument('1.0', 'UTF-8');
        $x->startElement('rss');
        $x->writeAttribute('version', '2.0');
        $x->writeAttribute('xmlns:itunes', 'http://www.itunes.com/dtds/podcast-1.0.dtd');
        $x->writeAttribute('xmlns:podcast', 'https://podcastindex.org/namespace/1.0');
        $x->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        $x->writeAttribute('xmlns:content', 'http://purl.org/rss/1.0/modules/content/');
        $x->startElement('channel');

        $x->startElement('atom:link');
        $x->writeAttribute('href', $podcast->feedUrl());
        $x->writeAttribute('rel', 'self');
        $x->writeAttribute('type', 'application/rss+xml');
        $x->endElement();

        $x->writeElement('title', $podcast->title);
        $x->writeElement('link', $podcast->url());
        $x->writeElement('language', $podcast->language);
        $x->writeElement('description', $podcast->description);
        $x->writeElement('copyright', '© '.now()->year.' '.$this->newsroom->identity($podcast->language)->name);
        $x->writeElement('itunes:author', $podcast->author);
        $x->writeElement('itunes:explicit', $podcast->explicit ? 'true' : 'false');
        $x->writeElement('itunes:type', $podcast->type);

        if ($podcast->owner_email !== null) {
            $x->startElement('itunes:owner');
            $x->writeElement('itunes:name', $podcast->author);
            $x->writeElement('itunes:email', $podcast->owner_email);
            $x->endElement();
        }

        if (($cover = $podcast->coverUrl()) !== null) {
            $x->startElement('itunes:image');
            $x->writeAttribute('href', $cover);
            $x->endElement();
            $x->startElement('image');
            $x->writeElement('url', $cover);
            $x->writeElement('title', $podcast->title);
            $x->writeElement('link', $podcast->url());
            $x->endElement();
        }

        [$category, $sub] = Categories::split($podcast->category);
        $x->startElement('itunes:category');
        $x->writeAttribute('text', $category);

        if ($sub !== null) {
            $x->startElement('itunes:category');
            $x->writeAttribute('text', $sub);
            $x->endElement();
        }

        $x->endElement();

        $x->writeElement('podcast:guid', $podcast->guid());
        $x->startElement('podcast:locked');

        if ($podcast->owner_email !== null) {
            $x->writeAttribute('owner', $podcast->owner_email);
        }

        $x->text('yes');
        $x->endElement();

        foreach ($podcast->published()->limit(self::LIMIT)->get() as $episode) {
            $episode->setRelation('podcast', $podcast);
            $this->item($x, $episode);
        }

        $x->endElement();
        $x->endElement();
        $x->endDocument();

        return $x->outputMemory();
    }

    private function item(XMLWriter $x, Episode $episode): void
    {
        $x->startElement('item');
        $x->writeElement('title', $episode->title);
        $x->writeElement('link', $episode->url());
        $x->writeElement('description', $episode->description);
        $x->startElement('content:encoded');
        $x->writeCdata(str_replace(']]>', ']]&gt;', implode('', array_map(static fn (string $p): string => '<p>'.e($p).'</p>', $episode->paragraphs()))));
        $x->endElement();
        $x->startElement('guid');
        $x->writeAttribute('isPermaLink', 'false');
        $x->text($episode->guid);
        $x->endElement();
        $x->writeElement('pubDate', (string) $episode->published_at?->toRfc2822String());

        $x->startElement('enclosure');
        $x->writeAttribute('url', $episode->audioUrl());
        $x->writeAttribute('length', (string) $episode->audio_bytes);
        $x->writeAttribute('type', $episode->audio_mime === 'audio/x-m4a' ? 'audio/mp4' : $episode->audio_mime);
        $x->endElement();

        if ($episode->duration_seconds !== null) {
            $x->writeElement('itunes:duration', (string) $episode->duration_seconds);
        }

        $x->writeElement('itunes:episodeType', $episode->episode_type);

        if ($episode->season !== null) {
            $x->writeElement('itunes:season', (string) $episode->season);
        }

        if ($episode->number !== null) {
            $x->writeElement('itunes:episode', (string) $episode->number);
        }

        $x->writeElement('itunes:explicit', $episode->explicit ? 'true' : 'false');
        $x->endElement();
    }
}
