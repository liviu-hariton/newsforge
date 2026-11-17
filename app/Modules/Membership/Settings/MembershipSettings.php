<?php

declare(strict_types=1);

namespace App\Modules\Membership\Settings;

use Spatie\LaravelSettings\Settings;

/** How unpaid renewals are retried (PLAN › Reader revenue: dunning +1/+3/+7 days by default). */
final class MembershipSettings extends Settings
{
    /** Days after the failed renewal for each retry, comma separated: "1,3,7". */
    public string $retry_days = '1,3,7';

    /** After the last retry: cancel | pause. */
    public string $after_failures = 'cancel';

    public static function group(): string
    {
        return 'membership';
    }

    /** @return list<int> */
    public function retries(): array
    {
        return array_values(array_filter(array_map(intval(...), explode(',', $this->retry_days)), static fn (int $days): bool => $days > 0 && $days <= 60));
    }
}
