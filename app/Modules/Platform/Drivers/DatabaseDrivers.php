<?php

declare(strict_types=1);

namespace App\Modules\Platform\Drivers;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Registered drivers (a singleton filled by module providers) and the shop's
 * switches for them, read from `integrations`.
 */
final class DatabaseDrivers implements Drivers
{
    /** @var array<string, array<string, DriverDefinition>> */
    private array $definitions = [];

    public function __construct(private readonly Container $container) {}

    public function register(DriverDefinition $definition): void
    {
        $this->definitions[$definition->family->value][$definition->key] = $definition;
    }

    public function definitions(DriverFamily $family): array
    {
        $definitions = array_values($this->definitions[$family->value] ?? []);
        usort($definitions, static fn (DriverDefinition $a, DriverDefinition $b): int => [$a->demo, $a->name] <=> [$b->demo, $b->name]);

        return $definitions;
    }

    public function definition(DriverFamily $family, string $key): ?DriverDefinition
    {
        return $this->definitions[$family->value][$key] ?? null;
    }

    public function enabled(DriverFamily $family): array
    {
        $on = Integration::query()->where('family', $family)->where('is_enabled', true)->pluck('driver')->all();

        return array_values(array_filter($this->definitions($family), static fn (DriverDefinition $definition): bool => in_array($definition->key, $on, true)));
    }

    public function isEnabled(DriverFamily $family, string $key): bool
    {
        return $this->definition($family, $key) instanceof DriverDefinition
            && Integration::query()->where('family', $family)->where('driver', $key)->where('is_enabled', true)->exists();
    }

    public function default(DriverFamily $family): ?DriverDefinition
    {
        $enabled = $this->enabled($family);
        $default = Integration::query()->where('family', $family)->where('is_enabled', true)->where('is_default', true)->value('driver');

        return array_find($enabled, static fn (DriverDefinition $definition): bool => $definition->key === $default) ?? ($enabled[0] ?? null);
    }

    public function config(DriverFamily $family, string $key): DriverConfig
    {
        $integration = Integration::query()->where('family', $family)->where('driver', $key)->first();

        return new DriverConfig($key, $integration->credentials ?? [], $integration->sandbox ?? false);
    }

    public function make(DriverFamily $family, string $key, string $contract): object
    {
        $definition = $this->definition($family, $key) ?? throw new InvalidArgumentException(sprintf('No %s driver "%s".', $family->value, $key));
        $driver = $this->container->make($definition->class, ['config' => $this->config($family, $key)]);

        if (! $driver instanceof $contract) {
            throw new InvalidArgumentException(sprintf('The %s driver "%s" does not implement %s.', $family->value, $key, $contract));
        }

        return $driver;
    }
}
