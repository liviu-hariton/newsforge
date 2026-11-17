<?php

declare(strict_types=1);

namespace App\Modules\Membership;

use App\Modules\Membership\Access\DefaultAccessPolicy;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\ModuleServiceProvider;
use Override;

/**
 * Plans, paywall rules, the access policy, subscriptions, donations, prompts and invoices.
 */
final class MembershipServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(AccessPolicy::class, DefaultAccessPolicy::class);
    }
}
