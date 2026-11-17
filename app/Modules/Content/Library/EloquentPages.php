<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Contracts\Pages;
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
}
