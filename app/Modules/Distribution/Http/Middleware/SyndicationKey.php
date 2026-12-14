<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Http\Middleware;

use App\Modules\Distribution\Models\SyndicationPartner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Finds the partner by its key (bearer token or ?key=); 401 for a missing, unknown or switched-off key. */
final readonly class SyndicationKey
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->bearerToken() ?? $request->query('key');
        $partner = is_string($key) && str_starts_with($key, SyndicationPartner::PREFIX)
            ? SyndicationPartner::query()->where('key_hash', SyndicationPartner::hash($key))->where('is_active', true)->first()
            : null;

        if (! $partner instanceof SyndicationPartner) {
            return response()->json(['message' => 'A valid partner key is required.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $partner->newQuery()->whereKey($partner->id)->update(['requests' => $partner->requests + 1, 'last_used_at' => now()]);
        $request->attributes->set('syndication_partner', $partner);

        return $next($request);
    }
}
