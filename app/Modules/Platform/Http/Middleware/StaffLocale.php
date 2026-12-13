<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin speaks the signed-in person's language (Account and security),
 * else the newsroom's main language. Public pages choose their edition's
 * language themselves, so only admin addresses are touched.
 */
final readonly class StaffLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $request->is('admin', 'admin/*')) {
            app()->setLocale($user->preferredLocale());
        }

        return $next($request);
    }
}
