<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Data\Author;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPlan;
use App\Modules\Listings\Support\Plans;
use Illuminate\Support\Facades\DB;

/** The author, reached at their address, sends their listing on to the moderator. */
final readonly class ConfirmListing
{
    public function __construct(private Plans $plans) {}

    /** False when their other listings already fill the plan: the limit is counted on confirmed addresses only. */
    public function handle(Listing $listing): bool
    {
        return DB::transaction(function () use ($listing): bool {
            // One at a time per plan, so two links opened together cannot both take the last place.
            $plan = $listing->plan_id === null ? null : ListingPlan::query()->whereKey($listing->plan_id)->lockForUpdate()->first();
            $listing->refresh();

            if ($listing->status !== 'unconfirmed') {
                return true;
            }

            if ($plan instanceof ListingPlan && $this->plans->full($plan, new Author(null, (string) $listing->author_email, $listing->contact_name), $listing)) {
                return false;
            }

            $listing->update(['status' => 'pending', 'confirmed_at' => now(), 'submitted_at' => now()]);

            return true;
        });
    }
}
