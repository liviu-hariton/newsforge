<?php

declare(strict_types=1);

namespace App\Modules\Ai\Support;

use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Data\AiFeatureDefinition;

final class FeatureRegistry implements AiFeatures
{
    /** @var array<string, AiFeatureDefinition> */
    private array $features = [];

    public function add(AiFeatureDefinition $feature): void
    {
        $this->features[$feature->key] = $feature;
    }

    public function all(): array
    {
        $features = $this->features;
        uasort($features, static fn (AiFeatureDefinition $a, AiFeatureDefinition $b): int => [$a->order, $a->key] <=> [$b->order, $b->key]);

        return $features;
    }

    public function find(string $key): ?AiFeatureDefinition
    {
        return $this->features[$key] ?? null;
    }
}
