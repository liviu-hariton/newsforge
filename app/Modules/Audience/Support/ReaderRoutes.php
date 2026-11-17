<?php

declare(strict_types=1);

namespace App\Modules\Audience\Support;

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;

/** Registers a reader page twice: bare ("/cont/intrare") and under its edition ("/en/account/sign-in"). */
final class ReaderRoutes
{
    /**
     * @param  'get'|'post'|'put'|'delete'  $method
     * @param  string|null  $page  the page (a key of EditionReaderPages::WORDS), null for the account itself
     * @param  array{0: class-string, 1: string}  $action
     * @param  array<string, string>  $where
     * @param  list<string>  $middleware
     */
    public static function add(string $method, ?string $page, string $tail, array $action, string $name, array $where = [], array $middleware = []): void
    {
        $editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';
        $seen = [];

        // Literal words, one route per language: the router keys routes by their address, not their constraints.
        foreach (EditionReaderPages::WORDS as $language => $words) {
            $uri = $words['account'].($page !== null ? '/'.$words[$page] : '').$tail;

            if (isset($seen[$uri])) {
                continue;
            }

            $seen[$uri] = true;

            foreach ([$uri => '', '{edition}/'.$uri => '.edition'] as $path => $suffix) {
                $route = Route::match([strtoupper($method)], $path, $action);

                if ($route instanceof RegisteredRoute) {
                    $route->where($suffix === '' ? $where : ['edition' => $editions, ...$where])->middleware($middleware)->name('readers.'.$name.'.'.$language.$suffix);
                }
            }
        }
    }
}
