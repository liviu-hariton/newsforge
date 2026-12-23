<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\Photos;
use App\Modules\Listings\Support\Trust;
use Illuminate\Support\Facades\DB;

/** The author changes their listing: it goes back to the moderator, and keeps its plan, its order and the time it has left. */
final readonly class ReviseListing
{
    /** States the author may still edit. */
    public const array EDITABLE = ['pending', 'awaiting_payment', 'published', 'rejected'];

    public function __construct(private Photos $photos, private Trust $trust, private Moderate $moderate) {}

    /**
     * @param  array<model-property<Listing>, mixed>  $values
     * @param  array<array-key, mixed>  $files
     * @param  array<array-key, mixed>  $removed  media ids
     */
    public function handle(Listing $listing, array $values, array $files, array $removed): void
    {
        DB::transaction(function () use ($listing, $values, $files, $removed): void {
            // Without an account, messages go to the confirmed address only: another one is nobody's word.
            $listing->update([...$values, ...($listing->isGuest() ? ['contact_email' => $listing->author_email] : []), 'status' => 'pending', 'submitted_at' => now()]);
            $this->photos->remove($listing, $removed);
            $this->photos->add($listing, $files);
        });

        if ($this->trust->covers($listing->reader_id)) {
            $this->moderate->approve($listing, null, automated: true);
        }
    }
}
