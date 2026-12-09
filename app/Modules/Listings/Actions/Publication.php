<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingNotice;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\Occurrences;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * A listing's time on the site. It goes up once approved and, when it costs
 * something, paid; a classified or a job stays up for the period in the
 * settings (a job also until its deadline), an event until its last date is
 * over. An edit that goes back to the moderator keeps the period already
 * running; only a renewal adds to it.
 */
final readonly class Publication
{
    public function __construct(private ListingSettings $settings) {}

    public function publish(Listing $listing): void
    {
        $now = CarbonImmutable::now();
        $running = $listing->expires_at !== null && $listing->expires_at->isFuture() && $listing->published_at !== null;

        $listing->update([
            'status' => 'published',
            'published_at' => $listing->published_at ?? $now,
            'expires_at' => $listing->type === 'event' ? Occurrences::over($listing) : ($running ? $listing->expires_at : $now->addDays($this->settings->duration($listing->type))),
            'featured_until' => $listing->featured_days > 0 ? $now->addDays($listing->featured_days) : $listing->featured_until,
            'featured_days' => 0,
            'reminded_at' => null,
        ]);
        ListingNotice::send($listing, 'published');
    }

    /** Whether the author may renew it now: a classified or a job, up or ended, not removed. */
    public function renewable(Listing $listing): bool
    {
        return $listing->type !== 'event' && in_array($listing->status, ['published', 'expired'], true)
            && ($listing->status === 'expired' || ($listing->expires_at !== null && $listing->expires_at->lessThanOrEqualTo(CarbonImmutable::now()->addDays(max(1, $this->settings->remind_days)))));
    }

    /**
     * Another period: at once when listing is free, after the payment when not.
     * The content has not changed, so it does not wait for a moderator again.
     */
    public function renew(Listing $listing): void
    {
        $fee = $this->settings->fee($listing->type)->getMinorAmount()->toInt();

        if ($fee > 0) {
            $listing->update(['status' => 'awaiting_payment', 'fee' => $fee, 'paid_at' => null, 'payment_reference' => null, 'renewals' => $listing->renewals + 1]);

            return;
        }

        $this->extend($listing);
        $listing->update(['renewals' => $listing->renewals + 1]);
    }

    /** A renewal paid for (or free): the period runs on from its end, or from now if it had ended. */
    public function extend(Listing $listing): void
    {
        $from = $listing->expires_at !== null && $listing->expires_at->isFuture() ? $listing->expires_at : CarbonImmutable::now();
        $listing->update(['status' => 'published', 'expires_at' => $from->addDays($this->settings->duration($listing->type)), 'reminded_at' => null]);
        ListingNotice::send($listing, 'renewed');
    }

    /** The hourly task: take down what has ended, remind authors whose listing ends soon. */
    public function sweep(): int
    {
        $now = CarbonImmutable::now();
        $ended = 0;

        foreach (Listing::query()->live()->where(static fn (Builder $q): Builder => $q->where('expires_at', '<=', $now)->orWhere('deadline', '<', $now->startOfDay()))->get() as $listing) {
            $listing->update(['status' => 'expired']);
            $ended++;
        }

        foreach (Listing::query()->live()->whereIn('type', ['classified', 'job'])->whereNull('reminded_at')->whereNotNull('reader_id')
            ->where('expires_at', '<=', $now->addDays(max(1, $this->settings->remind_days)))->get() as $listing) {
            $listing->update(['reminded_at' => $now]);
            ListingNotice::send($listing, 'expiring');
        }

        return $ended;
    }
}
