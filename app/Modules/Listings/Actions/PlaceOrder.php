<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Data\ListingOffer;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;

/** Writes down what the author chose to pay for, at today's price and terms. The form has asked for their consent to start at once. */
final readonly class PlaceOrder
{
    /** @param array<string, string>|null $billing */
    public function handle(Listing $listing, ListingOffer $offer, ?array $billing, bool $renewal = false): ListingOrder
    {
        $order = $listing->orders()->create([
            'plan_id' => $offer->terms->planId,
            'plan_name' => $offer->name,
            'renewal' => $renewal,
            'amount' => $offer->price->getMinorAmount()->toInt(),
            'currency' => $offer->price->getCurrency()->getCurrencyCode(),
            'days' => $offer->terms->days,
            'photos' => $offer->terms->photos,
            'featured_days' => $offer->terms->featuredDays,
            'billing' => $billing,
            'start_consent_at' => now(),
        ]);
        $listing->unsetRelation('orders');

        return $order;
    }
}
