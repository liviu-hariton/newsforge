<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Data\AiRequest;

/** How a feature's test bench turns a sample text into the request the feature itself would send. */
interface FeatureBench
{
    public function request(string $sample, string $locale): AiRequest;
}
