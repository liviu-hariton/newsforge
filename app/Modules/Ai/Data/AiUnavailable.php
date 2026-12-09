<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use RuntimeException;

/**
 * Why a feature gave no answer: unknown, switched off, no provider, no price for a budgeted model, over budget,
 * busy, or the provider failed. The non-AI path goes on.
 */
final class AiUnavailable extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        $message = __('ai.unavailable.'.$reason);

        parent::__construct(is_string($message) ? $message : $reason);
    }
}
