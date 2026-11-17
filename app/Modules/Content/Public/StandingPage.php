<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A standing page (about, contact, policies) in the reader's edition. */
final readonly class StandingPage implements SlugHandler
{
    public function __construct(private Renderer $renderer, private Editions $editions, private SlugRegistry $slugs) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $page = Page::query()->find($match->id);
        abort_unless($page instanceof Page && $page->is_published, 410);

        $locale = $match->locale;
        $title = $page->getTranslation('title', $locale, false) ?: $page->getTranslation('title', $this->editions->default(), false);
        $body = $page->getTranslation('body', $locale, false) ?: $page->getTranslation('body', $this->editions->default(), false);

        return response()->view('public.page', [
            'page' => $page,
            'locale' => $locale,
            'title' => is_string($title) ? $title : '',
            'body' => $this->renderer->html(is_array($body) ? $body : null, $locale),
            'seoTitle' => $page->getTranslation('seo_title', $locale, false) ?: null,
            'seoDescription' => $page->getTranslation('seo_description', $locale, false) ?: null,
            'canonical' => $this->slugs->url(Page::TYPE, $page->id, $locale),
            'translations' => $this->slugs->urls(Page::TYPE, $page->id),
        ]);
    }
}
