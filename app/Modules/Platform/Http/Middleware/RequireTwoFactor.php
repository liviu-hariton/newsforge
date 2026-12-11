<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every staff account has two-factor authentication (PLAN › Roles and
 * permissions). Until it is confirmed, the admin only opens the security
 * page, where it is set up.
 */
final readonly class RequireTwoFactor
{
    public function __construct(private Config $config) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->config->get('newsforge.admin.two_factor_required') || $user->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        // The demo's shared owner (demo install only): its sign-in is printed on every page.
        if ($this->config->get('newsforge.demo.install') === true && $user->email === $this->config->get('newsforge.demo.accounts.owner.email')) {
            return $next($request);
        }

        if ($request->routeIs('admin.security')) {
            return $next($request);
        }

        return to_route('admin.security')->with('status', 'two-factor-required');
    }
}
