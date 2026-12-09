<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Data\AiFeatureDefinition;

/**
 * The AI features modules offer. Each is switched on, routed and budgeted on its own in Settings → AI; a module adds
 * its features in its provider's boot().
 */
interface AiFeatures
{
    public function add(AiFeatureDefinition $feature): void;

    /** @return array<string, AiFeatureDefinition> by key, in their order */
    public function all(): array;

    public function find(string $key): ?AiFeatureDefinition;
}
