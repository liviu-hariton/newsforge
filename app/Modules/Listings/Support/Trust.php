<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Settings\ListingSettings;
use Illuminate\Database\Eloquent\Builder;

/**
 * Accounts whose listings skip the moderator, when the newsroom allows it:
 * enough different listings approved by a person, and none refused or removed
 * in the last year. Never people without an account.
 */
final readonly class Trust
{
    public function __construct(private ListingSettings $settings) {}

    public function covers(Listing $listing): bool
    {
        $readerId = $listing->reader_id;

        if ($readerId === null || $this->settings->trusted_after < 1) {
            return false;
        }

        // One that was itself refused or removed always goes back to a person, however long ago.
        $against = ListingDecision::query()->whereIn('action', ['rejected', 'removed'])
            ->where(static fn (Builder $q): Builder => $q->where('listing_id', $listing->id)
                ->orWhere(static fn (Builder $q): Builder => $q->where('reader_id', $readerId)->where('created_at', '>', now()->subYear())));

        if ($against->exists()) {
            return false;
        }

        return ListingDecision::query()->where('reader_id', $readerId)->where('action', 'approved')->where('automated', false)->distinct()->count('listing_id') >= $this->settings->trusted_after;
    }
}
