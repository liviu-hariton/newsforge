<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Support;

use App\Modules\Analytics\Contracts\MostRead;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\Genre;
use App\Modules\Fronts\Data\Section;
use App\Modules\Fronts\Data\SlotType;
use App\Modules\Fronts\Models\Front;
use App\Modules\Fronts\Models\FrontSlot;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Data\MediaData;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;

/**
 * Resolves a front's slots into sections: pinned stories first, then each
 * slot's rule. A story appears once per front. A newsroom that has not built
 * a front gets a sensible default.
 */
final class FrontBuilder
{
    /** @var list<int> */
    private array $used = [];

    public function __construct(
        private readonly Articles $articles,
        private readonly Terms $terms,
        private readonly MostRead $mostRead,
        private readonly MediaLibrary $media,
    ) {}

    /**
     * @param  list<int>  $scope  category ids that slots without their own category draw from
     * @return array{sections: list<Section>, media: array<int, MediaData>, used: list<int>}
     */
    public function build(string $kind, ?int $targetId, string $locale, array $scope = []): array
    {
        $this->used = [];
        $front = Front::query()->with('slots')->where('kind', $kind)->where('target_id', $targetId)->where('locale', $locale)->first();
        $slots = $front instanceof Front && $front->slots->isNotEmpty() ? $front->slots->all() : $this->defaults($kind, $locale);
        $sections = [];

        foreach ($slots as $slot) {
            $section = $this->section($slot, $locale, $scope);

            if ($section instanceof Section && $section->stories !== []) {
                $sections[] = $section;
            }
        }

        $mediaIds = [];

        foreach ($sections as $section) {
            foreach ([...$section->stories, ...$section->rail] as $story) {
                if ($story->leadMediaId !== null) {
                    $mediaIds[] = $story->leadMediaId;
                }
            }
        }

        return ['sections' => $sections, 'media' => $this->media->many($mediaIds, $locale), 'used' => $this->used];
    }

    /** @param list<int> $scope */
    private function section(FrontSlot $slot, string $locale, array $scope): ?Section
    {
        $count = $slot->count();
        $category = $slot->setting('category_id');
        $categories = $category !== null ? $this->terms->categoryWithDescendants($category) : $scope;

        return match ($slot->type) {
            SlotType::Lead => $this->lead($slot, $locale, $categories, $count),
            SlotType::Grid => new Section(SlotType::Grid, $slot->title, $this->fill($slot, new ArticleQuery(locale: $locale, categoryIds: $categories, limit: $count, withImageOnly: true))),
            SlotType::Latest => new Section(SlotType::Latest, $slot->title, $this->fill($slot, new ArticleQuery(locale: $locale, categoryIds: $categories, limit: $count))),
            SlotType::Opinion => new Section(SlotType::Opinion, $slot->title ?? (string) __('fronts.slots.opinion'), $this->fill($slot, new ArticleQuery(locale: $locale, genres: [Genre::Opinion], limit: $count))),
            SlotType::Category => $this->category($slot, $locale, $category, $count),
            SlotType::Series => $this->series($slot, $locale, $count),
            SlotType::MostRead => new Section(SlotType::MostRead, $slot->title ?? (string) __('fronts.slots.most_read'), $this->take($this->articles->many($this->mostRead->articleIds($locale, MostRead::DAY, $count + 5)), $count)),
        };
    }

    /** @param list<int> $categories */
    private function lead(FrontSlot $slot, string $locale, array $categories, int $count): Section
    {
        $pinned = $this->take($this->articles->many($slot->pinnedIds()), $count);
        $hero = $pinned === [] ? $this->take($this->articles->query(new ArticleQuery(locale: $locale, categoryIds: $categories, excludeIds: $this->used, limit: 1, withImageOnly: true)), 1) : [];
        $rest = $this->take($this->articles->query(new ArticleQuery(locale: $locale, categoryIds: $categories, excludeIds: $this->used, limit: $count)), $count - count($pinned) - count($hero));
        $rail = $this->take($this->articles->query(new ArticleQuery(locale: $locale, categoryIds: $categories, excludeIds: $this->used, limit: 6)), 6);

        return new Section(SlotType::Lead, $slot->title, [...$pinned, ...$hero, ...$rest], rail: $rail);
    }

