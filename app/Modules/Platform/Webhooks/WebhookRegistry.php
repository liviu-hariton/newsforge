<?php

declare(strict_types=1);

namespace App\Modules\Platform\Webhooks;

use App\Modules\Platform\Contracts\WebhookHandler;
use App\Modules\Platform\Contracts\WebhookHandlers;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Contracts\Container\Container;

final class WebhookRegistry implements WebhookHandlers
{
    /** @var array<string, class-string<WebhookHandler>> */
    private array $handlers = [];

    public function __construct(private readonly Container $container) {}

    public function register(DriverFamily $family, string $handler): void
    {
        $this->handlers[$family->value] = $handler;
    }

    public function for(DriverFamily $family): ?WebhookHandler
    {
        $class = $this->handlers[$family->value] ?? null;
        $handler = $class !== null ? $this->container->make($class) : null;

        return $handler instanceof WebhookHandler ? $handler : null;
    }
}
