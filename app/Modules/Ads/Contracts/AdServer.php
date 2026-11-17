<?php

declare(strict_types=1);

namespace App\Modules\Ads\Contracts;

use App\Modules\Ads\Data\AdSlot;

/**
 * An ad server (Google Ad Manager, a demo one): its tag for a slot. Called
 * only when the reader agreed to advertising and no direct campaign fills it.
 */
interface AdServer
{
    /** @param array<string, string> $targeting e.g. the section */
    public function tag(AdSlot $slot, array $targeting): ?string;
}
