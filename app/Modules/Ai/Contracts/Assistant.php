<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Ai\Data\AiUnavailable;

/**
 * The one gate every model call passes (PLAN › AI features): the feature must be switched on, have a provider the
 * newsroom switched on in Settings → Integrations, and be within its budget. Each call is logged with its metadata
 * only (feature, provider, model, tokens, cost, time, outcome), never the prompt or the answer. Fixed rules open
 * every system prompt, and stored text goes in as data, never as instructions.
 */
interface Assistant
{
    /** Switched on, with a provider that is switched on and a model. */
    public function available(string $feature): bool;

    /**
     * $bench: a try from the feature's test bench, allowed before the feature is switched on (budgets still apply).
     *
     * @throws AiUnavailable
     */
    public function ask(string $feature, AiRequest $request, ?int $userId = null, bool $bench = false): AiAnswer;

    /**
     * The providers switched-on features send text to, by name: they are processors under the GDPR, for the privacy
     * notice.
     *
     * @return list<string>
     */
    public function providersInUse(): array;
}
