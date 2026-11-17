<?php

declare(strict_types=1);

namespace App\Modules\Live\Data;

/** How a live post is marked (mockups/PublicLive): Important, Correction, Official. */
enum PostFlag: string
{
    case Important = 'important';
    case Correction = 'correction';
    case Official = 'official';

    public function label(): string
    {
        $label = __('live.flags.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
