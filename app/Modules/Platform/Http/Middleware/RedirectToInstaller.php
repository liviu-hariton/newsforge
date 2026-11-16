<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Modules\Platform\Install\InstallState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Until the newsroom is installed, every web request goes to the install wizard. */
final readonly class RedirectToInstaller
{
    public function __construct(private InstallState $install) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install', 'install/*', 'up', 'livewire/*') || $this->install->isInstalled()) {
            return $next($request);
        }

        return to_route('install.welcome');
    }
}
