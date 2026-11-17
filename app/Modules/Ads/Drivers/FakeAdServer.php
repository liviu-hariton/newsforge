<?php

declare(strict_types=1);

namespace App\Modules\Ads\Drivers;

use App\Modules\Ads\Contracts\AdServer;
use App\Modules\Ads\Data\AdSlot;

/** For tests: a recognisable tag. */
final readonly class FakeAdServer implements AdServer
{
    public const string KEY = 'fake';

    public function tag(AdSlot $slot, array $targeting): string
    {
        return '<div data-fake-ad="'.e($slot->value).'"></div>';
    }
}
