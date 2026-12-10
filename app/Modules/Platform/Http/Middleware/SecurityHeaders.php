<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The headers every response carries, whatever server sits in front: a self-hosted newsroom cannot count on its
 * web server adding them. A header a response already set (the tip form's stricter Referrer-Policy, the
 * newsletter preview's CSP) is left as it is.
 */
final readonly class SecurityHeaders
{
    private const array HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        // No page of the site is meant to be framed by another site (clickjacking on the admin and the forms).
        'X-Frame-Options' => 'SAMEORIGIN',
        'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'",
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), usb=(), interest-cohort=()',
        'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
    ];

    /** One year; set only on https responses of a live site, so a local or staging copy never pins a browser. */
    private const string HSTS = 'max-age=31536000';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // The public demo is rebuilt every night from invented stories: never in a search index.
        if (config('newsforge.demo.install') === true) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure() && app()->environment('production') && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', self::HSTS);
        }

        return $response;
    }
}
