<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\AccessDecision;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/**
 * Under a story the reader cannot read in full (mockups/PublicPaywall,
 * ScreenPaywall, ScreenRegWallMobile): the membership ask, or the free
 * account ask; and, under the meter, the count of free stories left.
 * Honest and calm: no countdowns, never on top of the story.
 */
final class Paywall extends Component
{
    public function __construct(
        public AccessDecision $decision,
        private readonly Memberships $memberships,
        private readonly ReaderAccounts $readers,
        private readonly ReaderPages $readerPages,
        private readonly Editions $editions,
        private readonly Drivers $drivers,
    ) {}

    #[Override]
    public function render(): View
    {
        $locale = $this->editions->current();
        $back = request()->getRequestUri();

        // Accounts off: no memberships to offer and nobody to sign in; a members-only story stays locked.
        $accounts = $this->readers->enabled();

        return view('components.paywall', [
            'reason' => $this->decision->reason,
            'offers' => $accounts ? $this->memberships->offers($locale) : [],
            'join' => $this->memberships->joinUrl($locale),
            'signIn' => $accounts ? $this->readerPages->url('login', $locale).'?next='.rawurlencode($back) : null,
            'link' => $this->readerPages->url('link', $locale),
            'back' => $back,
            'signedIn' => request()->hasSession() && $this->readers->current() instanceof ReaderView,
            'providers' => array_values(array_filter($this->drivers->enabled(DriverFamily::SignIn), static fn (DriverDefinition $d): bool => in_array($d->key, ['google', 'facebook', 'x'], true))),
            'social' => $this->readerPages->url('social', $locale),
            'month' => self::monthOf($locale),
        ]);
    }

    /** "noiembrie", "November": the month the meter counts. */
    public static function monthOf(string $locale): string
    {
        $now = CarbonImmutable::now()->timezone(config()->string('app.timezone'))->locale($locale);

        return $now instanceof CarbonImmutable ? $now->translatedFormat('F') : '';
    }
}
