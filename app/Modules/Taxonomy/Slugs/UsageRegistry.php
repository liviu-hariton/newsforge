<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Slugs;

use App\Modules\Taxonomy\Contracts\TermUsage;
use App\Modules\Taxonomy\Contracts\TermUsages;
use Illuminate\Contracts\Container\Container;

final class UsageRegistry implements TermUsages
{
    /** @var list<class-string<TermUsage>> */
    private array $usages = [];

    public function __construct(private readonly Container $container) {}

    public function register(string $usage): void
    {
        $this->usages[] = $usage;
    }

    public function counts(string $type, array $ids): array
    {
        $totals = array_fill_keys($ids, 0);

        foreach ($this->usages as $class) {
            $usage = $this->container->make($class);

            if (! $usage instanceof TermUsage) {
                continue;
            }

            foreach ($usage->counts($type, $ids) as $id => $count) {
                $totals[$id] = ($totals[$id] ?? 0) + $count;
            }
        }

        return $totals;
    }
}
