<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Membership\Data\PaymentSettled;
use Illuminate\Support\Facades\DB;

/**
 * A payment came in: the approved listing goes up, or the renewal runs on.
 * Once per order. Money for a listing refused, removed or withdrawn meanwhile
 * is written on the order and puts nothing back up; the admin sees it there.
 */
final readonly class SettleOrder
{
    public function __construct(private Publication $publication) {}

    public function handle(PaymentSettled $payment): void
    {
        $order = ListingOrder::behind($payment->payableType, $payment->payableId);

        if (! $order instanceof ListingOrder) {
            return;
        }

        // Marked paid and put up together, or neither: a payment must not be written off with its listing still waiting.
        DB::transaction(function () use ($order, $payment): void {
            $locked = ListingOrder::query()->whereKey($order->id)->lockForUpdate()->first();
            $listing = Listing::query()->find($order->listing_id);

            if (! $locked instanceof ListingOrder || $locked->paid_at !== null || ! $listing instanceof Listing) {
                return;
            }

            // Paid after all, even if another choice had replaced it: what was paid for is given.
            $locked->update(['paid_at' => now(), 'cancelled_at' => null, 'payment_reference' => (string) $payment->paymentId]);

            if ($locked->renewal && ! in_array($listing->status, ['rejected', 'removed', 'withdrawn'], true)) {
                $this->publication->extend($listing, $locked->terms());
            } elseif (! $locked->renewal && $listing->status === 'awaiting_payment') {
                $this->publication->publish($listing);
            }
        });
    }
}
