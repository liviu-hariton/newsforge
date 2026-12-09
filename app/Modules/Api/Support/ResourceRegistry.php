<?php

declare(strict_types=1);

namespace App\Modules\Api\Support;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Contracts\ApiResources;
use Illuminate\Contracts\Container\Container;

/** The resources modules added, built once, in the reference's order (order, then key). */
final class ResourceRegistry implements ApiResources
{
    /** @var list<class-string<ApiResource>> */
    private array $classes = [];

    /** @var array<string, ApiResource>|null */
    private ?array $built = null;

    public function __construct(private readonly Container $container) {}

    public function add(string $class): void
    {
        $this->classes[] = $class;
        $this->built = null;
    }

    public function all(): array
    {
        if ($this->built !== null) {
            return $this->built;
        }

        $resources = [];

        foreach (array_unique($this->classes) as $class) {
            $resource = $this->container->make($class);

            if ($resource instanceof ApiResource) {
                $resources[$resource->spec()->path()] = $resource;
            }
        }

        uasort($resources, static fn (ApiResource $a, ApiResource $b): int => [$a->spec()->order, $a->spec()->key] <=> [$b->spec()->order, $b->spec()->key]);

        return $this->built = $resources;
    }

    public function find(string $path): ?ApiResource
    {
        return $this->all()[$path] ?? null;
    }

    public function scopes(): array
    {
        $scopes = [];

        foreach ($this->all() as $resource) {
            $spec = $resource->spec();
            $scopes[] = $spec->key.':read';

            if ($spec->writes()) {
                $scopes[] = $spec->key.':write';
            }

            foreach ($spec->scopes as $extra) {
                $scopes[] = $spec->key.':'.$extra;
            }
        }

        return $scopes;
    }
}
