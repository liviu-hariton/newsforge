<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Content\Body\Markdown;
use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Trust\Contracts\Ownership;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A standing page (about, contact, policies) in the reader's edition. */
final readonly class StandingPage implements SlugHandler
{
    public function __construct(
        private Renderer $renderer,
        private Editions $editions,
        private SlugRegistry $slugs,
        private Markdown $markdown,
        private Ownership $ownership,
        private Newsroom $newsroom,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $page = Page::query()->find($match->id);
        abort_unless($page instanceof Page && $page->is_published, 410);

        $locale = $match->locale;
        $title = $page->getTranslation('title', $locale, false) ?: $page->getTranslation('title', $this->editions->default(), false);
        $body = $page->getTranslation('body', $locale, false) ?: $page->getTranslation('body', $this->editions->default(), false);

        $canonical = (string) $this->slugs->url(Page::TYPE, $page->id, $locale);

        if ($request->attributes->get(SlugHandlers::MARKDOWN) === true || $request->prefers(['text/html', 'text/markdown']) === 'text/markdown') {
            return response('# '.(is_string($title) ? $title : '')."\n\n".$this->markdown->text(is_array($body) ? $body : null, $locale), 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Link' => '<'.$canonical.'>; rel="canonical"',
                'Vary' => 'Accept',
            ]);
        }

        return response()->view('public.page', [
            'page' => $page,
            'locale' => $locale,
            'title' => is_string($title) ? $title : '',
            'body' => $this->renderer->html(is_array($body) ? $body : null, $locale),
            'seoTitle' => $page->getTranslation('seo_title', $locale, false) ?: null,
            'seoDescription' => $page->getTranslation('seo_description', $locale, false) ?: null,
            'canonical' => $canonical,
            'translations' => $this->slugs->urls(Page::TYPE, $page->id),
            // The ownership page carries the EMFA disclosure; the masthead lists the bylines.
            'ownership' => $page->trust_role === 'ownership' ? $this->ownership->disclosure() : null,
            'identity' => $page->trust_role === 'ownership' ? $this->newsroom->identity() : null,
            'team' => $page->trust_role === 'masthead' ? Author::query()->where('is_active', true)->orderBy('name')->get()
                ->map(fn (Author $author): array => ['name' => $author->name, 'role' => $author->getTranslation('job_title', $locale, false) ?: null, 'url' => $this->slugs->url(Author::TYPE, $author->id, $locale)])->all() : [],
        ]);
    }
}
