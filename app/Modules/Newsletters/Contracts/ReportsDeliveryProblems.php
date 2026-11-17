<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Contracts;

use App\Modules\Newsletters\Data\DeliveryProblem;
use App\Modules\Platform\Data\IncomingWebhook;

/** An e-mail provider whose webhooks report hard bounces and complaints. */
interface ReportsDeliveryProblems
{
    /** Whether the call really comes from the provider (its signature, or the secret in the address). */
    public function verify(IncomingWebhook $webhook): bool;

    /** @return list<DeliveryProblem> only permanent failures and complaints; a soft bounce is not one */
    public function problems(IncomingWebhook $webhook): array;
}
