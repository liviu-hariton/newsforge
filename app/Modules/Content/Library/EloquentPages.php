<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\TrustRoles;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;

final readonly class EloquentPages implements Pages
{
    public function __construct(private SlugRegistry $slugs, private Editions $editions) {}

    public function trustLinks(?string $locale = null): array
    {
        $locale ??= $this->editions->current();
        $links = [];
        $pages = Page::query()->where('is_published', true)->whereNotNull('trust_role')->get()->keyBy('trust_role');

        foreach (TrustRoles::ROLES as $role) {
            $page = $pages->get($role);

            if (! $page instanceof Page) {
                continue;
            }

            $url = $this->slugs->url(Page::TYPE, $page->id, $locale) ?? $this->slugs->url(Page::TYPE, $page->id, $this->editions->default());
            $title = $page->getTranslation('title', $locale, false) ?: $page->getTranslation('title', $this->editions->default(), false);

            if ($url !== null && is_string($title) && $title !== '') {
                $links[$role] = ['title' => $title, 'url' => $url];
            }
        }

        return $links;
    }

    public function correctionsUrl(string $locale): string
    {
        return url($this->editions->prefix($locale).'/'.($locale === 'ro' ? 'corecturi' : 'corrections'));
    }

    public function standingUrls(string $locale): array
    {
        $urls = [];

        foreach (Page::query()->where('is_published', true)->get(['id', 'updated_at']) as $page) {
            $url = $this->slugs->url(Page::TYPE, $page->id, $locale);

            if ($url !== null) {
                $urls[] = ['url' => $url, 'lastmod' => $page->updated_at];
            }
        }

        foreach (Author::query()->where('is_active', true)->get(['id', 'updated_at']) as $author) {
            $url = $this->slugs->url(Author::TYPE, $author->id, $locale);

            if ($url !== null) {
                $urls[] = ['url' => $url, 'lastmod' => $author->updated_at];
            }
        }

        return $urls;
    }
}
