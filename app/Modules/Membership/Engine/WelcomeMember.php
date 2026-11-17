<?php

declare(strict_types=1);

namespace App\Modules\Membership\Engine;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Data\MembershipStarted;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Notifications\MembershipMail;
use App\Modules\Membership\Support\MembershipPages;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Support\Facades\Notification;

/** The welcome e-mail: what the member pays, when it renews, and where to cancel. */
final readonly class WelcomeMember
{
    public function __construct(private ReaderAccounts $readers, private MembershipPages $pages) {}

    public function handle(MembershipStarted $started): void
    {
        $membership = Membership::query()->with('plan')->find($started->membershipId);
        $reader = $this->readers->find($started->readerId);

        if (! $membership instanceof Membership || ! $reader instanceof ReaderView) {
            return;
        }

        $locale = $membership->locale;
        Notification::route('mail', $reader->email)->notify(new MembershipMail('started', $this->pages->url('account', $locale), $locale, [
            'plan' => $membership->plan->nameIn($locale),
            'amount' => MoneyFormat::format($membership->money(), $locale),
            'every' => $membership->interval->every($membership->interval_count, $locale),
            'date' => Dates::long($membership->current_period_end, $locale),
        ]));
    }
}
