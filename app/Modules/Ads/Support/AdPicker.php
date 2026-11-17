<?php

declare(strict_types=1);

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Contracts\Ads;
use App\Modules\Ads\Contracts\AdServer;
use App\Modules\Ads\Data\AdSlot;
use App\Modules\Ads\Data\Placement;
use App\Modules\Ads\Models\AdCampaign;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who fills a slot: a direct campaign for the slot and section first, then
 * the ad server, then a house campaign; weighted at random among equals.
 * Nothing at all without consent, nothing for ad-free members.
 */
final readonly class AdPicker implements Ads
{
    public function __construct(private Consent $consent, private Memberships $memberships, private Drivers $drivers) {}

    public function placement(AdSlot $slot, ?int $categoryId, ?int $readerId): ?Placement
    {
        if (! $this->consent->granted('ads')) {
            return null;
        }

        if ($readerId !== null && $this->memberships->activeFor($readerId) instanceof MembershipView && $this->memberships->activeFor($readerId)->adFree) {
            return null;
        }

        $direct = $this->pick('direct', $slot, $categoryId);

        if ($direct instanceof AdCampaign) {
            return $this->shown($slot, $direct);
        }

        $server = $this->drivers->default(DriverFamily::Ads);

        if ($server instanceof DriverDefinition) {
            $html = $this->drivers->make(DriverFamily::Ads, $server->key, AdServer::class)->tag($slot, array_filter(['section' => $categoryId !== null ? (string) $categoryId : null]));

            if ($html !== null && $html !== '') {
                return new Placement($slot, serverHtml: $html, serverName: $server->name);
            }
        }

        $house = $this->pick('house', $slot, $categoryId);

        return $house instanceof AdCampaign ? $this->shown($slot, $house) : null;
    }

    public function running(): bool
    {
        return $this->drivers->default(DriverFamily::Ads) instanceof DriverDefinition || AdCampaign::query()->running()->exists();
    }

    private function pick(string $kind, AdSlot $slot, ?int $categoryId): ?AdCampaign
    {
        $candidates = AdCampaign::query()->running()->where('kind', $kind)->whereJsonContains('slots', $slot->value)
            ->where(static fn (Builder $q): Builder => $q->whereNull('category_ids')->orWhereJsonLength('category_ids', 0)->when($categoryId !== null, static fn (Builder $q): Builder => $q->orWhereJsonContains('category_ids', $categoryId)))
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        // Campaigns aimed at this section come before those shown everywhere.
        $aimed = $candidates->filter(static fn (AdCampaign $c): bool => $c->category_ids !== null && $c->category_ids !== []);
        $pool = $aimed->isNotEmpty() ? $aimed->values() : $candidates->values();
        $roll = random_int(1, max(1, (int) $pool->sum(static fn (AdCampaign $c): int => max(1, $c->weight))));

        foreach ($pool as $campaign) {
            $roll -= max(1, $campaign->weight);

            if ($roll <= 0) {
                return $campaign;
            }
        }

        return $pool->first();
    }

    private function shown(AdSlot $slot, AdCampaign $campaign): Placement
    {
        AdCampaign::query()->whereKey($campaign->id)->increment('impressions');

        return new Placement($slot, $campaign);
    }
}
