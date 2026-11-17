<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/**
 * The cookie banner (mockups/PublicChrome): non-modal, pinned to the bottom,
 * refuse and accept with equal weight, shown only until the reader chooses
 * and only when something on the site needs consent.
 */
final class ConsentBanner extends Component
{
    public function __construct(private readonly Consent $consent, private readonly Editions $editions) {}

    #[Override]
    public function shouldRender(): bool
    {
        return ! $this->consent->decided() && $this->consent->purposes() !== [] && ! request()->routeIs('consent.*');
    }

    #[Override]
    public function render(): View
    {
        $locale = $this->editions->current();

        return view('platform.consent-banner', [
            'purposes' => $this->consent->purposes(),
            'settings' => self::settingsUrl($locale),
            'return' => request()->getRequestUri(),
        ]);
    }

    public static function settingsUrl(string $locale): string
    {
        $prefix = resolve(Editions::class)->prefix($locale);
        $path = $locale === 'ro' ? 'cookie-uri' : 'cookies';

        return url(trim($prefix.'/'.$path, '/'));
    }
}
