<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Ads\Contracts\Ads;
use App\Modules\Ads\Data\AdSlot;
use App\Modules\Ads\Data\Placement;
use App\Modules\Ads\Models\AdCampaign;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/** An ad slot in the theme: labelled with who the ad is from and why it shows (DSA Art. 26). */
final class Ad extends Component
{
    private ?Placement $placement = null;

    public function __construct(
        public string $slot,
        public ?int $categoryId,
        private readonly Ads $ads,
        private readonly ReaderAccounts $readers,
        private readonly MediaLibrary $media,
        private readonly Editions $editions,
    ) {}

    #[Override]
    public function shouldRender(): bool
    {
        $slot = AdSlot::tryFrom($this->slot);

        if (! $slot instanceof AdSlot) {
            return false;
        }

        $reader = request()->hasSession() ? $this->readers->current() : null;
        $this->placement = $this->ads->placement($slot, $this->categoryId, $reader?->id);

        return $this->placement instanceof Placement;
    }

    #[Override]
    public function render(): View
    {
        $campaign = $this->placement?->campaign;

        return view('ads.slot', [
            'placement' => $this->placement,
            'image' => $campaign?->media_id !== null ? $this->media->find($campaign->media_id, $this->editions->current()) : null,
            'aimed' => $campaign instanceof AdCampaign && $campaign->category_ids !== null && $campaign->category_ids !== [],
            'cookies' => ConsentBanner::settingsUrl($this->editions->current()),
        ]);
    }
}
