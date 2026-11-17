<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Contracts;

use App\Modules\Fronts\Data\BannerData;
use App\Modules\Fronts\Data\MenuLink;

/** The editable parts of the site chrome: menus and the banner. */
interface SiteChrome
{
    /**
     * The menu at a location ("main", "footer", "utility") in an edition;
     * null when the newsroom has not built one (the theme falls back).
     *
     * @return list<MenuLink>|null
     */
    public function menu(string $location, string $locale): ?array;

    public function banner(string $locale): ?BannerData;
}
