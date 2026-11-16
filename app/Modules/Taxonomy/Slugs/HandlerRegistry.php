<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Slugs;

use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use Illuminate\Contracts\Container\Container;

final class HandlerRegistry implements SlugHandlers
{
    /** @var array<string, class-string<SlugHandler>> */
    private array $handlers = [];

    public function __construct(private readonly Container $container) {}

    public function register(string $type, string $handler): void
    {
        $this->handlers[$type] = $handler;
    }

    public function for(string $type): ?SlugHandler
    {
        $class = $this->handlers[$type] ?? null;

        if ($class === null) {
            return null;
        }

        $handler = $this->container->make($class);

        return $handler instanceof SlugHandler ? $handler : null;
    }
}
