<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Data\ListingOffer;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;
use Illuminate\Support\Facades\DB;

/**
 * Another period on the plan the author chooses: at once when it is free;
 * when it is not, the listing stays as it is (up, while it has days left)
 * until the order is paid. The content has not changed, so it does not wait
 * for a moderator again.
 */
final readonly class RenewListing
{
    public function __construct(private Publication $publication, private PlaceOrder $orders) {}

    /**
     * @param  array<string, string>|null  $billing
     * @return ListingOrder|null what is to be paid; null when it was renewed at once
     */
    public function handle(Listing $listing, ListingOffer $offer, ?array $billing): ?ListingOrder
    {
        return DB::transaction(function () use ($listing, $offer, $billing): ?ListingOrder {
            $listing->orders()->open()->where('renewal', true)->update(['cancelled_at' => now()]);
            $listing->unsetRelation('orders');

            if ($offer->isPaid()) {
                return $this->orders->handle($listing, $offer, $billing, renewal: true);
            }

            $this->publication->extend($listing, $offer->terms);

            return null;
        });
    }
}
