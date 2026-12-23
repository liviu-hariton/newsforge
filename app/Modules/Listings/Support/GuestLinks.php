<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingNotice;
use Illuminate\Database\Eloquent\Builder;

/**
 * The private page of a listing sent without an account, like a monthly
 * donor's: the link in its e-mails proves the author, nothing else is asked.
 * Opening it does nothing by itself, because mail scanners open links too.
 */
final readonly class GuestLinks
{
    /** How many links one request sends at most. */
    private const int MOST = 10;

    public function url(Listing $listing, string $tail = ''): string
    {
        return route('listings.manage', ['listing' => $listing->id, 'hash' => $this->hash($listing)]).($tail === '' ? '' : '/'.$tail);
    }

    public function valid(Listing $listing, string $hash): bool
    {
        return $listing->author_email !== null && hash_equals($this->hash($listing), $hash);
    }

    /** New links to the listings still running from this address (a lost e-mail); nothing tells whether there are any. */
    public function send(string $email): void
    {
        $listings = Listing::query()->whereNull('reader_id')->where('author_email', mb_strtolower(trim($email)))->whereNotNull('confirmed_at')
            ->where(static fn (Builder $q): Builder => $q->whereIn('status', ['pending', 'awaiting_payment', 'published', 'rejected'])->orWhere(static fn (Builder $q): Builder => $q->where('status', 'expired')->where('type', '!=', 'event')))
            ->latest('id')->limit(self::MOST)->get();

        foreach ($listings as $listing) {
            ListingNotice::send($listing, 'link');
        }
    }

    private function hash(Listing $listing): string
    {
        return hash_hmac('sha256', 'listing|'.$listing->id.'|'.$listing->author_email, config()->string('app.key'));
    }
}
