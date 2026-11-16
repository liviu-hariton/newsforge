<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RouteDefinition;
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
