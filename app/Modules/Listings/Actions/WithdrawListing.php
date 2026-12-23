<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use Illuminate\Support\Facades\DB;

/** The author takes it down for good; what was not paid is no longer asked. One never confirmed is deleted. */
final readonly class WithdrawListing
{
    public const array WITHDRAWABLE = ['unconfirmed', 'pending', 'awaiting_payment', 'published'];

    public function handle(Listing $listing): void
    {
        if ($listing->status === 'unconfirmed') {
            $listing->delete();

            return;
        }

        DB::transaction(static function () use ($listing): void {
            $listing->update(['status' => 'withdrawn', 'featured_until' => null]);
            $listing->orders()->open()->update(['cancelled_at' => now()]);
        });
    }
}
