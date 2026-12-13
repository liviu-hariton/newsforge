<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Modules\Platform\Install\Wizard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A wizard step opened before the steps it needs: back to the first one missing. */
final readonly class InstallStep
{
    public function __construct(private Wizard $wizard) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $step): Response
    {
        $missing = $this->wizard->blockedBy($step);

        return $missing === null ? $next($request) : to_route($missing);
    }
}
