<?php

declare(strict_types=1);

namespace App\Modules\Api\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Platform\Data\DashboardAlert;
use App\Support\Text;

/** Webhooks switched off after too many failed deliveries: whatever listens there no longer hears from the newsroom. */
final readonly class ApiDashboard
{
    /** @return list<DashboardAlert> */
    public function alerts(User $user): array
    {
        if (! $user->can(Permission::ApiManage->value)) {
            return [];
        }

        return array_values(WebhookEndpoint::query()->where('is_active', false)->whereNotNull('disabled_at')
            ->latest('disabled_at')->limit(3)->get()
            ->map(static fn (WebhookEndpoint $endpoint): DashboardAlert => new DashboardAlert(
                DashboardAlert::WARNING,
                Text::t('api.dashboard.switched_off', ['host' => parse_url($endpoint->url, PHP_URL_HOST) ?: $endpoint->url]),
                Text::t('api.dashboard.switched_off_text', ['failures' => WebhookEndpoint::MAX_FAILURES, 'ago' => $endpoint->disabled_at?->diffForHumans() ?? '']),
                route('admin.api.webhooks.show', $endpoint),
                Text::t('platform.dashboard.open'),
            ))->values()->all());
    }
}
