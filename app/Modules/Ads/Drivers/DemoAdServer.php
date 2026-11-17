<?php

declare(strict_types=1);

namespace App\Modules\Ads\Drivers;

use App\Modules\Ads\Contracts\AdServer;
use App\Modules\Ads\Data\AdSlot;

/** An ad server that serves a marked placeholder, for the demo site and the theme. */
final readonly class DemoAdServer implements AdServer
{
    public const string KEY = 'demo';

    public function tag(AdSlot $slot, array $targeting): string
    {
        [$width, $height] = $slot->sizes()[0];

        return '<div class="nf-ad__demo" style="aspect-ratio: '.$width.' / '.$height.'; max-width: '.$width.'px">'.e(__('ads.demo', ['size' => $width.'×'.$height])).'</div>';
    }
}