    private function category(FrontSlot $slot, string $locale, ?int $categoryId, int $count): ?Section
    {
        $term = $categoryId === null ? null : $this->terms->find(Terms::CATEGORY, $categoryId, $locale);

        if (! $term instanceof TermData) {
            return null;
        }

        return new Section(
            SlotType::Category,
            $slot->title ?? $term->name,
            $this->fill($slot, new ArticleQuery(locale: $locale, categoryIds: $this->terms->categoryWithDescendants($term->id), limit: $count)),
            linkUrl: $term->url,
            linkLabel: (string) __('fronts.all_in', ['name' => $term->name]),
        );
    }

    private function series(FrontSlot $slot, string $locale, int $count): ?Section
    {
        $topicId = $slot->setting('topic_id');
        $topic = $topicId === null ? null : $this->terms->find(Terms::TOPIC, $topicId, $locale);

        if (! $topic instanceof TermData) {
            return null;
        }

        $stories = $this->take($this->articles->query(new ArticleQuery(locale: $locale, topicId: $topic->id, limit: $count, oldestFirst: $topic->isSeries)), $count, dedupe: false);

        return new Section(SlotType::Series, $slot->title ?? $topic->name, $stories, linkUrl: $topic->url, linkLabel: (string) __('fronts.follow_series'), isSeries: $topic->isSeries);
    }

    /** @return list<ArticleSummary> */
    private function fill(FrontSlot $slot, ArticleQuery $query): array
    {
        $pinned = $this->take($this->articles->many($slot->pinnedIds()), $query->limit);
        $remaining = $query->limit - count($pinned);

        if ($remaining <= 0) {
            return $pinned;
        }

        $more = $this->articles->query(new ArticleQuery(
            locale: $query->locale,
            categoryIds: $query->categoryIds,
            genres: $query->genres,
            excludeIds: $this->used,
            limit: $remaining,
            withImageOnly: $query->withImageOnly,
        ));

        return [...$pinned, ...$this->take($more, $remaining)];
    }

    /**
     * Keeps the stories not shown yet on this front, up to $limit.
     *
     * @param  list<ArticleSummary>  $stories
     * @return list<ArticleSummary>
     */
    private function take(array $stories, int $limit, bool $dedupe = true): array
    {
        $kept = [];

        foreach ($stories as $story) {
            if (count($kept) >= $limit || ($dedupe && in_array($story->id, $this->used, true))) {
                continue;
            }

            $kept[] = $story;

            if ($dedupe) {
                $this->used[] = $story->id;
            }
        }

        return $kept;
    }

    /**
     * The front a newsroom gets before building its own.
     *
     * @return list<FrontSlot>
     */
    private function defaults(string $kind, string $locale): array
    {
        $slot = static fn (SlotType $type, array $settings = [], ?string $title = null): FrontSlot => new FrontSlot(['type' => $type, 'settings' => $settings, 'title' => $title]);

        if ($kind !== Front::HOME) {
            return [$slot(SlotType::Lead, ['count' => 4])];
        }

        $slots = [
            $slot(SlotType::Lead),
            $slot(SlotType::Grid, ['count' => 6], (string) __('fronts.more_news')),
            $slot(SlotType::Opinion),
            $slot(SlotType::MostRead),
        ];

        foreach (array_slice(array_values(array_filter($this->terms->categoryTree($locale), static fn (array $row): bool => $row['depth'] === 0)), 0, 4) as $row) {
            $slots[] = $slot(SlotType::Category, ['category_id' => $row['term']->id, 'count' => 5]);
        }

        return $slots;
    }
}
