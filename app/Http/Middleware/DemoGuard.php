<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On the demo install, refuses the writes listed in newsforge.demo.locked_routes:
 * the shared sign-ins stay usable and the next visitor finds the demo as built.
 * Does nothing anywhere else.
 */
final readonly class DemoGuard
{
    public function __construct(private Config $config) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->config->get('newsforge.demo.install') !== true || $request->isMethodSafe()) {
            return $next($request);
        }

        $locked = $this->config->get('newsforge.demo.locked_routes', []);

        if (! is_array($locked) || $locked === [] || ! $request->routeIs(...array_values(array_filter($locked, is_string(...))))) {
            return $next($request);
        }

        $message = __('demo.locked');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return back()->with($request->routeIs('readers.*') ? 'reader_status' : 'status', $request->routeIs('readers.*') ? $message : 'demo-locked');
    }
}
