<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * A driver that exists in code (implemented). Whether the shop may use it
 * (available) is the shop's switch in Settings → Integrations, so a provider
 * can be withdrawn without breaking orders that already used it.
 */
final readonly class DriverDefinition
{
    /**
     * @param  class-string  $class  built through the container with a DriverConfig
     * @param  list<CredentialField>  $fields
     */
    public function __construct(
        public DriverFamily $family,
        public string $key,
        /** The provider's own name, e.g. "Netopia"; not translated. */
        public string $name,
        public string $class,
        public array $fields = [],
        /** No real money or parcels: for the demo shop and for trying things out. */
        public bool $demo = false,
        /** The driver has a sandbox (test) mode the shop can switch on. */
        public bool $sandbox = false,
    ) {}
}
