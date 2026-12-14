<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Middleware;

use App\Modules\Fronts\Support\HeadlineTests;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts a click on a tested headline when its story opens (GET with ?ht=). */
final readonly class CountHeadlineClick
{
    public function __construct(private HeadlineTests $tests) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->query->has(HeadlineTests::PARAMETER)) {
            $this->tests->click($request);
        }

        return $next($request);
    }
}
