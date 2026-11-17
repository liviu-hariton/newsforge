<?php

declare(strict_types=1);

namespace App\Modules\Ads\Data;

use App\Modules\Ads\Models\AdCampaign;

/** What fills a slot on this page: one of the newsroom's campaigns, or an ad server's tag. */
final readonly class Placement
{
    public function __construct(
        public AdSlot $slot,
        public ?AdCampaign $campaign = null,
        /** The ad server's markup (its tag), when it fills the slot. */
        public ?string $serverHtml = null,
        public ?string $serverName = null,
    ) {}
}
