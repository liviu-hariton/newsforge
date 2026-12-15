<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Http\Controllers;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\ExplainsGone;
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

        // "…/feed" is the RSS of the page before it; "….md" its Markdown version.
        $feed = $path === 'feed' || str_ends_with($path, '/feed');
        $path = $feed ? (string) preg_replace('~/?feed$~', '', $path) : $path;

        if (! $feed && str_ends_with($path, '.md')) {
            $path = substr($path, 0, -3);
            $request->attributes->set(SlugHandlers::MARKDOWN, true);
        }

        if ($path === '') {
            $home = new SlugMatch(SlugHandlers::HOME, 0, $locale, '', true, '');

            return $this->render($request, $handlers, $home, $feed ? SlugHandlers::FEED : null);
        }

        $match = $slugs->resolve($locale, $path);

        if (! $match instanceof SlugMatch) {
            abort(404);
        }

        if (! $match->isCurrent) {
            if ($match->currentPath === null) {
                $handler = $handlers->for($match->type);
                $explained = $handler instanceof ExplainsGone ? $handler->gone($request, $match) : null;

                return $explained ?? abort(410);
            }

            $suffix = $feed ? '/feed' : ($request->attributes->get(SlugHandlers::MARKDOWN) === true ? '.md' : '');

            return redirect($editions->prefix($locale).'/'.$match->currentPath.$suffix, 301);
        }

        return $this->render($request, $handlers, $match, $feed ? SlugHandlers::FEED : null);
    }

    private function render(Request $request, SlugHandlers $handlers, SlugMatch $match, ?string $as = null): Response
    {
        $handler = $handlers->for($as ?? $match->type);

        abort_if(! $handler instanceof SlugHandler, 404);

        return $handler->render($request, $match);
    }
}
