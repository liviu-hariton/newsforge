<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Syndication;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\ArticleTexts;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\ArticleText;
use App\Modules\Distribution\Models\SyndicationPartner;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Data\MediaData;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\MediaTopic;
use App\Modules\Taxonomy\Data\TermData;
use DateTimeInterface;

/**
 * The stories a partner gets (PLAN › Syndication out), newest first, in one
 * edition, from the partner's sections (all when none are set), with their
 * text as the access policy allows it and their IPTC subjects.
 */
final readonly class PartnerFeed
{
    public const int LIMIT = 50;

    public function __construct(
        private Articles $articles,
        private ArticleTexts $texts,
        private Terms $terms,
        private MediaTopics $topics,
        private MediaLibrary $media,
        private Newsroom $newsroom,
    ) {}

    /** @return list<SyndicatedStory> */
    public function stories(SyndicationPartner $partner, string $locale, ?DateTimeInterface $since, int $limit = self::LIMIT): array
    {
        $categories = [];

        foreach ($partner->category_ids ?? [] as $id) {
            $categories = [...$categories, ...$this->terms->categoryWithDescendants($id)];
        }

        // Sections chosen but all gone (deleted since): nothing, never every section.
        if ($partner->category_ids !== null && $categories === []) {
            return [];
        }

        $stories = $since instanceof DateTimeInterface
            ? array_values(array_filter($this->articles->publishedSince($since, $locale, 500), static fn (ArticleSummary $story): bool => $categories === [] || in_array($story->categoryId, $categories, true)))
            : $this->articles->query(new ArticleQuery(locale: $locale, categoryIds: array_values(array_unique($categories)), limit: $limit));
        $stories = array_slice($stories, 0, $limit);

        $images = $this->media->many(array_values(array_filter(array_map(static fn (ArticleSummary $s): ?int => $s->leadMediaId, $stories))), $locale);
        $holder = $this->newsroom->identity($locale)->legalName ?? $this->newsroom->identity($locale)->name;
        $result = [];

        foreach ($stories as $story) {
            $text = $this->texts->forPartner($story->id, $partner->full_text);

            if (! $text instanceof ArticleText) {
                continue;
            }

            $image = $story->leadMediaId === null ? null : ($images[$story->leadMediaId] ?? null);

            $result[] = new SyndicatedStory(
                story: $story,
                text: $text,
                subjects: $this->subjects($story, $locale),
                tags: array_map(static fn (TermData $tag): string => $tag->name, $this->terms->many(Terms::TAG, $story->tagIds, $locale)),
                section: $story->categoryId === null ? null : $this->terms->find(Terms::CATEGORY, $story->categoryId, $locale)?->name,
                image: $image instanceof MediaData && ! $image->isPrivate ? $image : null,
                copyrightHolder: $holder,
            );
        }

        return $result;
    }

    /** @return list<MediaTopic> the story's own topics, then its section's (or the nearest parent section's) */
    private function subjects(ArticleSummary $story, string $locale): array
    {
        $section = null;

        if ($story->categoryId !== null) {
            foreach (array_reverse($this->terms->categoryTrail($story->categoryId, $locale)) as $category) {
                if ($category->mediaTopic !== null) {
                    $section = $category->mediaTopic;

                    break;
                }
            }
        }

        return $this->topics->many([...$story->mediaTopics, ...($section === null ? [] : [$section])], $locale);
    }
}
