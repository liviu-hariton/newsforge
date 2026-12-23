<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Settings\ListingSettings;

/**
 * Accounts whose listings skip the moderator, when the newsroom allows it:
 * enough different listings approved by a person, and none refused or removed
 * in the last year. Never people without an account.
 */
final readonly class Trust
{
    public function __construct(private ListingSettings $settings) {}

    public function covers(?int $readerId): bool
    {
        if ($readerId === null || $this->settings->trusted_after < 1) {
            return false;
        }

        if (ListingDecision::query()->where('reader_id', $readerId)->whereIn('action', ['rejected', 'removed'])->where('created_at', '>', now()->subYear())->exists()) {
            return false;
        }

        return ListingDecision::query()->where('reader_id', $readerId)->where('action', 'approved')->where('automated', false)->distinct()->count('listing_id') >= $this->settings->trusted_after;
    }
}
