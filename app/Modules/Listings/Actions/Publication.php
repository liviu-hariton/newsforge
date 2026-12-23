<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Data\PlanTerms;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingNotice;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\Occurrences;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * A listing's time on the site. It goes up once approved and, when it costs
 * something, paid; a classified or a job stays up for its plan's days, or for
 * the period in the settings when the newsroom wrote it (a job also until its
 * deadline), an event until its last date is over. An edit that goes back to
 * the moderator keeps the period already running; only a renewal adds to it,
 * so one whose time ran out meanwhile comes back ended, to be renewed.
 */
final readonly class Publication
{
    public function __construct(private ListingSettings $settings) {}

    /** @param bool $afresh a moderator puts it back after a mistake: a new period if the old one ended meanwhile */
    public function publish(Listing $listing, bool $afresh = false): void
    {
        $now = CarbonImmutable::now();

        if (! $afresh && $listing->type !== 'event' && $listing->published_at !== null && $listing->expires_at !== null && $listing->expires_at->isPast()) {
            $listing->update(['status' => 'expired']);
            ListingNotice::send($listing, 'ended');

            return;
        }

        $running = $listing->expires_at !== null && $listing->expires_at->isFuture() && $listing->published_at !== null;

        $listing->update([
            'status' => 'published',
            'published_at' => $listing->published_at ?? $now,
            'expires_at' => $listing->type === 'event' ? Occurrences::over($listing) : ($running ? $listing->expires_at : $now->addDays($listing->days ?? $this->settings->duration($listing->type))),
            'featured_until' => $listing->featured_days > 0 ? $now->addDays($listing->featured_days) : $listing->featured_until,
            'featured_days' => 0,
            'reminded_at' => null,
        ]);
        ListingNotice::send($listing, 'published');
    }

    /** Whether the author may renew it now: a classified or a job, up or ended, not removed; a job only while people can still apply. */
    public function renewable(Listing $listing): bool
    {
        return $listing->type !== 'event' && in_array($listing->status, ['published', 'expired'], true)
            && ($listing->deadline === null || $listing->deadline->endOfDay()->isFuture())
            && ($listing->status === 'expired' || ($listing->expires_at !== null && $listing->expires_at->lessThanOrEqualTo(CarbonImmutable::now()->addDays(max(1, $this->settings->remind_days)))));
    }

    /** A renewal, free or paid: the period runs on from its end, or from now if it had ended, on the plan's terms. */
    public function extend(Listing $listing, PlanTerms $terms): void
    {
        $now = CarbonImmutable::now();
        $from = $listing->expires_at !== null && $listing->expires_at->isFuture() ? $listing->expires_at : $now;
        $promoted = $listing->featured_until !== null && $listing->featured_until->isFuture() ? $listing->featured_until : $now;
        $up = in_array($listing->status, ['published', 'expired'], true);
        $listing->update([
            // One waiting for a moderator after an edit gets its days, and still waits.
            'status' => $up ? 'published' : $listing->status,
            'plan_id' => $terms->planId,
            'days' => $terms->days,
            'photo_limit' => max($terms->photos, $listing->getMedia(Listing::PHOTOS)->count()),
            'expires_at' => $from->addDays($terms->days ?? $this->settings->duration($listing->type)),
            'featured_until' => $terms->featuredDays > 0 ? $promoted->addDays($terms->featuredDays) : $listing->featured_until,
            'reminded_at' => null,
            'renewals' => $listing->renewals + 1,
        ]);

        if ($up) {
            ListingNotice::send($listing, 'renewed');
        }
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

        foreach (Listing::query()->live()->whereIn('type', ['classified', 'job'])->whereNull('reminded_at')
            ->where(static fn (Builder $q): Builder => $q->whereNotNull('reader_id')->orWhereNotNull('author_email'))
            ->where('expires_at', '<=', $now->addDays(max(1, $this->settings->remind_days)))->get() as $listing) {
            $listing->update(['reminded_at' => $now]);
            ListingNotice::send($listing, 'expiring');
        }

        return $ended;
    }
}
