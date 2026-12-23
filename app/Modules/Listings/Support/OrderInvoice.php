<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Membership\Data\InvoiceParty;
use App\Modules\Membership\Data\InvoiceSubject;

/** What the invoice for an order says, and who it is made out to: the company given with it, else the author by name. */
final class OrderInvoice
{
    public static function subject(ListingOrder $order): InvoiceSubject
    {
        $listing = $order->listing;
        $billing = is_array($order->billing) ? $order->billing : [];
        $text = static fn (string $key): ?string => isset($billing[$key]) && trim($billing[$key]) !== '' ? trim($billing[$key]) : null;
        $company = $text('company');
        $buyer = null;

        // A reader without a company is named from their account; without an account, from the listing.
        if ($company !== null || $listing->isGuest()) {
            $buyer = new InvoiceParty(
                name: $company ?? $listing->contact_name,
                company: $company,
                taxId: $text('tax_id'),
                registration: $text('registration'),
                street: $text('street') ?? '-',
                locality: $text('locality') ?? '-',
                county: $text('county') ?? '-',
                postalCode: null,
                email: $listing->contact_email,
            );
        }

        return new InvoiceSubject($order->number(), 'Anunț '.$order->number(), (string) __('listings.invoice_line.'.$listing->type, ['title' => mb_strimwidth($listing->title, 0, 120, '…')], 'ro'), $buyer);
    }
}
