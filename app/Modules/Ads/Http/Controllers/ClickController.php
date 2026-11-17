<?php

declare(strict_types=1);

namespace App\Modules\Ads\Http\Controllers;

use App\Modules\Ads\Models\AdCampaign;
use Illuminate\Http\RedirectResponse;

/** A click on a campaign: counted, then on to the advertiser's address, as stored. */
final readonly class ClickController
{
    public function __invoke(AdCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->isRunning(), 404);
        AdCampaign::query()->whereKey($campaign->id)->increment('clicks');

        return redirect()->away($campaign->link_url);
    }
}
