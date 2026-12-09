<?php

declare(strict_types=1);

namespace App\Website\Http;

use App\Modules\Platform\Contracts\Editions;
use App\Website\Docs\DocPage;
use App\Website\Docs\DocsLibrary;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** newsforge.eu/docs: the documentation of the release the site runs, as HTML or, with .md, as written. */
final readonly class DocsController
{
    public function __construct(private DocsLibrary $docs, private Editions $editions) {}

    public function __invoke(Request $request, string $path = ''): Response
    {
        abort_unless(config()->boolean('newsforge.website.enabled'), 404);
        // The docs are written in English and sit in the main edition's chrome.
        app()->setLocale($this->editions->default());

        $markdown = str_ends_with($path, '.md') || $request->routeIs('website.docs.markdown');
        $page = $this->docs->find(str_ends_with($path, '.md') ? substr($path, 0, -3) : $path);
        abort_unless($page instanceof DocPage, 404);
        $canonical = $this->docs->url($page->path);

        if ($markdown || $request->prefers(['text/html', 'text/markdown']) === 'text/markdown') {
            return response($page->markdown, 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Link' => '<'.$canonical.'>; rel="canonical"',
                'Vary' => 'Accept',
            ]);
        }

        return response()->view('website.docs', [
            'page' => $page,
            'canonical' => $canonical,
            'navigation' => $this->docs->navigation(),
            'docs' => $this->docs,
        ])->header('Vary', 'Accept');
    }
}
