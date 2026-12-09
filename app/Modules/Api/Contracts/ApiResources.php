<?php

declare(strict_types=1);

namespace App\Modules\Api\Contracts;

/**
 * The API's resources. A module adds its own from its provider's boot();
 * they are built when the API first needs them.
 */
interface ApiResources
{
    /** @param  class-string<ApiResource>  $class */
    public function add(string $class): void;

    /** @return array<string, ApiResource> path => resource, in the reference's order */
    public function all(): array;

    public function find(string $path): ?ApiResource;

    /**
     * Every scope a key can be given: "{key}:read", "{key}:write" for a resource that writes, and each resource's extra scopes.
     *
     * @return list<string>
     */
    public function scopes(): array;
}
