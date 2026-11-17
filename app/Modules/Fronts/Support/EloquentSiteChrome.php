<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Support;

use App\Modules\Fronts\Contracts\SiteChrome;
use App\Modules\Fronts\Data\BannerData;
use App\Modules\Fronts\Data\MenuLink;
use App\Modules\Fronts\Models\BreakingBanner;
use App\Modules\Fronts\Models\Menu;
use App\Modules\Fronts\Models\MenuItem;
use App\Modules\Taxonomy\Contracts\SlugRegistry;

final readonly class EloquentSiteChrome implements SiteChrome
{
    public function __construct(private SlugRegistry $slugs) {}

    public function menu(string $location, string $locale): ?array
    {
        $menu = Menu::query()->with('items')->where('location', $location)->where('locale', $locale)->first();

        if (! $menu instanceof Menu || $menu->items->isEmpty()) {
            return null;
        }

        $links = [];

        foreach ($menu->items as $item) {
            $url = $this->url($item, $locale);

            if ($url !== null) {
                $links[] = new MenuLink($item->label, $url);
            }
        }

        return $links;
    }

    public function banner(string $locale): ?BannerData
    {
        $banner = BreakingBanner::query()->where('locale', $locale)->where('starts_at', '<=', now())->where('ends_at', '>', now())->latest('starts_at')->first();

        return $banner instanceof BreakingBanner ? new BannerData($banner->id, $banner->kind, $banner->text, $banner->url, $banner->starts_at) : null;
    }

    private function url(MenuItem $item, string $locale): ?string
    {
        if ($item->target_type !== null && $item->target_id !== null) {
            return $this->slugs->url($item->target_type, $item->target_id, $locale);
        }

        return $item->url;
    }
}
