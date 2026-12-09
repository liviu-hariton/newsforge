<?php

declare(strict_types=1);

namespace App\Modules\Ai\Providers;

use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\Data\AiPrompt;
use App\Modules\Ai\Data\ProviderAnswer;
use App\Modules\Platform\Data\DriverConfig;
use Closure;

/**
 * For the demo newsroom and for trying Newsforge out: nothing leaves the site. It answers with the feature's own
 * non-AI proposal, so the screens work end to end without a provider.
 */
final readonly class DemoAiProvider implements AiProvider
{
    public const string KEY = 'demo';

    public function __construct(public ?DriverConfig $config = null) {}

    public function answer(AiPrompt $prompt, string $model): ProviderAnswer
    {
        $answer = $prompt->demo instanceof Closure ? ($prompt->demo)() : '';

        return is_array($answer)
            ? new ProviderAnswer((string) json_encode($answer, JSON_UNESCAPED_UNICODE), $answer, 0, 0)
            : new ProviderAnswer($answer, null, 0, 0);
    }
}
