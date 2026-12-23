<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Data\Author;
use App\Modules\Listings\Data\ListingOffer;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingNotice;
use App\Modules\Listings\Support\Photos;
use App\Modules\Listings\Support\Trust;
use Illuminate\Support\Facades\DB;

/**
 * A new listing from the public, on the plan its author chose. From an
 * account it goes to the moderator (or straight on, for a trusted one);
 * without an account it first waits for the author to confirm their address.
 */
final readonly class SubmitListing
{
    public function __construct(private Photos $photos, private PlaceOrder $orders, private Trust $trust, private Moderate $moderate) {}

    /**
     * @param  array<model-property<Listing>, mixed>  $values
     * @param  array<array-key, mixed>  $files
     * @param  array<string, string>|null  $billing
     */
    public function handle(string $type, string $locale, Author $author, ListingOffer $offer, array $values, array $files, ?array $billing): Listing
    {
        $guest = $author->readerId === null;
        $listing = DB::transaction(function () use ($type, $locale, $author, $offer, $values, $files, $billing, $guest): Listing {
            $listing = Listing::query()->create([
                ...$values,
                ...($guest ? ['author_email' => $author->email, 'contact_email' => $author->email] : ['reader_id' => $author->readerId]),
                'type' => $type,
                'status' => $guest ? 'unconfirmed' : 'pending',
                'locale' => $locale,
                'plan_id' => $offer->terms->planId,
                'days' => $offer->terms->days,
                'photo_limit' => $offer->terms->photos,
                'featured_days' => $offer->terms->featuredDays,
                'submitted_at' => now(),
            ]);
            $this->photos->add($listing, $files);

            if ($offer->isPaid()) {
                $this->orders->handle($listing, $offer, $billing);
            }

            return $listing;
        });

        if ($guest) {
            ListingNotice::send($listing, 'confirm');
        } elseif ($this->trust->covers($listing->reader_id)) {
            $this->moderate->approve($listing, null, automated: true);
        }

        return $listing;
    }
}
