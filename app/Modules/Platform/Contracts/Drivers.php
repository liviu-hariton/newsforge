<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;

/**
 * The drivers modules register (implemented) and the shop's switches for
 * them (available, default, sandbox, credentials). Modules build their
 * driver through make(); they never read credentials themselves.
 */
interface Drivers
{
    public function register(DriverDefinition $definition): void;

    /** @return list<DriverDefinition> every implemented driver of the family, by name */
    public function definitions(DriverFamily $family): array;

    public function definition(DriverFamily $family, string $key): ?DriverDefinition;

    /** @return list<DriverDefinition> the ones the shop switched on */
    public function enabled(DriverFamily $family): array;

    public function isEnabled(DriverFamily $family, string $key): bool;

    /** The switched-on driver used when nothing names another: the one marked default, else the only one. */
    public function default(DriverFamily $family): ?DriverDefinition;

    public function config(DriverFamily $family, string $key): DriverConfig;

    /**
     * The driver, built with its config. Works for a switched-off driver too,
     * so orders that used it can still be followed up (tracking, refunds).
     *
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @return T
     */
    public function make(DriverFamily $family, string $key, string $contract): object;
}
