<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Data\AiPrompt;
use App\Modules\Ai\Data\ProviderAnswer;
use Throwable;

/**
 * An AI provider as a driver (DriverFamily::Ai): the newsroom switches it on and stores its key in Settings →
 * Integrations. Only the gate (Assistant) calls it.
 */
interface AiProvider
{
    /** @throws Throwable when the provider fails; the gate tries the fallback, then gives up */
    public function answer(AiPrompt $prompt, string $model): ProviderAnswer;
}
