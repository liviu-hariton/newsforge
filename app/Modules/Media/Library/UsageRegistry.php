<?php

declare(strict_types=1);

namespace App\Modules\Media\Library;

use App\Modules\Media\Contracts\MediaUsage;
use App\Modules\Media\Contracts\MediaUsages;
use Illuminate\Contracts\Container\Container;

final class UsageRegistry implements MediaUsages
{
    /** @var list<class-string<MediaUsage>> */
    private array $usages = [];

    public function __construct(private readonly Container $container) {}

    public function register(string $usage): void
    {
        $this->usages[] = $usage;
    }

    public function usedBy(int $mediaId): array
    {
        $uses = [];

        foreach ($this->usages as $class) {
            $usage = $this->container->make($class);

            if ($usage instanceof MediaUsage) {
                array_push($uses, ...$usage->usedBy($mediaId));
            }
        }

        return $uses;
    }
}
