<?php

declare(strict_types=1);

namespace App\Modules\Ads\Contracts;

use App\Modules\Ads\Data\AdSlot;
use App\Modules\Ads\Data\Placement;

interface Ads
{
    /**
     * What fills a slot for this reader on this page, if anything: nothing
     * without consent to advertising, nothing for ad-free members.
     */
    public function placement(AdSlot $slot, ?int $categoryId, ?int $readerId): ?Placement;

    /** Whether the newsroom runs any ads now (a campaign or an ad server). */
    public function running(): bool;
}
