<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;

/**
 * What is kept no longer than it is needed: listings whose author never
 * confirmed their address, renewals nobody paid for, and the details of
 * people without an account, who have no page to erase them from, half a year
 * after their listing ended. An ended event stays readable, without them.
 */
final readonly class PruneListings
{
    public const int UNCONFIRMED_HOURS = 48;

    public const int RENEWAL_DAYS = 30;

    public const int GUEST_DAYS = 180;

    public function handle(): int
    {
        ListingOrder::query()->open()->where('renewal', true)->where('created_at', '<', now()->subDays(self::RENEWAL_DAYS))->update(['cancelled_at' => now()]);
        $deleted = 0;

        foreach (Listing::query()->where('status', 'unconfirmed')->where('created_at', '<', now()->subHours(self::UNCONFIRMED_HOURS))->lazyById() as $listing) {
            $listing->delete();
            $deleted++;
        }

        $ended = Listing::query()->whereNull('reader_id')->whereNotNull('author_email')->whereIn('status', ['rejected', 'expired', 'removed', 'withdrawn'])->where('updated_at', '<', now()->subDays(self::GUEST_DAYS));

        foreach ($ended->lazyById() as $listing) {
            if ($listing->type === 'event' && $listing->status === 'expired') {
                $listing->update(['author_email' => null, 'contact_name' => '', 'contact_email' => '', 'contact_phone' => null]);

                continue;
            }

            $listing->delete();
            $deleted++;
        }

        return $deleted;
    }
}
