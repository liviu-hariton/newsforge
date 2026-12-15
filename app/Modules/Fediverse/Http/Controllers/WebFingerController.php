<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Http\Controllers;

use App\Modules\Fediverse\Support\Accounts;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** WebFinger (RFC 7033): how a search for @news@host on another server finds the account. */
final readonly class WebFingerController
{
    public function __construct(private Accounts $accounts, private Editions $editions) {}

    public function __invoke(Request $request): JsonResponse
    {
        $resource = $request->query('resource');
        $locale = is_string($resource) && $this->accounts->enabled() ? $this->locale($resource) : null;
        abort_if($locale === null, 404);

        $subject = 'acct:'.$this->accounts->username($locale).'@'.$this->accounts->host();
        $home = url($this->editions->prefix($locale) ?: '/');

        return response()->json([
            'subject' => $subject,
            'aliases' => [$this->accounts->actorId($locale), $home],
            'links' => [
                ['rel' => 'self', 'type' => 'application/activity+json', 'href' => $this->accounts->actorId($locale)],
                ['rel' => 'http://webfinger.net/rel/profile-page', 'type' => 'text/html', 'href' => $home],
            ],
        ], 200, ['Content-Type' => 'application/jrd+json', 'Access-Control-Allow-Origin' => '*', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES);
    }

    private function locale(string $resource): ?string
    {
        if (preg_match('/^acct:([^@]+)@(.+)$/i', $resource, $match) === 1) {
            return mb_strtolower($match[2]) === mb_strtolower($this->accounts->host()) ? $this->accounts->locale($match[1]) : null;
        }

        foreach ($this->editions->enabled() as $locale) {
            if ($resource === $this->accounts->actorId($locale)) {
                return $locale;
            }
        }

        return null;
    }
}
