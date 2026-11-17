<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Data;

/**
 * The site-wide banner (mockups/PublicChrome): one at a time, below the menu,
 * never sticky over content. Breaking is solid red, live is outlined, an
 * ongoing story is ink.
 */
enum BannerKind: string
{
    case Breaking = 'breaking';
    case Live = 'live';
    case Developing = 'developing';

    public function label(): string
    {
        $label = __('fronts.banners.kinds.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
