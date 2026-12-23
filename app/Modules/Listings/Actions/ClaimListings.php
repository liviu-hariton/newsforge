<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use Illuminate\Support\Facades\DB;

/**
 * Listings sent without an account, from an address a reader has confirmed as
 * theirs, become the reader's. What the moderators decided about them comes
 * along: a refusal counts against skipping the moderator from then on.
 */
final readonly class ClaimListings
{
    public function handle(ReaderView $reader): void
    {
        if (! $reader->verified) {
            return;
        }

        $ids = Listing::query()->whereNull('reader_id')->where('author_email', mb_strtolower($reader->email))->whereNotNull('confirmed_at')->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        DB::transaction(static function () use ($ids, $reader): void {
            Listing::query()->whereKey($ids)->whereNull('reader_id')->update(['reader_id' => $reader->id]);
            ListingDecision::query()->whereIn('listing_id', $ids)->whereNull('reader_id')->update(['reader_id' => $reader->id]);
        });
    }
}
