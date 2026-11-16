<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Http\Controllers;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every public path that no other route claims: the edition front pages
 * ("/", "/en") and everything in the slug registry. A path that moved answers
 * 301 to its current address; a retired one answers 410.
 */
final class PublicPathController
{
    /**
     * Dependencies come per call: Laravel keeps a route's controller instance,
     * and the editions switched on may change between requests.
     */
    public function __invoke(Request $request, SlugRegistry $slugs, SlugHandlers $handlers, Editions $editions, string $path = ''): Response
    {
        $path = $slugs->normalise($path);
        $locale = $editions->default();
        $segments = explode('/', $path, 2);

        if ($segments[0] !== '' && $segments[0] !== $locale && $editions->isEnabled($segments[0])) {
            $locale = $segments[0];
            $path = $segments[1] ?? '';
        }

        app()->setLocale($locale);

        if ($path === '') {
            return $this->render($request, $handlers, new SlugMatch(SlugHandlers::HOME, 0, $locale, '', true, ''));
        }

        $match = $slugs->resolve($locale, $path);

        if (! $match instanceof SlugMatch) {
            abort(404);
        }

        if (! $match->isCurrent) {
            abort_if($match->currentPath === null, 410);

            return redirect($editions->prefix($locale).'/'.$match->currentPath, 301);
        }

        return $this->render($request, $handlers, $match);
    }

    private function render(Request $request, SlugHandlers $handlers, SlugMatch $match): Response
    {
        $handler = $handlers->for($match->type);

        abort_if(! $handler instanceof SlugHandler, 404);

        return $handler->render($request, $match);
    }
}
