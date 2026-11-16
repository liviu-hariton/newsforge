<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Modules\Platform\Install\InstallState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The wizard exists only until the newsroom is installed; after that /install is
 * a 404 for good (re-running needs `newsforge:install --force` on the server).
 * Every step after the first needs the setup token, entered once per session.
 */
final readonly class InstallerOpen
{
    public const string SESSION_KEY = 'install.token_ok';

    public function __construct(private InstallState $install) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($this->install->isInstalled(), 404);

        if (! $request->routeIs('install.welcome', 'install.token') && $request->session()->get(self::SESSION_KEY) !== true) {
            return to_route('install.welcome');
        }

        return $next($request);
    }
}
