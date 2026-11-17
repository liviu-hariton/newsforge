<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Consent\CookieConsent;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Data\ConsentPurpose;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The cookie settings page and the banner's three buttons; both work without JavaScript. */
final readonly class ConsentController
{
    public function show(Consent $consent, Editions $editions): Response
    {
        return response()->view('platform.consent', [
            'purposes' => $consent->purposes(),
            'granted' => $consent->grantedPurposes(),
            'decided' => $consent->decided(),
            'locale' => $editions->current(),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Consent $consent): RedirectResponse
    {
        $keys = array_map(static fn (ConsentPurpose $p): string => $p->key, $consent->purposes());
        $chosen = match ($request->string('choice')->value()) {
            'accept' => $keys,
            'reject' => [],
            default => array_values(array_intersect($keys, array_filter((array) $request->input('purposes', []), is_string(...)))),
        };

        return redirect()->to($this->back($request->string('return')->value()))
            ->withCookie(cookie(CookieConsent::COOKIE, CookieConsent::value($chosen), CookieConsent::MINUTES, secure: $request->isSecure(), httpOnly: true, sameSite: 'lax'))
            ->with('consent_saved', true);
    }

    /** Only this site's own paths. */
    private function back(string $path): string
    {
        return url(str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_contains($path, '\\') && preg_match('/[\s\x00-\x1F]/', $path) !== 1 ? $path : '/');
    }
}
