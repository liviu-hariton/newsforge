<?php

declare(strict_types=1);

namespace App\Modules\Push\Support;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Push\Contracts\BrowserAlerts;
use App\Modules\Push\Contracts\PushPage;
use App\Modules\Push\Jobs\SendBreakingAlert;
use App\Modules\Push\Models\PushSubscription;

final readonly class DatabaseBrowserAlerts implements BrowserAlerts, PushPage
{
    public function __construct(private Drivers $drivers, private Vapid $vapid) {}

    public function available(): bool
    {
        return $this->drivers->default(DriverFamily::Push) instanceof DriverDefinition;
    }

    public function breakingAudience(string $locale): int
    {
        return PushSubscription::query()->where('locale', $locale)->where('breaking', true)->count();
    }

    public function breaking(string $locale, string $title, ?string $url): void
    {
        if ($this->available()) {
            dispatch(new SendBreakingAlert($locale, (string) __('push.breaking', [], $locale), $title, $url !== null && $url !== '' ? url($url) : url('/')));
        }
    }

    public function forPage(): ?array
    {
        if (! $this->available()) {
            return null;
        }

        return [
            'key' => $this->vapid->publicKey(),
            'subscribe' => route('push.subscribe'),
            'unsubscribe' => route('push.unsubscribe'),
            'worker' => route('push.worker'),
        ];
    }
}
