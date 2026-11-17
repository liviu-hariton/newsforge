<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Body\Document;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Support\Romanian;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

/**
 * Creates or changes a page in every edition. A published page claims its
 * address in each edition where it has a title; an unpublished one answers 410.
 */
final readonly class SavePage
{
    public function __construct(private ConnectionInterface $db, private SlugRegistry $slugs, private Editions $editions) {}

    /**
     * @param  array{title: array<string, string|null>, slug?: array<string, string|null>, body?: array<string, array<mixed>|null>, seo_title?: array<string, string|null>, seo_description?: array<string, string|null>, trust_role?: string|null, is_published?: bool}  $data
     */
    public function handle(Page $page, array $data, ?int $userId = null): Page
    {
        return $this->db->transaction(function () use ($page, $data, $userId): Page {
            foreach ($this->editions->enabled() as $locale) {
                $title = $data['title'][$locale] ?? null;

                if (! is_string($title) || trim($title) === '') {
                    continue;
                }

                $page->setTranslation('title', $locale, Romanian::commas(trim($title)));
                $typed = $data['slug'][$locale] ?? null;
                $current = $page->getTranslation('slug', $locale, false);
                $page->setTranslation('slug', $locale, Str::slug(is_string($typed) && $typed !== '' ? $typed : (is_string($current) && $current !== '' ? $current : $title)));

                if (array_key_exists($locale, $data['body'] ?? [])) {
                    $page->setTranslation('body', $locale, Document::normalise($data['body'][$locale]));
                }

                foreach (['seo_title', 'seo_description'] as $field) {
                    $value = $data[$field][$locale] ?? null;
                    is_string($value) && $value !== '' ? $page->setTranslation($field, $locale, $value) : $page->forgetTranslation($field, $locale);
                }
            }

            $publish = $data['is_published'] ?? $page->is_published;
            $page->trust_role = $data['trust_role'] ?? null;
            $page->is_published = $publish;
            $page->published_at = $publish ? ($page->published_at ?? CarbonImmutable::now()) : $page->published_at;
            $page->updated_by = $userId;
            $page->save();

            if (! $publish) {
                $this->slugs->retire(Page::TYPE, $page->id);

                return $page;
            }

            foreach ($this->editions->enabled() as $locale) {
                $slug = $page->getTranslation('slug', $locale, false);

                if (is_string($slug) && $slug !== '') {
                    $this->slugs->claim(Page::TYPE, $page->id, $locale, $slug);
                }
            }

            return $page;
        });
    }
}
