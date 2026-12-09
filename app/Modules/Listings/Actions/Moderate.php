<?php

declare(strict_types=1);

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Notifications\ListingNotice;

/**
 * A moderator's decision on a listing, always logged. Approving puts it up,
 * or asks for the payment first when it costs something. Refusing or
 * removing a reader's listing tells them why, with the ground and how to
 * contest it (DSA Art. 17).
 */
final readonly class Moderate
{
    public function __construct(private Publication $publication) {}

    public function approve(Listing $listing, ?int $userId): void
    {
        $this->log($listing, 'approved', $userId);

        if ($listing->fee > 0 && $listing->paid_at === null) {
            $listing->update(['status' => 'awaiting_payment']);
            ListingNotice::send($listing, 'approved_pay');

            return;
        }

        $this->publication->publish($listing);
    }

    /** @param 'terms'|'illegal' $ground */
    public function reject(Listing $listing, string $ground, string $category, ?string $explanation, ?int $userId): ListingDecision
    {
        $listing->update(['status' => 'rejected']);

        return $this->tell($listing, $this->log($listing, 'rejected', $userId, $ground, $category, $explanation));
    }

    /** @param 'terms'|'illegal' $ground */
    public function remove(Listing $listing, string $ground, string $category, ?string $explanation, ?int $userId, string $source = 'own', ?int $reportId = null): ListingDecision
    {
        $listing->update(['status' => 'removed', 'featured_until' => null]);

        return $this->tell($listing, $this->log($listing, 'removed', $userId, $ground, $category, $explanation, $source, $reportId));
    }

    /** Back up after a mistake or a successful complaint: the period still running, or a new one if it ended meanwhile. */
    public function restore(Listing $listing, ?int $userId): void
    {
        $this->log($listing, 'restored', $userId);
        $this->publication->publish($listing);
    }

    private function tell(Listing $listing, ListingDecision $decision): ListingDecision
    {
        if (ListingNotice::send($listing, $decision->action, $decision)) {
            $decision->update(['notified_at' => now()]);
        }

        return $decision;
    }

    private function log(Listing $listing, string $action, ?int $userId, ?string $ground = null, ?string $category = null, ?string $explanation = null, string $source = 'own', ?int $reportId = null): ListingDecision
    {
        return ListingDecision::query()->create([
            'listing_id' => $listing->id,
            'reader_id' => $listing->reader_id,
            'action' => $action,
            'ground' => $ground,
            'category' => $category,
            'explanation' => $explanation,
            'automated' => false,
            'source' => $source,
            'report_id' => $reportId,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }
}
