<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

/*
| The web server answers from public/ before Laravel sees a request: nginx's
| `try_files $uri $uri/` and Apache's `!-d` rewrite rule both stop at an
| existing file or directory. A public/admin folder made /admin (the page
| staff land on after signing in) a 403, while every test still passed.
*/
it('keeps public/ from shadowing a route', function (): void {
    $segments = collect(Route::getRoutes()->getRoutes())
        ->map(static fn (RouteDefinition $route): string => explode('/', trim($route->uri(), '/'))[0])
        ->filter(static fn (string $segment): bool => $segment !== '' && ! str_contains($segment, '{'))
        // public/storage is the storage:link symlink that the storage/{path} route stands in for.
        ->reject(static fn (string $segment): bool => $segment === 'storage')
        ->unique()
        ->values();

    expect($segments)->toContain('admin', 'install');

    foreach ($segments as $segment) {
        expect(file_exists(public_path($segment)))->toBeFalse(sprintf('public/%s shadows the /%s routes', $segment, $segment));
    }
});

/*
| Laravel keeps one route per method and URI: a second "{edition}/{word}" from
| another module silently replaced the first, and /en/corrections and
| /en/search answered 404 while each module's own tests passed.
*/
it('gives every route its own method and URI', function (): void {
    $collection = new class extends RouteCollection
    {
        /** @var list<string> */
        public array $clashes = [];

        public function add(RouteDefinition $route): RouteDefinition
        {
            $domainAndUri = $route->getDomain().$route->uri();

            foreach ($route->methods() as $method) {
                if (isset($this->routes[$method][$domainAndUri]) || isset($this->domainRoutes[$method][$domainAndUri])) {
                    $this->clashes[] = $method.' '.$domainAndUri;
                }
            }

            return parent::add($route);
        }
    };

    $router = new Router(resolve('events'), app());
    $router->setRoutes($collection);
    $original = Route::getFacadeRoot();
    Route::swap($router);

    try {
        foreach ([...(array) glob(base_path('app/Modules/*/Routes/*.php')), base_path('routes/web.php')] as $file) {
            require (string) $file;
        }
    } finally {
        Route::swap($original);
    }

    expect($collection->clashes)->toBe([]);
});

it('serves the corrections and search pages in every edition', function (): void {
    enableEditions('ro', 'en');

    $this->get('/corecturi')->assertOk();
    $this->get('/en/corrections')->assertOk()->assertSee('<html lang="en"', false);
    $this->get('/cautare')->assertOk();
    $this->get('/en/search')->assertOk()->assertSee('<html lang="en"', false);
});
