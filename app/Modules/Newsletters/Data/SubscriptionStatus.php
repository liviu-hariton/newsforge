<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Data;

enum SubscriptionStatus: string
{
    /** Asked, not yet confirmed from the e-mail (double opt-in). */
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Unsubscribed = 'unsubscribed';
    /** The address does not take mail (hard bounce or complaint): never sent to again. */
    case Bounced = 'bounced';
}
