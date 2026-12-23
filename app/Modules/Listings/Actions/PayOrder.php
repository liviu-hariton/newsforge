<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Data\Author;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Platform\Contracts\Newsroom;
use RuntimeException;

/** Starts the card payment for an order. */
final readonly class PayOrder
{
    public function __construct(private Payments $payments, private Newsroom $newsroom) {}

    /** @throws RuntimeException when no processor is on or it refused to start */
    public function handle(ListingOrder $order, Author $author, string $locale, string $returnTo): PaymentStart
    {
        return $this->payments->start(new PaymentOrder(
            payableType: ListingOrder::PAYABLE,
            payableId: $order->id,
            amount: $order->money(),
            description: (string) __('listings.payment.description', ['number' => $order->number(), 'site' => $this->newsroom->identity()->name], $locale),
            email: $author->email,
            name: $author->name,
            locale: $locale,
            returnTo: $returnTo,
            readerId: $author->readerId,
        ));
    }
}
