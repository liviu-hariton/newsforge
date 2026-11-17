<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Search engine crawlers, verified the way their operators publish (reverse
 * DNS to their domain, then forward DNS back to the same address): they read
 * the whole story and the paywall markup says it is not free. A user agent
 * alone proves nothing.
 */
final readonly class Crawlers
{
    /**
     * User agent token => the host names its operator verifies with. Only
     * domains the operator alone controls: anyone can rent a server whose
     * reverse DNS ends in googleusercontent.com.
     */
    private const array KNOWN = [
        'Googlebot' => ['.googlebot.com'],
        'Google-InspectionTool' => ['.googlebot.com'],
        'bingbot' => ['.search.msn.com'],
    ];

    public function verified(?Request $request): bool
    {
        $agent = $request?->userAgent() ?? '';
        $ip = $request?->ip();
        $domains = array_find(self::KNOWN, static fn (array $hosts, string $token): bool => str_contains($agent, $token));

        if ($domains === null || $ip === null) {
            return false;
        }

        return Cache::remember('crawler:'.$ip, now()->addDay(), static function () use ($ip, $domains): bool {
            $host = gethostbyaddr($ip);

            if (! is_string($host) || $host === $ip || ! array_any($domains, static fn (string $domain): bool => str_ends_with(strtolower($host), $domain))) {
                return false;
            }

            return in_array($ip, gethostbynamel($host) ?: [], true);
        });
    }
}
